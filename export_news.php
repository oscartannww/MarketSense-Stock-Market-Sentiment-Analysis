<?php
declare(strict_types = 1);
require __DIR__.'/includes/auth.php';
$id = filter_input(INPUT_GET, 'company_id', FILTER_VALIDATE_INT);
$s = db()->prepare('SELECT company_name,ticker_symbol FROM companies WHERE company_id=?');
$s->execute([$id]);
$company = $s->fetch();
if (!$company) {
    http_response_code(404);
    exit('Company not found');
}
$s = db()->prepare('SELECT n.published_at,n.title,n.description,n.source,n.article_url,n.topic,n.relevance_score,r.sentiment_label,r.positive_score,r.neutral_score,r.negative_score,r.model_name,r.analysed_at FROM news_articles n JOIN sentiment_results r ON r.news_id=n.news_id WHERE n.company_id=? ORDER BY n.published_at DESC');
$s->execute([$id]);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="'.preg_replace('/[^A-Za-z0-9_-]/', '_', $company['ticker_symbol']).'_sentiment_export.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Published', 'Headline', 'Description', 'Source', 'URL', 'Topic', 'Relevance', 'Sentiment', 'Positive probability', 'Neutral probability', 'Negative probability', 'Model', 'Analysed']);
foreach ($s as $r)fputcsv($out, $r);
fclose($out);

