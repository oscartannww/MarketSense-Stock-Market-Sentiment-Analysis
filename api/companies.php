<?php
declare(strict_types = 1);
require __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/company_directory.php';
$q = trim($_GET['q'] ?? '');
if (mb_strlen($q)<1)json_response(['companies' => []]);
$s = db()->prepare('SELECT company_id,company_name,ticker_symbol,exchange FROM companies WHERE company_name LIKE ? OR ticker_symbol LIKE ? ORDER BY company_name LIMIT 10');
$s->execute(["%$q%", "%$q%"]);
$companies = $s->fetchAll();
$seen = [];
foreach ($companies as $company)$seen[strtoupper($company['ticker_symbol']).'|'.$company['exchange']] = true;
foreach (search_us_companies($q, 10) as $company) {
    $key = strtoupper($company['ticker']).'|'.$company['exchange'];
    if (isset($seen[$key]))continue;
    $companies[] = ['company_id' => null, 'company_name' => $company['name'], 'ticker_symbol' => $company['ticker'], 'exchange' => $company['exchange']];
    $seen[$key] = true;
    if (count($companies) >= 10)break;
}
json_response(['companies' => $companies]);
