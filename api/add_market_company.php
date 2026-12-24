<?php
declare(strict_types = 1);
require __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/company_directory.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('POST required');
}
verify_csrf();
$ticker = strtoupper(trim($_POST['ticker'] ?? ''));
$exchange = strtoupper(trim($_POST['exchange'] ?? ''));
$company = find_us_company($ticker, $exchange);
if (!$company) {
    flash('error', 'The selected US listing could not be verified.');
    redirect('search.php?q='.urlencode($ticker));
}
$s = db()->prepare('INSERT INTO companies(company_name,ticker_symbol,exchange) VALUES(?,?,?) ON DUPLICATE KEY UPDATE company_name=VALUES(company_name),company_id=LAST_INSERT_ID(company_id)');
$s->execute([$company['name'], $company['ticker'], $company['exchange']]);
$id = (int)db()->lastInsertId();
redirect('dashboard.php?company_id='.$id);
