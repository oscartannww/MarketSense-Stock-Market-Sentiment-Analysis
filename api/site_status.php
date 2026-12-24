<?php
declare(strict_types = 1);
require __DIR__.'/../includes/functions.php';
try {
    $last = db()->query('SELECT MAX(retrieved_at) FROM news_articles')->fetchColumn();
    json_response(['last_market_update' => $last?:null]);
} catch (Throwable $e) {
    json_response(['last_market_update' => null]);
}
