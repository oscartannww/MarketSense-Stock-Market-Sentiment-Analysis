<?php
require __DIR__.'/includes/auth.php';
$days = in_array($_GET['days'] ?? '30', ['7', '30', '90', 'all'], true)?($_GET['days'] ?? '30'):'30';
$selected = array_values(array_filter(array_map('intval', (array)($_GET['companies'] ?? []))));
$dateJoin = $days === 'all'?'':' AND n.published_at>=DATE_SUB(NOW(),INTERVAL '.(int)$days.' DAY)';
$s = db()->prepare("SELECT c.company_id,c.company_name,c.ticker_symbol,c.exchange,COUNT(r.sentiment_id) total,SUM(r.sentiment_label='positive') positive,SUM(r.sentiment_label='neutral') neutral,SUM(r.sentiment_label='negative') negative,AVG(r.positive_score-r.negative_score) score FROM user_favorite_companies f JOIN companies c ON c.company_id=f.company_id LEFT JOIN news_articles n ON n.company_id=c.company_id$dateJoin LEFT JOIN sentiment_results r ON r.news_id=n.news_id WHERE f.user_id=? GROUP BY c.company_id ORDER BY c.company_name");
$s->execute([$_SESSION['user_id']]);
$all = $s->fetchAll();
if (!$selected)$selected = array_map('intval', array_column($all, 'company_id'));
$companies = array_values(array_filter($all, fn($c) => in_array((int)$c['company_id'], $selected, true)));
$chartData = array_map(fn($c) => ['ticker' => $c['ticker_symbol'], 'positive' => (int)$c['positive'], 'neutral' => (int)$c['neutral'], 'negative' => (int)$c['negative']], $companies);
$pageTitle = 'Compare favourites';
require __DIR__.'/includes/header.php';?>
<style>
.compare-view{--compare-edge:#64bcf538;position:relative;padding-bottom:8px}
.compare-view .page-head{position:relative;max-width:none;min-height:218px;padding:32px 37% 30px 0;isolation:isolate}
.compare-view .page-head>div:first-child{position:relative;z-index:1}
.compare-view .page-head h1{font-size:clamp(32px,3.7vw,48px);line-height:1.1;text-wrap:balance}
.compare-view .page-head p{max-width:630px;line-height:1.7}
.compare-view .page-head .eyebrow{color:#93caff;letter-spacing:.17em}
.compare-bridge{position:absolute;right:0;top:22px;width:35%;height:180px;pointer-events:none;overflow:hidden;background:radial-gradient(ellipse,#268aff16,transparent 70%);mask-image:linear-gradient(90deg,transparent,#000 10%,#000 90%,transparent)}
.compare-bridge svg{width:100%;height:100%;overflow:visible}
.compare-bridge .bridge-grid{fill:none;stroke:#84caff;stroke-opacity:.08;stroke-width:1}
.compare-bridge .bridge-track{fill:none;stroke:#70cfff;stroke-width:1;stroke-opacity:.25}
.compare-bridge .bridge-signal{fill:none;stroke:#83d9ff;stroke-width:2;stroke-linecap:round;stroke-dasharray:12 188;animation:compare-flow 9s linear infinite}
.compare-bridge .bridge-signal.reverse{stroke:#a49dff;animation-direction:reverse;animation-delay:-3s}
.compare-bridge .bridge-panel{fill:#10283c;fill-opacity:.8;stroke:#7bcaff;stroke-opacity:.38}
.compare-bridge .bridge-bars{fill:none;stroke:#77c9ff;stroke-width:4;stroke-linecap:round;opacity:.75}
.compare-bridge .bridge-center{fill:#10263d;stroke:#8cbcff;stroke-opacity:.55}
.compare-bridge .bridge-halo{fill:none;stroke:#7acbff;stroke-opacity:.24;transform-origin:200px 90px;animation:compare-pulse 4s ease-in-out infinite}
.compare-view .compare-controls.simple{position:relative;isolation:isolate;overflow:hidden;grid-template-columns:170px minmax(0,1fr) auto;align-items:end;gap:20px;padding:18px;border:1px solid #70c9ff78;border-radius:26px;background:radial-gradient(ellipse at 12% 0,#3dafff14,transparent 60%),linear-gradient(120deg,#102942e8,#08172af2);box-shadow:0 14px 36px #0004,0 0 26px #3fb8ff16,inset 0 1px #ffffff12;backdrop-filter:blur(18px);transition:border-color .25s,box-shadow .25s}
.compare-view .compare-controls.simple:hover{border-color:#82d2ffa0}
.compare-view .compare-controls.simple:focus-within{border-color:#91d8ff;box-shadow:0 0 0 4px #45b8ff16,0 16px 40px #0004,0 0 30px #36b8ff20}
.compare-view .compare-controls.simple::before{content:'';position:absolute;inset:0;z-index:-1;pointer-events:none;background:linear-gradient(105deg,transparent 35%,#9ee8ff14 50%,transparent 65%);transform:translateX(-100%)}
.compare-view .compare-controls.simple:focus-within::before{animation:compare-control-sweep 1.1s ease-out}
.compare-view .compare-controls.simple legend,.compare-view .compare-controls.simple .compare-period{font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#8cb6d8;font-weight:800}
.compare-view .compare-controls.simple legend{margin-bottom:10px}.compare-view .compare-controls.simple .compare-period{display:flex;align-items:center;gap:0;height:48px;padding-left:16px;border:1px solid #65b5ec40;border-radius:18px;background:#071525a8;box-shadow:inset 0 1px #b9e6ff0a;transition:border-color .2s,box-shadow .2s,background .2s}
.compare-view .compare-controls.simple .compare-period:hover{border-color:#79caff80}.compare-view .compare-controls.simple .compare-period:focus-within{border-color:#82d3ff;box-shadow:0 0 0 4px #45b8ff14,0 0 22px #47baff16;background:#0b1d32}
.compare-view .compare-controls.simple select{flex:1;min-width:0;height:100%;border:0;color:#e3f2ff;background:transparent url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 16 16'%3E%3Cpath d='m4 6 4 4 4-4' fill='none' stroke='%239ca8ff' stroke-width='1.7' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") no-repeat right 14px center;appearance:none;padding:0 38px 0 11px;font-size:14px;font-weight:750;letter-spacing:normal;text-transform:none;cursor:pointer;box-shadow:none;outline:0}.compare-view .compare-controls.simple select option{background:#0b1b2b;color:#e3f2ff}
.compare-view .compare-controls.simple select:focus-visible{outline:0}
.compare-view .compare-checkboxes{gap:8px;align-items:stretch;min-height:48px}
.compare-view .compare-checkboxes label{min-height:48px;padding:10px 15px;gap:9px;border:1px solid #65a9dd35;border-radius:999px;background:#071525a8;color:#9eb5ce;font-size:13px;font-weight:750;box-shadow:inset 0 1px #b9e6ff09;transition:background .2s,border-color .2s,transform .2s,box-shadow .2s}
.compare-view .compare-checkboxes label:hover{border-color:#77caff80;transform:translateY(-2px)}
.compare-view .compare-checkboxes label:has(input:checked){border-color:#79caff80;background:#071525a8;color:#e3f2ff;box-shadow:inset 0 1px #b9e6ff12,0 0 16px #47baff16}
.compare-view .compare-checkboxes label:focus-within{outline:2px solid #83ceff;outline-offset:3px}
.compare-view .compare-checkboxes input{appearance:none;display:grid;place-content:center;width:17px;height:17px;margin:0;border:1px solid #7399b980;border-radius:5px;background:#0a1b2b;cursor:pointer;flex-shrink:0;transition:background .18s,border-color .18s}
.compare-view .compare-checkboxes input::before{content:'';width:8px;height:4px;border-left:2px solid #092139;border-bottom:2px solid #092139;transform:translateY(-1px) rotate(-45deg) scale(0);transition:transform .18s}
.compare-view .compare-checkboxes input:checked{background:#173653;border-color:#8bd4ff;box-shadow:0 0 10px #47baff32}.compare-view .compare-checkboxes input:checked::before{border-color:#aee5ff;transform:translateY(-1px) rotate(-45deg) scale(1)}
.compare-view .compare-controls .button{min-height:48px;padding:0 24px;border:1px solid #65b5ec50;border-radius:999px;background:#071525a8;color:#d8efff;font-size:14px;font-weight:800;white-space:nowrap;box-shadow:inset 0 1px #b9e6ff12,0 8px 22px #020a1644}
.compare-view .compare-controls .button:hover{color:#fff;border-color:#79caff9c;background:#0b1d32;transform:translateY(-2px);box-shadow:inset 0 1px #b9e6ff20,0 10px 26px #47baff20}
.compare-view .compare-controls .button:active{transform:scale(.98)}
.compare-view .info-box{position:relative;margin:20px 0;padding:16px 20px 16px 24px;border:1px solid #548cb330;border-left:3px solid #739ae7;border-radius:4px 14px 14px 4px;background:linear-gradient(100deg,#19324a80,#14203255);color:#a9c0d7}
.compare-view .info-box b{font-size:12px;color:#c6dfff;letter-spacing:.02em}
.compare-view .info-box p{font-size:13px;line-height:1.65;margin:5px 0 0}
.compare-view .comparison-grid{grid-template-columns:repeat(auto-fit,minmax(min(100%,265px),1fr));gap:16px}
.compare-view .comparison-card{--card-x:50%;--card-y:50%;position:relative;display:flex;flex-direction:column;min-width:0;padding:24px;overflow:hidden;border:1px solid #5888b044;border-radius:20px;background:linear-gradient(145deg,#172b40e8,#0b1525f0);box-shadow:0 15px 35px #0002,inset 0 1px #c4e7ff0c;animation:compare-enter .65s ease-out both;transition:transform .25s,border-color .25s,box-shadow .25s}
.compare-view .comparison-card::before{content:'';position:absolute;inset:0;pointer-events:none;background:radial-gradient(circle 230px at var(--card-x) var(--card-y),#69c8ff15,transparent 72%);opacity:0;transition:opacity .25s}
.compare-view .comparison-card::after{content:'↗';position:absolute;top:26px;right:24px;font-size:20px;color:#87bbeb;transition:transform .25s,color .25s}
.compare-view .comparison-card:hover{transform:translateY(-5px) scale(1.006);border-color:#79c6ff88;box-shadow:0 20px 40px #0004,0 0 25px #479dff10}
.compare-view .comparison-card:hover::before{opacity:1}
.compare-view .comparison-card:hover::after{transform:translate(2px,-2px);color:#d1eeff}
.compare-view .comparison-card:focus-visible{outline:2px solid #83ceff;outline-offset:4px}
.compare-view .comparison-card>div:first-child{flex:1}
.compare-view .comparison-card .ticker{padding:6px 11px;margin-right:32px;border:1px solid #74bdff4d;border-radius:9px;background:#1a3955;color:#cceaff;font-size:12px;font-weight:800;letter-spacing:.07em}
.compare-view .comparison-card h2{font-size:20px;line-height:1.35;margin:14px 0 7px;color:#eef5ff;letter-spacing:-.025em}
.compare-view .comparison-card small{color:#93abc4;font-size:12px;line-height:1.6}
.compare-view .comparison-card>strong{font-size:44px;line-height:1.2;margin-top:26px;font-variant-numeric:tabular-nums;letter-spacing:-.045em;font-weight:800}
.compare-view .comparison-card>strong.positive{color:#64dcb2}
.compare-view .comparison-card>strong.neutral{color:#acbfdc}
.compare-view .comparison-card>strong.negative{color:#ff8998}
.compare-view .comparison-card>p{font-size:13px;margin:8px 0 0;color:#b3c3d7}
.compare-view .comparison-bar{height:10px;margin:21px 0 11px;box-shadow:inset 0 1px 3px #0003;background:#25354b;transform-origin:left;animation:compare-bars .75s cubic-bezier(.22,.7,.3,1) both}
.compare-view .comparison-chart-panel{margin-top:24px;padding:26px;border:1px solid #619ecc45;border-radius:20px;background:radial-gradient(ellipse at 95% 0,#45487915,transparent 60%),linear-gradient(135deg,#14283cd9,#0b1626f2);box-shadow:0 16px 35px #0002}
.compare-view .comparison-chart-panel h2{font-size:22px;letter-spacing:-.025em;color:#e4f1ff}
.compare-view .comparison-chart-panel p{font-size:13px;line-height:1.6;margin-top:7px}
.compare-view .comparison-chart-wrap{margin-top:23px}
.compare-view>.empty{border:1px dashed #669acd55;border-radius:20px;padding:48px 24px;background:radial-gradient(ellipse at top,#24538120,transparent 80%);animation:compare-enter .65s ease-out both}
@keyframes compare-flow{to{stroke-dashoffset:-400}}
@keyframes compare-control-sweep{to{transform:translateX(100%)}}
@keyframes compare-pulse{50%{transform:scale(1.12);opacity:.45}}
@keyframes compare-enter{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
@keyframes compare-bars{from{transform:scaleX(0)}to{transform:scaleX(1)}}
@media(max-width:1000px){.compare-view .compare-controls.simple{grid-template-columns:150px minmax(0,1fr)}.compare-view .compare-controls .button{grid-column:1/-1;justify-self:end}.compare-view .page-head{padding-right:29%}.compare-bridge{width:28%;opacity:.65}}
@media(max-width:760px){.compare-view .compare-controls.simple{grid-template-columns:1fr;padding:18px;gap:18px}.compare-view .compare-controls .button{width:100%}.compare-view .page-head{min-height:0;padding:26px 0 24px}.compare-view .page-head>div:first-child{max-width:100%}.compare-bridge{width:210px;right:-12px;top:0;opacity:.12}.compare-bridge .bridge-signal,.compare-bridge .bridge-halo{animation:none}.compare-view .comparison-chart-panel{padding:20px}.compare-view .comparison-card{padding:22px}.compare-view .comparison-card:hover{transform:none}}
@media(prefers-reduced-motion:reduce){.compare-view *,.compare-view *::before,.compare-view *::after{animation:none!important;transition:none!important}}
</style>
<div class="compare-view">
<section class="page-head"><div><span class="eyebrow"><?=e($days === 'all'?'All-history':$days.'-day')?> comparison</span><h1>Compare favourite companies</h1><p>Compare each company over the same period, with article counts shown beside the sentiment results.</p></div></section>
<form class="panel compare-controls simple" method="get"><label class="compare-period">Time range<select name="days"><option value="7" <?=$days === '7'?'selected':''?>>7 days</option><option value="30" <?=$days === '30'?'selected':''?>>30 days</option><option value="90" <?=$days === '90'?'selected':''?>>90 days</option><option value="all" <?=$days === 'all'?'selected':''?>>All history</option></select></label><fieldset><legend>Companies to compare</legend><div class="compare-checkboxes"><?php foreach ($all as $c):?><label><input type="checkbox" name="companies[]" value="<?=$c['company_id']?>" <?=in_array((int)$c['company_id'], $selected, true)?'checked':''?>> <?=e($c['ticker_symbol'])?></label><?php endforeach?></div></fieldset><button class="button small">Update comparison</button></form>
<?php if (count($companies) >= 2):?><div class="info-box"><b>How to read the score</b><p><strong>−1</strong> means the coverage is more negative, <strong>0</strong> is balanced or neutral, and <strong>+1</strong> means it is more positive. Compare companies with similar article counts for the fairest result.</p></div><section class="panel comparison-chart-panel"><div class="comparison-chart-heading"><div><h2>Sentiment distribution</h2><p class="muted">Share of positive, neutral and negative articles in the selected period.</p></div><span class="score-scale" aria-label="Sentiment score scale"><i>−1 Negative</i><i>0 Neutral</i><i>+1 Positive</i></span></div><div class="comparison-chart-wrap"><canvas id="comparisonDistribution" data-companies='<?=e(json_encode($chartData))?>'></canvas><div class="chart-state" id="comparisonChartState">Preparing chart…</div></div></section><section class="comparison-summary" aria-label="Company sentiment summary"><?php foreach ($companies as $c):$total = (int)$c['total'];
$score = (float)$c['score'];?><a class="comparison-row" href="dashboard.php?company_id=<?=$c['company_id']?>"><span class="ticker"><?=e($c['ticker_symbol'])?></span><span class="comparison-company"><b><?=e($c['company_name'])?></b><small><?=e($c['exchange'])?> · <?=$total?> analysed article(s)</small></span><strong class="<?=$score>.15?'positive':($score<-.15?'negative':'neutral')?>"><?=number_format($score, 2)?></strong><span class="comparison-mix"><span class="comparison-bar"><i class="positive" style="width:<?=$total?round($c['positive']/$total*100):0?>%"></i><i class="neutral" style="width:<?=$total?round($c['neutral']/$total*100):0?>%"></i><i class="negative" style="width:<?=$total?round($c['negative']/$total*100):0?>%"></i></span><small>Positive <?=$c['positive'] ?? 0?> · Neutral <?=$c['neutral'] ?? 0?> · Negative <?=$c['negative'] ?? 0?></small></span><span class="comparison-open" aria-hidden="true">→</span></a><?php endforeach?></section><?php else:?><div class="empty"><h3>Choose at least two favourites</h3><p>Select two or more companies above. Add more favourites if needed.</p><a class="button" href="search.php">Browse companies</a></div><?php endif?></div>
<?php if (count($companies) >= 2):?><script>document.addEventListener('DOMContentLoaded',()=>setTimeout(()=>{const chart=window.Chart?.getChart('comparisonDistribution');if(!chart)return;chart.data.datasets.forEach(dataset=>{if(dataset.label==='Neutral')dataset.backgroundColor='#94a3b8'});chart.options.scales.y.ticks.font={weight:'600'};chart.update('none')},0));</script><?php endif?>
<?php require __DIR__.'/includes/footer.php';?>
