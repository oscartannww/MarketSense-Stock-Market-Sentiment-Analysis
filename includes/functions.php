<?php
require_once __DIR__ . '/../config/database.php';
function e(?string $v): string {
return htmlspecialchars($v ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $path): never {
header('Location: ' . APP_URL . '/' . ltrim($path, '/')); exit; }
function csrf_token(): string {
return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function verify_csrf(): void {
if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', (string)$_POST['csrf'])) {
    http_response_code(419);
    exit('The form expired. Please go back and try again.');
}
}
function flash(string $type, string $message): void {
$_SESSION['flash'] = compact('type', 'message'); }
function take_flash(): ?array {
$v = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $v; }
function current_user(): ?array {
if (empty($_SESSION['user_id'])) return null;
$s = db()->prepare('SELECT user_id, name, email, role, created_at FROM users WHERE user_id = ?');
$s->execute([$_SESSION['user_id']]); return $s->fetch() ?: null;
}
function clean_news_text(string $title, ?string $description): string {
$text = html_entity_decode(strip_tags(trim($title . '. ' . ($description ?? ''))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
return trim((string)preg_replace('/\s+/u', ' ', $text));
}
function detect_news_topic(string $text): string {
$rules = ['earnings' => ['earnings', 'revenue', 'profit', 'quarter', 'guidance', 'results'], 'mergers_acquisitions' => ['acquisition', 'acquire', 'merger', 'takeover', 'buyout'], 'products' => ['launch', 'product', 'service', 'platform', 'chip', 'device'], 'regulation_legal' => ['regulator', 'regulation', 'lawsuit', 'court', 'antitrust', 'probe', 'fine'], 'management' => ['ceo', 'cfo', 'executive', 'appoint', 'resign', 'management'], 'analyst_ratings' => ['analyst', 'upgrade', 'downgrade', 'price target', 'rating'], 'dividends' => ['dividend', 'buyback', 'repurchase'], 'workforce' => ['layoff', 'job cuts', 'workforce', 'employees'], 'macroeconomy' => ['inflation', 'interest rate', 'economy', 'recession', 'tariff', 'currency']];
$text = mb_strtolower($text);$best = 'general';$bestCount = 0;foreach ($rules as $topic => $words) {
    $count = 0;
    foreach ($words as $word)$count += substr_count($text, $word);
    if ($count>$bestCount) {
        $best = $topic;
        $bestCount = $count;
    }
}
return $best;
}
function calculate_relevance(string $title, string $description, array $company): float {
$name = mb_strtolower($company['company_name']);$ticker = mb_strtolower($company['ticker_symbol']);$titleLower = mb_strtolower($title);$body = mb_strtolower($description);$shortName = trim((string)preg_replace('/\b(incorporated|inc|corporation|corp|limited|ltd|company|plc)\.?\b/i', '', $name));$score = 0.15;if (str_contains($titleLower, $ticker))$score += 0.35;if ($shortName !== '' && str_contains($titleLower, $shortName))$score += 0.35;if (str_contains($body, $ticker))$score += 0.1;if ($shortName !== '' && str_contains($body, $shortName))$score += 0.15;return min(1.0, $score);
}
function topic_label(string $topic): string {
return ucwords(str_replace('_', ' ', $topic)); }
function enrich_news_metadata(int $companyId): void {
$s = db()->prepare('SELECT * FROM companies WHERE company_id=?');$s->execute([$companyId]);$company = $s->fetch();if (!$company)return;
$s = db()->prepare("SELECT news_id,title,description FROM news_articles WHERE company_id=? AND (topic='general' OR novelty_hash IS NULL OR relevance_score=0.5000)");$s->execute([$companyId]);$update = db()->prepare('UPDATE news_articles SET topic=?,relevance_score=?,novelty_hash=?,duplicate_of_news_id=? WHERE news_id=?');$find = db()->prepare('SELECT news_id FROM news_articles WHERE company_id=? AND novelty_hash=? AND news_id<>? ORDER BY published_at LIMIT 1');
foreach ($s as $article) {
    $text = clean_news_text($article['title'], $article['description']);
    $topic = detect_news_topic($text);
    $relevance = calculate_relevance($article['title'], $article['description'] ?? '', $company);
    $fingerprint = hash('sha256', mb_strtolower((string)preg_replace('/[^\pL\pN]+/u', ' ', preg_replace('/\b(update|report|says|news)\b/i', '', $article['title']))));
    $find->execute([$companyId, $fingerprint, $article['news_id']]);
    $duplicate = $find->fetchColumn()?:null;
    $update->execute([$topic, $relevance, $fingerprint, $duplicate, $article['news_id']]);
}
}
function generate_user_notifications(int $userId, int $companyId): void {
$s = db()->prepare('SELECT negative_news,positive_news,keyword FROM alert_preferences WHERE user_id=? AND company_id=?');$s->execute([$userId, $companyId]);$pref = $s->fetch();if (!$pref)return;$sql = "SELECT n.news_id,n.title,c.ticker_symbol,r.sentiment_label FROM news_articles n JOIN sentiment_results r ON r.news_id=n.news_id JOIN companies c ON c.company_id=n.company_id WHERE n.company_id=? AND n.published_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)";$s = db()->prepare($sql);$s->execute([$companyId]);$insert = db()->prepare('INSERT IGNORE INTO notifications(user_id,company_id,news_id,message) VALUES(?,?,?,?)');foreach ($s as $row) {
    $keyword = trim($pref['keyword'] ?? '');
    $matchesKeyword = $keyword !== '' && stripos($row['title'], $keyword) !== false;
    $matchesNegative = (bool)$pref['negative_news'] && $row['sentiment_label'] === 'negative';
    $matchesPositive = (bool)$pref['positive_news'] && $row['sentiment_label'] === 'positive';
    if ($matchesKeyword || $matchesNegative || $matchesPositive)$insert->execute([$userId, $companyId, $row['news_id'], $row['ticker_symbol'].' · '.ucfirst($row['sentiment_label']).': '.$row['title']]);
}
}
function json_response(array $data, int $status = 200): never {
http_response_code($status); header('Content-Type: application/json; charset=utf-8');
echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit;
}
