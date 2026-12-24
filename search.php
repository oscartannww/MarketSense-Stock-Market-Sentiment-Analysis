<?php
require __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/company_directory.php';
$q = trim($_GET['q'] ?? '');
$userId = (int)$_SESSION['user_id'];
$popularTickers = ['AAPL', 'MSFT', 'NVDA', 'AMZN', 'GOOGL', 'META', 'TSLA', 'JPM', 'NFLX', 'AMD'];
$logoDomains = ['AAPL' => 'apple.com', 'MSFT' => 'microsoft.com', 'NVDA' => 'nvidia.com', 'AMZN' => 'amazon.com', 'GOOGL' => 'google.com', 'META' => 'meta.com', 'TSLA' => 'tesla.com', 'JPM' => 'jpmorganchase.com', 'NFLX' => 'netflix.com', 'AMD' => 'amd.com'];
if ($q !== '') {
    $s = db()->prepare('SELECT c.*,EXISTS(SELECT 1 FROM user_favorite_companies f WHERE f.company_id=c.company_id AND f.user_id=?) is_favorite FROM companies c WHERE c.company_name LIKE ? OR c.ticker_symbol LIKE ? ORDER BY c.company_name LIMIT 30');
    $s->execute([$userId, "%$q%", "%$q%"]);
    $local = $s->fetchAll();
} else {
    $placeholders = implode(',', array_fill(0, count($popularTickers), '?'));
    $s = db()->prepare("SELECT c.*,EXISTS(SELECT 1 FROM user_favorite_companies f WHERE f.company_id=c.company_id AND f.user_id=?) is_favorite FROM companies c WHERE c.ticker_symbol IN ($placeholders)");
    $s->execute(array_merge([$userId], $popularTickers));
    $rows = $s->fetchAll();
    $map = [];
    foreach ($rows as $row)$map[strtoupper($row['ticker_symbol'])] = $row;
    $local = [];
    foreach ($popularTickers as $ticker)if (isset($map[$ticker]))$local[] = $map[$ticker];
}
$directory = us_company_directory();
$directoryError = !$directory;
$market = [];
$localKeys = array_flip(array_map(fn($c) => strtoupper($c['ticker_symbol']).'|'.$c['exchange'], $local));
if ($q !== '') {
    $market = search_us_companies($q, 30);
} else {
    $byTicker = [];
    foreach ($directory as $entry)$byTicker[strtoupper($entry['ticker'])] = $entry;
    foreach ($popularTickers as $ticker)if (isset($byTicker[$ticker]))$market[] = $byTicker[$ticker];
}
$market = array_values(array_filter($market, fn($c) => !isset($localKeys[strtoupper($c['ticker']).'|'.$c['exchange']])));
$results = [];
foreach ($local as $c)$results[] = ['local' => true, 'data' => $c];
foreach ($market as $c)$results[] = ['local' => false, 'data' => $c];
if ($q === '') {
    usort($results, function ($a, $b)use($popularTickers) {
        $ta = strtoupper($a['local']?$a['data']['ticker_symbol']:$a['data']['ticker']);
        $tb = strtoupper($b['local']?$b['data']['ticker_symbol']:$b['data']['ticker']);
        return array_search($ta, $popularTickers, true)<=>array_search($tb, $popularTickers, true);
    });
}
$pageTitle = 'Companies';
require __DIR__.'/includes/header.php';?>
<style>
.stock-discovery{position:relative;padding:0 0 24px}
.stock-discovery .page-head{position:relative;max-width:none;min-height:280px;padding:22px min(38vw,470px) 26px 0;overflow:hidden}
.stock-discovery .page-head>div:first-child{position:relative;z-index:2}
.stock-discovery .page-head .eyebrow{display:inline-flex;align-items:center;gap:10px;font-size:11px;letter-spacing:.19em;color:#8bc1ff}
.stock-discovery .page-head .eyebrow::before{content:'';width:6px;height:6px;border-radius:50%;background:#35d49a;box-shadow:0 0 12px #35d49a77}
.stock-discovery .page-head h1{font-size:clamp(32px,4.2vw,56px);line-height:1.08;letter-spacing:-.045em;margin:20px 0 16px;text-wrap:balance}
.stock-discovery .page-head p{max-width:650px;font-size:16px;line-height:1.7;color:#a9bad0;margin:0}
.stock-discovery .search.panel{--search-x:50%;position:relative;isolation:isolate;display:flex;align-items:center;max-width:none;gap:14px;padding:10px 12px 10px 22px;margin-bottom:18px;overflow:hidden;border:1px solid #54bfff6b;border-radius:22px;background:radial-gradient(circle at var(--search-x) 50%,#3dafff20,transparent 24%),linear-gradient(120deg,#132a42e8,#0b1729f2);box-shadow:0 16px 45px #0005,inset 0 1px #ffffff10,0 0 0 1px #12395a55;backdrop-filter:blur(18px);transition:border-color .3s,box-shadow .3s,transform .3s;animation:search-idle 4s ease-in-out infinite}
.stock-discovery .search.panel::before{content:'';position:absolute;z-index:-1;top:-70%;bottom:-70%;left:-12%;width:14%;pointer-events:none;background:linear-gradient(90deg,transparent,#9ee8ff3d,transparent);filter:blur(8px);transform:translateX(-180%) rotate(12deg)}
.stock-discovery .search.panel:hover{border-color:#72caff99;box-shadow:0 18px 52px #0005,0 0 28px #3eb5ff14,inset 0 1px #ffffff14}
.stock-discovery .search.panel:focus-within{border-color:#91d8ff;box-shadow:0 0 0 4px #45b8ff16,0 18px 50px #0005,0 0 38px #36b8ff20,inset 0 1px #ffffff18;transform:translateY(-2px);animation:none}
.stock-discovery .search.panel:has(input:not(:placeholder-shown)){border-color:#69caff8f;box-shadow:0 16px 45px #0005,0 0 30px #35b7ff17,inset 0 1px #ffffff14}
.stock-discovery .search.panel:focus-within::before,.stock-discovery .search.panel.is-submitting::before{animation:search-sweep 1.15s ease-out}
.stock-discovery .search-icon{position:relative;display:block;align-self:center;flex:0 0 18px;width:18px;height:18px;margin:0 5px 0 2px;padding:0;border:2px solid #8eadd2;border-radius:50%;font-size:0;transition:border-color .3s,box-shadow .3s,transform .3s}
.stock-discovery .search-icon::after{content:'';position:absolute;width:8px;height:2px;right:-6px;bottom:-3px;background:currentColor;color:#8eadd2;transform:rotate(45deg);border-radius:2px}
.stock-discovery .search:focus-within .search-icon{border-color:#b9e5ff;box-shadow:0 0 14px #52c4ff55;transform:rotate(-8deg);animation:search-pulse 1.8s ease-in-out infinite}
.stock-discovery .search.panel input{flex:1;min-width:0;width:auto;padding:13px 9px;font-size:17px;background:transparent;border:0;box-shadow:none}
.stock-discovery .search input::placeholder{color:#8fa4bf;opacity:1}
.stock-discovery .search.panel .button{position:relative;display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;min-width:154px;height:46px;padding:0 22px;overflow:hidden;border:0;border-radius:32px;color:#d8efff;background:transparent;font-size:14px;font-weight:750;white-space:nowrap;box-shadow:none;isolation:isolate;transition:transform .22s,box-shadow .3s,color .3s}
.stock-discovery .search.panel .button::before,.stock-discovery .search.panel .button::after{position:absolute;inset:0;border-radius:inherit;content:''}
.stock-discovery .search.panel .button::before{z-index:0;background:linear-gradient(145deg,#173554d9,#0b1b31e8);box-shadow:inset 2px 4px 16px #88d7ff16,inset 0 1px #b9e6ff20,0 8px 22px #020a1666;backdrop-filter:blur(50px)}
.stock-discovery .search.panel .button::after{z-index:2;border:1px solid #91d9ff80;opacity:.48;pointer-events:none;mask-image:linear-gradient(170deg,#000,transparent 58%);-webkit-mask-image:linear-gradient(170deg,#000,transparent 58%)}
.stock-discovery .search-button-title{position:relative;z-index:4}
.stock-discovery .search-button-circle{position:absolute;z-index:3;top:calc(50% - 100px);left:calc(50% - 100px);width:200px;height:200px}
.stock-discovery .search-button-circle::before,.stock-discovery .search-button-circle::after{position:absolute;inset:0;border-radius:50%;content:''}
.stock-discovery .search-button-circle::before{background:conic-gradient(from 180deg,#5bd7ff08 180deg,#7294ff42 285deg,#7ce6ff70 360deg);filter:blur(15px);animation:search-button-circle 3.6s linear infinite;transition:opacity .5s}
.stock-discovery .search-button-circle::after{inset:30px;background:linear-gradient(135deg,#54cfff55,#807cff42);opacity:0;filter:blur(7px);transform:scale(.5);transition:opacity .5s,transform .7s;mask-image:radial-gradient(50% 50%,#000,#0b1c3100);-webkit-mask-image:radial-gradient(50% 50%,#000,#0b1c3100)}
.stock-discovery .search.panel .button:hover{color:#fff;box-shadow:0 10px 28px #3dafff28;transform:translateY(-1px)}
.stock-discovery .search.panel .button:hover .search-button-circle::before{opacity:0}.stock-discovery .search.panel .button:hover .search-button-circle::after{opacity:1;transform:scale(1)}
.stock-discovery .search.panel .button:active{transform:scale(.98)}
.stock-discovery .market-globe{--globe-x:0px;--globe-y:0px;position:absolute;z-index:1;right:1%;top:12px;width:min(36vw,390px);aspect-ratio:1;pointer-events:none;filter:drop-shadow(0 0 30px #239fff2f);opacity:.9;transform:translate3d(var(--globe-x),var(--globe-y),0);transition:transform .8s cubic-bezier(.2,.8,.2,1)}
.stock-discovery .market-globe::before,.stock-discovery .market-globe::after{content:'';position:absolute;inset:11%;border:1px solid #58c9ff30;border-radius:50%;animation:globe-orbit 15s linear infinite}
.stock-discovery .market-globe::after{inset:1% 16%;border-color:#657dff24;transform:rotate(58deg);animation-duration:21s;animation-direction:reverse}
.stock-discovery .market-globe svg{width:100%;height:100%;overflow:visible}
.stock-discovery .globe-core{transform-origin:160px 160px;animation:globe-turn 24s linear infinite}
.stock-discovery .globe-grid{fill:none;stroke:#58bfff;stroke-width:1;opacity:.3}
.stock-discovery .globe-map{fill:#39aaff1b;stroke:#6bd5ff;stroke-width:1.4;stroke-linejoin:round;filter:drop-shadow(0 0 5px #42bcff88)}
.stock-discovery .globe-node{fill:#a1ecff;filter:drop-shadow(0 0 4px #63d7ff)}
.stock-discovery .globe-node:nth-of-type(1){animation:node-pulse 2.8s ease-in-out infinite}.stock-discovery .globe-node:nth-of-type(2){animation:node-pulse 2.8s .7s ease-in-out infinite}.stock-discovery .globe-node:nth-of-type(3){animation:node-pulse 2.8s 1.4s ease-in-out infinite}.stock-discovery .globe-node:nth-of-type(4){animation:node-pulse 2.8s 2.1s ease-in-out infinite}
.stock-discovery .globe-data{fill:none;stroke:#76d9ff;stroke-width:1.2;stroke-dasharray:3 7;opacity:.58;animation:globe-data 8s linear infinite}
.stock-discovery .globe-caption{position:absolute;right:4%;bottom:3%;display:grid;gap:7px;padding:10px 12px;border:1px solid #5fc8ff35;border-radius:12px;background:#081728a8;box-shadow:0 10px 28px #0004;backdrop-filter:blur(10px);color:#9fdcff;font-size:9px;font-weight:800;letter-spacing:.15em}
.stock-discovery .sentiment-key{display:flex;gap:10px;color:#91a4bd;font-size:8px;font-weight:650;letter-spacing:.03em}.stock-discovery .sentiment-key i{display:inline-block;width:5px;height:5px;margin-right:4px;border-radius:50%;background:#35d49a;box-shadow:0 0 7px currentColor}.stock-discovery .sentiment-key span:nth-child(2) i{background:#83a8d5}.stock-discovery .sentiment-key span:nth-child(3) i{background:#ff737d}
.stock-discovery .recent-searches{gap:8px;margin:14px 0 26px}
.stock-discovery .recent-searches a{padding:7px 12px;background:#15253a88;border-color:#39516f70;transition:background .2s,transform .2s;animation:chip-enter .35s ease-out backwards}.stock-discovery .recent-searches a:nth-child(2){animation-delay:45ms}.stock-discovery .recent-searches a:nth-child(3){animation-delay:90ms}.stock-discovery .recent-searches a:nth-child(4){animation-delay:135ms}
.stock-discovery .recent-searches a:hover{border-color:#67bfff80;background:#223a59;box-shadow:0 6px 18px #309fff18;transform:translateY(-2px)}
.stock-discovery .autocomplete-list{border:1px solid #5278a277;border-radius:16px;background:#101e32;box-shadow:0 24px 48px #0006;max-height:360px;overflow-y:auto;animation:discovery-enter .2s ease-out}
.stock-discovery .autocomplete-list a{padding:14px 18px;border-bottom:1px solid #33486266;gap:14px;transition:background .2s}
.stock-discovery .autocomplete-list a:hover,.stock-discovery .autocomplete-list a:focus-visible{background:#203652}
.stock-discovery .autocomplete-list b{font-size:13px;letter-spacing:.04em;color:#b9d9ff}
.stock-discovery .autocomplete-list span{min-width:0;overflow-wrap:anywhere}
.stock-discovery .autocomplete-list small{font-size:10px;letter-spacing:.08em}
.stock-discovery .result-meta{align-items:center;gap:16px;margin:38px 0 18px}
.stock-discovery .result-meta>div{gap:7px}
.stock-discovery .result-meta .eyebrow{display:block;letter-spacing:.17em;color:#7998bc}
.stock-discovery .result-meta b{font-size:19px;font-weight:650}
.stock-discovery .result-meta>a{font-size:13px;white-space:nowrap;transition:color .2s}
.stock-discovery .result-meta>a:hover{color:#c2ddff}
.stock-discovery .company-grid{gap:14px;grid-template-columns:repeat(2,minmax(0,1fr))}
.stock-discovery .popular-company-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:16px;width:100%}
.stock-discovery .popular-company-grid .company{position:relative;display:block;min-width:0;min-height:245px;padding:0;overflow:hidden;border:1px solid #e1e4e1;border-radius:16px;background:#fff;box-shadow:0 8px 24px rgba(15,23,42,.06);animation:none;transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease}
.stock-discovery .popular-company-grid .company:hover{transform:translateY(-4px);border-color:#c5a453;background:#fff;box-shadow:0 14px 30px rgba(15,23,42,.11)}
.stock-discovery .popular-company-grid .company:focus-within{border-color:#c5a453;box-shadow:0 0 0 3px rgba(197,164,83,.18),0 14px 30px rgba(15,23,42,.1)}
.stock-discovery .popular-company-grid .company-main{display:flex;flex-direction:column;align-items:flex-start;width:100%;height:100%;min-height:245px;padding:20px 48px 20px 18px;gap:0;border-radius:inherit;text-align:left;color:#111827}
.stock-discovery .popular-company-grid .market-company .company-main{padding:20px 18px;background:transparent;border:0;cursor:pointer;font:inherit}
.stock-discovery .popular-company-grid .company-logo{display:grid;place-items:center;width:58px;height:58px;margin:0 0 16px;border:1px solid #e5e7eb;border-radius:14px;background:#f8f7f3;color:#7b642a;font-size:14px;font-weight:800;letter-spacing:.035em}
.stock-discovery .popular-company-grid .company-logo img{display:block;width:66%;height:66%;object-fit:contain}
.stock-discovery .popular-company-grid .logo-fallback{display:grid;place-items:center;width:100%;height:100%}
.stock-discovery .popular-company-grid .logo-fallback[hidden]{display:none}
.stock-discovery .popular-company-grid .company-ticker{display:block;margin:0 0 7px;color:#8a6d22;font-size:12px;font-weight:850;letter-spacing:.09em}
.stock-discovery .popular-company-grid .company-main>div{width:100%;min-width:0}
.stock-discovery .popular-company-grid .company h3{display:-webkit-box;min-height:2.6em;margin:0;overflow:hidden;color:#111827;font-size:15px;font-weight:750;line-height:1.3;-webkit-box-orient:vertical;-webkit-line-clamp:2}
.stock-discovery .popular-company-grid .company p{margin:7px 0 0;color:#7b8492;font-size:10px;font-weight:650;letter-spacing:.075em;text-transform:uppercase}
.stock-discovery .popular-company-grid .company-arrow{display:block;margin-top:auto;padding-top:16px;color:#8a6d22;font-size:11px;font-weight:750;transition:color .2s ease}
.stock-discovery .popular-company-grid .company:hover .company-arrow{color:#c5a453}
.stock-discovery .popular-company-grid .favorite-btn{top:14px;right:14px;z-index:2;width:36px;height:36px;transform:none;border:1px solid #c5a453;border-radius:50%;background:#fff;color:#c5a453;font-size:22px;box-shadow:0 4px 12px rgba(15,23,42,.08);transition:transform .2s ease,color .2s ease,background .2s ease,box-shadow .2s ease}
.stock-discovery .popular-company-grid .favorite-btn:hover{transform:scale(1.07);color:#c5a453;border-color:#c5a453;background:#fff9e8;box-shadow:0 6px 16px rgba(197,164,83,.25)}
.stock-discovery .popular-company-grid .favorite-btn.active{color:#c5a453;background:rgba(197,164,83,.14);border-color:#c5a453}
.stock-discovery .company{min-width:0;min-height:112px;padding:0;border:1px solid #344b6766;border-radius:18px;background:linear-gradient(125deg,#192b40b3,#0e1a2bd9);box-shadow:inset 0 1px 0 #ffffff05;transition:transform .25s,border-color .25s,box-shadow .25s,background .25s;animation:discovery-enter .4s ease-out backwards}
.stock-discovery .company:nth-child(2n){animation-delay:40ms}
.stock-discovery .company:nth-child(n+5){animation-delay:80ms}
.stock-discovery .company:hover{transform:translateY(-3px);border-color:#739dd780;background:linear-gradient(125deg,#203650d9,#12223ad9);box-shadow:0 12px 28px #0003}
.stock-discovery .company:focus-within{border-color:#8bb8ff}
.stock-discovery .company-main{width:100%;min-height:112px;padding:22px 58px 22px 20px;gap:16px;border-radius:18px}
.stock-discovery .market-company .company-main{padding-right:20px}
.stock-discovery .company .ticker{display:grid;place-items:center;flex-shrink:0;min-width:65px;height:54px;padding:0 10px;border:1px solid #729fcb33;border-radius:13px;background:linear-gradient(135deg,#254766,#1b2e49);color:#c6e4ff;font-size:13px;font-weight:800;letter-spacing:.035em}
.stock-discovery .company-main>div{min-width:0}
.stock-discovery .company h3{font-size:16px;font-weight:650;line-height:1.4;letter-spacing:-.015em;overflow-wrap:anywhere}
.stock-discovery .company p{font-size:11px;color:#94abc5;margin-top:7px;letter-spacing:.045em}
.stock-discovery .company-arrow{display:none}
.stock-discovery .favorite-btn{right:15px;width:34px;height:34px;font-size:21px;border-radius:50%;border-color:transparent;background:#1c304866;color:#91accb}
.stock-discovery .favorite-btn:hover{border-color:#dcb75a66;color:#ffda83;background:#3c351c}
.stock-discovery .favorite-btn.active{color:#ffda83;background:#3c351c;border-color:#b89a4b55}
.stock-discovery .empty{grid-column:1/-1;padding:56px 24px;border:1px dashed #52708f66;border-radius:20px;background:linear-gradient(130deg,#17294099,#111d2e55);animation:discovery-enter .3s ease-out}
.stock-discovery .empty::before{content:'⌕';display:grid;place-items:center;width:58px;height:58px;margin:0 auto 16px;border-radius:18px;background:#65a8ff15;color:#a7cfff;font-size:34px}
.stock-discovery .empty h3{font-size:21px;margin:0 0 9px}
.stock-discovery .empty p{color:#9eb2cc}
.stock-discovery .directory-note{max-width:740px;margin:26px auto 0;font-size:11px;line-height:1.7;color:#8198b3}
@keyframes discovery-enter{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
@keyframes chip-enter{from{opacity:0;transform:translateY(5px)}to{opacity:1;transform:translateY(0)}}
@keyframes search-idle{50%{border-color:#67c8ff84;box-shadow:0 16px 45px #0005,0 0 24px #35b7ff11,inset 0 1px #ffffff12}}
@keyframes search-sweep{0%{transform:translateX(-180%) rotate(12deg)}100%{transform:translateX(900%) rotate(12deg)}}
@keyframes search-pulse{50%{box-shadow:0 0 20px #52c4ff80;transform:rotate(-8deg) scale(1.05)}}
@keyframes search-button-circle{0%{transform:translate(0) rotate(0)}25%{transform:translateX(-30px) rotate(90deg)}50%{transform:translate(0) rotate(180deg)}75%{transform:translateX(30px) rotate(270deg)}100%{transform:translate(0) rotate(360deg)}}
@keyframes globe-turn{to{transform:rotate(360deg)}}
@keyframes globe-orbit{to{transform:rotate(360deg)}}
@keyframes globe-data{to{stroke-dashoffset:-60}}
@keyframes node-pulse{50%{opacity:.35;filter:drop-shadow(0 0 10px #63d7ff)}}
@media(max-width:1100px){.stock-discovery .popular-company-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:760px){.stock-discovery .company-grid{grid-template-columns:1fr}.stock-discovery .popular-company-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.stock-discovery .page-head{min-height:240px;padding:18px 230px 20px 0}.stock-discovery .market-globe{right:-42px;top:8px;width:280px;opacity:.5}.stock-discovery .search.panel{gap:11px;padding-left:18px}.stock-discovery .search.panel .button{min-width:142px;padding:0 17px}}
@media(max-width:520px){.stock-discovery .page-head{min-height:0;padding:18px 0 20px}.stock-discovery .page-head p{font-size:14px}.stock-discovery .market-globe{right:-80px;top:-45px;width:230px;opacity:.14}.stock-discovery .search.panel{display:grid;grid-template-columns:20px minmax(0,1fr);padding:14px;gap:8px 12px}.stock-discovery .search.panel input{width:100%;padding:10px 0;font-size:16px}.stock-discovery .search.panel .button{grid-column:1/-1;width:100%;margin-top:4px}.stock-discovery .result-meta{gap:10px}.stock-discovery .result-meta b{font-size:16px}.stock-discovery .result-meta>a{font-size:12px}.stock-discovery .company-main{padding-left:14px;gap:12px}.stock-discovery .company h3{font-size:15px}.stock-discovery .company .ticker{min-width:60px}.stock-discovery .autocomplete-list a{padding:12px;grid-template-columns:62px minmax(0,1fr)}}
@media(max-width:420px){.stock-discovery .popular-company-grid{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.stock-discovery *{animation:none!important;transition:none!important}}
</style>
<div class="stock-discovery">
<section class="page-head"><div><span class="eyebrow">US company explorer</span><h1>Which company would you like to understand?</h1><p>Search NASDAQ and NYSE companies by name or ticker, then open its sentiment dashboard.</p></div><div class="market-globe" aria-hidden="true"><svg viewBox="0 0 320 320"><defs><radialGradient id="globeGlow"><stop offset="0" stop-color="#1d8bd8" stop-opacity=".22"/><stop offset=".72" stop-color="#071a31" stop-opacity=".72"/><stop offset="1" stop-color="#020914" stop-opacity=".18"/></radialGradient><clipPath id="globeClip"><circle cx="160" cy="160" r="112"/></clipPath></defs><circle cx="160" cy="160" r="123" fill="#159cff" opacity=".05"/><circle cx="160" cy="160" r="112" fill="url(#globeGlow)" stroke="#69ceff" stroke-opacity=".34"/><g class="globe-core" clip-path="url(#globeClip)"><g class="globe-grid"><ellipse cx="160" cy="160" rx="112" ry="43"/><ellipse cx="160" cy="160" rx="112" ry="78"/><ellipse cx="160" cy="160" rx="48" ry="112"/><ellipse cx="160" cy="160" rx="83" ry="112"/><path d="M48 160h224M160 48v224"/></g><g class="globe-map"><path d="M72 109l20-18 24 3 9 17 20 4 9 20-21 12-12 26-17-4-9-24-21-11z"/><path d="M128 184l22-8 18 13-5 25-15 35-16-9-7-31z"/><path d="M182 83l28-6 30 17 5 18 24 15-8 20-27-4-15 13-24-7-11-22-18-13z"/><path d="M218 172l24 8 13 21-13 19-27-4-9-20z"/></g><path class="globe-data" d="M81 143Q151 77 235 124T260 205M104 211Q167 141 248 172"/><circle class="globe-node" cx="104" cy="132" r="3"/><circle class="globe-node" cx="204" cy="118" r="3"/><circle class="globe-node" cx="236" cy="185" r="3"/><circle class="globe-node" cx="149" cy="208" r="3"/></g></svg><div class="globe-caption">AI MARKET SENTIMENT<div class="sentiment-key"><span><i></i>Positive</span><span><i></i>Neutral</span><span><i></i>Negative</span></div></div></div></section>
<form class="search panel" role="search"><label class="sr-only" for="companySearch">Company name or ticker</label><span class="search-icon">⌕</span><input id="companySearch" name="q" value="<?=e($q)?>" placeholder="Try Tesla, NVIDIA or NVDA…" autofocus><button class="button"><span class="search-button-title">Search US stocks</span><span class="search-button-circle" aria-hidden="true"></span></button></form>
<div class="result-meta"><div><span class="eyebrow"><?=$q === ''?'Popular US stocks':'Search results'?></span><b><?=$q === ''?'10 popular companies':count($results).' compan'.(count($results) === 1?'y':'ies').' found'?></b></div><a href="favorites.php">View favourites →</a></div>
<section class="<?=$q === ''?'popular-company-grid':'company-grid'?>"<?=$q === ''?' aria-label="10 popular companies"':''?>><?php foreach ($results as $result):$c = $result['data'];
$ticker = $result['local']?$c['ticker_symbol']:$c['ticker'];
$logoDomain = $logoDomains[strtoupper($ticker)] ?? '';
if ($result['local']):?><article class="company"><a class="company-main" href="dashboard.php?company_id=<?=$c['company_id']?>"><?php if ($q === ''):?><span class="company-logo"><img src="https://www.google.com/s2/favicons?domain=<?=e($logoDomain)?>&amp;sz=128" alt="" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span class="logo-fallback" hidden><?=e($ticker)?></span></span><span class="company-ticker"><?=e($ticker)?></span><?php else:?><span class="ticker"><?=e($ticker)?></span><?php endif?><div><h3><?=e($c['company_name'])?></h3><p><?=e($c['exchange'])?> exchange</p></div><span class="company-arrow"><?=$q === ''?'View company →':'View dashboard →'?></span></a><button class="favorite-btn <?=$c['is_favorite']?'active':''?>" type="button" data-favorite-company="<?=$c['company_id']?>" aria-label="<?=$c['is_favorite']?'Remove from':'Add to'?> favourites" title="<?=$c['is_favorite']?'Remove from':'Add to'?> favourites"><?=$c['is_favorite']?'★':'☆'?></button></article><?php else:?><form method="post" action="api/add_market_company.php" class="company market-company"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="ticker" value="<?=e($c['ticker'])?>"><input type="hidden" name="exchange" value="<?=e($c['exchange'])?>"><button type="submit" class="company-main"><?php if ($q === ''):?><span class="company-logo"><img src="https://www.google.com/s2/favicons?domain=<?=e($logoDomain)?>&amp;sz=128" alt="" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span class="logo-fallback" hidden><?=e($ticker)?></span></span><span class="company-ticker"><?=e($ticker)?></span><?php else:?><span class="ticker"><?=e($ticker)?></span><?php endif?><div><h3><?=e($c['name'])?></h3><p><?=e($c['exchange'])?> exchange</p></div><span class="company-arrow"><?=$q === ''?'View company →':'View dashboard →'?></span></button></form><?php endif;
endforeach?><?php if (!$results):?><div class="empty"><h3><?=$directoryError?'US market directory unavailable':'No matching US companies'?></h3><p><?=$directoryError?'Please try again shortly.':'Check the spelling or try a ticker symbol.'?></p></div><?php endif?></section>
<p class="directory-note">Company listings are loaded from the US market directory. MarketSense prepares a company workspace automatically when you open it.</p>
</div>
<script>(()=>{const form=document.querySelector('.stock-discovery .search.panel');if(!form)return;form.addEventListener('pointermove',event=>{const box=form.getBoundingClientRect();form.style.setProperty('--search-x',`${Math.max(0,Math.min(100,(event.clientX-box.left)/box.width*100))}%`)});form.addEventListener('pointerleave',()=>form.style.setProperty('--search-x','50%'));form.addEventListener('submit',()=>form.classList.add('is-submitting'))})();</script>
<script>(()=>{const head=document.querySelector('.stock-discovery .page-head'),globe=head?.querySelector('.market-globe');if(!head||!globe||matchMedia('(prefers-reduced-motion: reduce)').matches||matchMedia('(pointer: coarse)').matches)return;head.addEventListener('pointermove',event=>{const box=head.getBoundingClientRect();globe.style.setProperty('--globe-x',`${((event.clientX-box.left)/box.width-.5)*9}px`);globe.style.setProperty('--globe-y',`${((event.clientY-box.top)/box.height-.5)*7}px`)});head.addEventListener('pointerleave',()=>{globe.style.setProperty('--globe-x','0px');globe.style.setProperty('--globe-y','0px')})})();</script>
<?php require __DIR__.'/includes/footer.php';?>
