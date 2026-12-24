<?php
declare(strict_types = 1);
require __DIR__.'/../includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST')json_response(['error' => 'POST required'], 405);
$p = json_decode(file_get_contents('php://input'), true)?:[];
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($p['csrf'] ?? '')))json_response(['error' => 'Invalid security token'], 419);
$id = filter_var($p['company_id'] ?? null, FILTER_VALIDATE_INT);
$s = db()->prepare('SELECT * FROM companies WHERE company_id=?');
$s->execute([$id]);
$company = $s->fetch();
if (!$company)json_response(['error' => 'Company not found'], 404);
// Release the session lock before the long-running analysis.
session_write_close();
ignore_user_abort(false);
if (NEWS_API_KEY === '') {
    $n = new DateTimeImmutable();
    $x = $company['company_name'];
    $t = $company['ticker_symbol'];
    $items = [['title' => "$x reports resilient quarterly performance", 'description' => 'Revenue remained stable as management highlighted improving demand.', 'source' => ['name' => 'MarketSense Demo'], 'url' => "https://example.com/demo-positive-$t", 'publishedAt' => $n->modify('-1 day')->format(DATE_ATOM)], ['title' => "Analysts weigh mixed outlook for $x", 'description' => 'The company maintained guidance while noting uncertain conditions.', 'source' => ['name' => 'MarketSense Demo'], 'url' => "https://example.com/demo-neutral-$t", 'publishedAt' => $n->modify('-2 days')->format(DATE_ATOM)], ['title' => "$x faces margin pressure after costs rise", 'description' => 'Higher costs and weaker demand weighed on earnings.', 'source' => ['name' => 'MarketSense Demo'], 'url' => "https://example.com/demo-negative-$t", 'publishedAt' => $n->modify('-3 days')->format(DATE_ATOM)]];
    $provider = 'demo';
} else {
    $q = urlencode('("'.$company['company_name'].'" OR '.$company['ticker_symbol'].')');
    $ch = curl_init(NEWS_API_URL."?q=$q&language=en&sortBy=publishedAt&pageSize=30&apiKey=".urlencode(NEWS_API_KEY));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_USERAGENT => 'MarketSense-Capstone/1.0']);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($body === false || $status !== 200)json_response(['error' => $status === 429?'News API rate limit reached.':'The news provider is temporarily unavailable. Please retry shortly.'], 502);
    $items = json_decode($body, true)['articles'] ?? [];
    $provider = 'newsapi';
}
$pdo = db();
$pending = [];
$existing = 0;
foreach ($items as $a) {
    if (connection_aborted())exit;
    $title = trim($a['title'] ?? '');
    $url = filter_var($a['url'] ?? '', FILTER_VALIDATE_URL);
    if ($title === '' || !$url)continue;
    $desc = trim($a['description'] ?? '');
    $published = date('Y-m-d H:i:s', strtotime($a['publishedAt'] ?? 'now'));
    $pdo->prepare('INSERT INTO news_articles(company_id,title,description,source,article_url,published_at) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title),description=VALUES(description),source=VALUES(source),published_at=VALUES(published_at)')->execute([$id, $title, $desc, $a['source']['name'] ?? 'Unknown', $url, $published]);
    $s = $pdo->prepare('SELECT n.news_id,r.sentiment_id FROM news_articles n LEFT JOIN sentiment_results r ON r.news_id=n.news_id WHERE n.article_url=?');
    $s->execute([$url]);
    $row = $s->fetch();
    if ($row['sentiment_id']) {
        $existing++;
        continue;
    }
    $pending[] = ['news_id' => (int)$row['news_id'], 'text' => clean_news_text($title, $desc)];
}
if (!$pending)json_response(['message' => "No new articles found. Showing $existing previously analysed article(s).", 'count' => 0, 'reused' => $existing, 'provider' => $provider, 'updated' => false]);
// Send a batch to Python and drain both output streams while it runs.
$cache = realpath(__DIR__.'/../finbert/cache')?:__DIR__.'/../finbert/cache';
$env = array_merge($_ENV, ['HF_HOME' => $cache, 'TRANSFORMERS_CACHE' => $cache, 'TOKENIZERS_PARALLELISM' => 'false', 'PATH' => getenv('PATH')?:'/usr/bin:/bin']);
$proc = @proc_open([PYTHON_BIN, FINBERT_SCRIPT], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env, ['bypass_shell' => true]);
if (!is_resource($proc))json_response(['error' => 'The sentiment service could not start. Please contact the administrator.'], 503);
fwrite($pipes[0], json_encode(['texts' => array_column($pending, 'text')]));
fclose($pipes[0]);
stream_set_blocking($pipes[1], false);
stream_set_blocking($pipes[2], false);
$out = '';
$error = '';
$started = microtime(true);
$timedOut = false;
while (true) {
    $out .= stream_get_contents($pipes[1]);
    $error .= stream_get_contents($pipes[2]);
    $status = proc_get_status($proc);
    if (!$status['running'])break;
    if (connection_aborted()) {
        proc_terminate($proc);
        exit;
    }
    if (microtime(true)-$started>FINBERT_TIMEOUT) {
        $timedOut = true;
        proc_terminate($proc);
        break;
    }
    usleep(100000);
}
$out .= stream_get_contents($pipes[1]);
$error .= stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
proc_close($proc);
if ($timedOut)json_response(['error' => 'Sentiment analysis took too long and was safely stopped. Please retry.'], 504);
$batch = json_decode($out, true);
if (!isset($batch['results']) || count($batch['results']) !== count($pending))json_response(['error' => 'Sentiment analysis could not be completed. Please retry or contact the administrator.'], 503);
$insert = $pdo->prepare('INSERT INTO sentiment_results(news_id,sentiment_label,positive_score,neutral_score,negative_score,model_name,model_version) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE sentiment_label=VALUES(sentiment_label),positive_score=VALUES(positive_score),neutral_score=VALUES(neutral_score),negative_score=VALUES(negative_score),analysed_at=CURRENT_TIMESTAMP');
$pdo->beginTransaction();
try {
    foreach ($batch['results'] as $i => $r)$insert->execute([$pending[$i]['news_id'], $r['label'], $r['scores']['positive'], $r['scores']['neutral'], $r['scores']['negative'], $r['model'] ?? 'ProsusAI/finbert', $r['model_version'] ?? null]);
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    json_response(['error' => 'Could not store sentiment results.'], 500);
}
$stored = count($pending);
json_response(['message' => "News updated: $stored new article(s) analysed. $existing previous result(s) retained.", 'count' => $stored, 'reused' => $existing, 'provider' => $provider, 'updated' => true]);
