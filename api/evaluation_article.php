<?php
declare(strict_types = 1);
require __DIR__.'/../includes/auth.php';
$user = current_user();
if (!$user || ($user['role'] ?? 'user') !== 'admin')json_response(['error' => 'Admin access required'], 403);
$id = filter_input(INPUT_GET, 'news_id', FILTER_VALIDATE_INT);
if (!$id)json_response(['error' => 'Invalid article'], 422);
$s = db()->prepare('SELECT n.news_id,n.title,n.description,n.source,n.article_url,n.published_at,c.company_name,c.ticker_symbol FROM news_articles n JOIN companies c ON c.company_id=n.company_id JOIN sentiment_results r ON r.news_id=n.news_id LEFT JOIN model_evaluation_items e ON e.news_id=n.news_id WHERE n.news_id=? AND e.evaluation_id IS NULL');
$s->execute([$id]);
$article = $s->fetch();
if (!$article)json_response(['error' => 'Article not found or already evaluated'], 404);
json_response(['article' => $article]);
