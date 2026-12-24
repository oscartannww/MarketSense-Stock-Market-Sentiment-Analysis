<?php
declare(strict_types = 1);
require __DIR__.'/../includes/auth.php';
$companyId = filter_input(INPUT_GET, 'company_id', FILTER_VALIDATE_INT);
$period = $_GET['period'] ?? '1m';
$ranges = ['5d' => ['5d', '1d'], '1m' => ['1mo', '1d'], '6m' => ['6mo', '1d'], '1y' => ['1y', '1d'], 'all' => ['max', '1mo']];
if (!$companyId || !isset($ranges[$period]))json_response(['error' => 'Invalid price-chart request.'], 422);
$s = db()->prepare('SELECT company_name,ticker_symbol,exchange FROM companies WHERE company_id=?');
$s->execute([$companyId]);
$company = $s->fetch();
if (!$company)json_response(['error' => 'Company not found.'], 404);
session_write_close();
ignore_user_abort(false);
$symbol = $company['ticker_symbol'];
if (strtoupper($company['exchange']) === 'ASX')$symbol .= '.AX';
[$range, $interval] = $ranges[$period];
$cacheDir = sys_get_temp_dir().'/marketsense-price-cache';
if (!is_dir($cacheDir))@mkdir($cacheDir, 0777, true);
$cacheFile = $cacheDir.'/'.preg_replace('/[^A-Za-z0-9_.-]/', '_', $symbol).'_'.$period.'.json';
if (is_file($cacheFile) && filemtime($cacheFile)>time()-900) {
    $cached = file_get_contents($cacheFile);
    if ($cached !== false) {
        header('Content-Type: application/json; charset=utf-8');
        echo $cached;
        exit;
    }
}
$url = 'https://query1.finance.yahoo.com/v8/finance/chart/'.rawurlencode($symbol).'?range='.$range.'&interval='.$interval.'&includePrePost=false&events=div%2Csplits';
$ch = curl_init($url);
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_USERAGENT => 'Mozilla/5.0 MarketSense-Capstone/1.0']);
$body = curl_exec($ch);
$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);
if ($body === false || $status !== 200)json_response(['error' => 'Historical price data is temporarily unavailable. '.($error?:"Provider returned HTTP $status")], 502);
$raw = json_decode($body, true);
$result = $raw['chart']['result'][0] ?? null;
if (!$result)json_response(['error' => 'No historical price data is available for this ticker.'], 404);
$timestamps = $result['timestamp'] ?? [];
$closes = $result['indicators']['quote'][0]['close'] ?? [];
$points = [];
foreach ($timestamps as $i => $timestamp) {
    $close = $closes[$i] ?? null;
    if ($close === null)continue;
    $points[] = ['date' => gmdate('Y-m-d', (int)$timestamp), 'close' => round((float)$close, 4)];
}
$meta = $result['meta'] ?? [];
$response = ['company' => $company['company_name'], 'symbol' => $symbol, 'currency' => $meta['currency'] ?? '', 'exchange' => $meta['fullExchangeName'] ?? $company['exchange'], 'period' => $period, 'points' => $points, 'source' => 'Yahoo Finance', 'notice' => 'Historical market prices only—not a forecast or investment advice.'];
$json = json_encode($response, JSON_UNESCAPED_SLASHES);
if (is_dir($cacheDir) && is_writable($cacheDir))@file_put_contents($cacheFile, $json, LOCK_EX);
header('Content-Type: application/json; charset=utf-8');
echo $json;
