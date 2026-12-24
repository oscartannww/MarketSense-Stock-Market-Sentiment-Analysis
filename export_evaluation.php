<?php
declare(strict_types = 1);
require __DIR__.'/includes/admin_auth.php';
$sql = 'SELECT n.title,c.company_name,c.ticker_symbol,n.source,n.published_at,e.human_label,e.model_label,(e.human_label=e.model_label) is_match,r.positive_score,r.neutral_score,r.negative_score,e.evaluator_notes,u.name evaluator,e.evaluated_at,e.updated_at FROM model_evaluation_items e JOIN news_articles n ON n.news_id=e.news_id JOIN companies c ON c.company_id=n.company_id JOIN sentiment_results r ON r.news_id=n.news_id JOIN users u ON u.user_id=e.evaluated_by ORDER BY e.evaluated_at DESC';
$rows = db()->query($sql);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="marketsense_finbert_evaluation_'.date('Y-m-d').'.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Article', 'Company', 'Ticker', 'Source', 'Published', 'Human label', 'FinBERT label', 'Match', 'Positive probability', 'Neutral probability', 'Negative probability', 'Evaluator notes', 'Evaluator', 'Evaluated', 'Last updated']);
foreach ($rows as $row) {
    $row['is_match'] = $row['is_match']?'Yes':'No';
    fputcsv($out, $row);
}
fclose($out);
