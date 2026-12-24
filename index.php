<?php $pageTitle = 'Financial news sentiment';
$pageCss = 'home.css?v=8';
require __DIR__.'/includes/header.php';
require_once __DIR__.'/includes/company_directory.php';
try {
    $articleCount = (int)db()->query('SELECT COUNT(*) FROM sentiment_results')->fetchColumn();
    $labelRows = db()->query('SELECT sentiment_label,COUNT(*) total FROM sentiment_results GROUP BY sentiment_label')->fetchAll();
    $labelCounts = ['positive' => 0, 'neutral' => 0, 'negative' => 0];
    foreach ($labelRows as $row)$labelCounts[$row['sentiment_label']] = (int)$row['total'];
    $favouriteCount = 0;
    if ($user) {
        $s = db()->prepare('SELECT COUNT(*) FROM user_favorite_companies WHERE user_id=?');
        $s->execute([$user['user_id']]);
        $favouriteCount = (int)$s->fetchColumn();
    }
} catch (Throwable $e) {
    $articleCount = $favouriteCount = 0;
    $labelCounts = ['positive' => 0, 'neutral' => 0, 'negative' => 0];
}
$popularTickers = ['AAPL', 'MSFT', 'NVDA', 'AMZN', 'GOOGL', 'META', 'TSLA', 'JPM', 'NFLX', 'AMD'];
$popularFallback = ['AAPL' => ['name' => 'Apple Inc.', 'exchange' => 'NASDAQ'], 'MSFT' => ['name' => 'Microsoft Corporation', 'exchange' => 'NASDAQ'], 'NVDA' => ['name' => 'NVIDIA Corporation', 'exchange' => 'NASDAQ'], 'AMZN' => ['name' => 'Amazon.com, Inc.', 'exchange' => 'NASDAQ'], 'GOOGL' => ['name' => 'Alphabet Inc.', 'exchange' => 'NASDAQ'], 'META' => ['name' => 'Meta Platforms, Inc.', 'exchange' => 'NASDAQ'], 'TSLA' => ['name' => 'Tesla, Inc.', 'exchange' => 'NASDAQ'], 'JPM' => ['name' => 'JPMorgan Chase & Co.', 'exchange' => 'NYSE'], 'NFLX' => ['name' => 'Netflix, Inc.', 'exchange' => 'NASDAQ'], 'AMD' => ['name' => 'Advanced Micro Devices, Inc.', 'exchange' => 'NASDAQ']];
$directoryMap = [];
foreach (us_company_directory() as $entry)$directoryMap[strtoupper($entry['ticker'])] = $entry;
$popularCompanies = [];
foreach ($popularTickers as $ticker) {
    $entry = $directoryMap[$ticker] ?? ['ticker' => $ticker, 'name' => $popularFallback[$ticker]['name'], 'exchange' => $popularFallback[$ticker]['exchange']];
    $popularCompanies[] = $entry;
}
$companyCount = count(us_company_directory());?>
<div class="premium-home kage-fintech">
<canvas id="market-gl" aria-hidden="true" data-runtime="<?=APP_URL?>/assets/js/three.kage.min.js"></canvas>
<div class="market-vignette" aria-hidden="true"></div>
<div class="market-rail" aria-label="Homepage chapters"></div>
<section class="hero home-hero scene" id="market-hero" data-cam="0" aria-label="Market intelligence">
<div class="hero-copy" data-rv="up"><span class="eyebrow"><i class="status-dot"></i> FINBERT-POWERED US MARKET RESEARCH</span><?php if ($user):?><p class="welcome-back">Welcome back, <?=e(explode(' ', $user['name'])[0])?></p><?php endif?><h1 class="display" data-rv="up">Understand the market<br><em>before it moves.</em></h1><p>Transform US company news into clear positive, neutral and negative sentiment—then see the evidence behind every signal.</p><div class="actions"><a class="button hero-primary" href="<?=APP_URL?>/<?=$user?'search.php':'register.php'?>"><?=$user?'Explore companies →':'Start analysing →'?></a><?php if (!$user):?><a class="button ghost hero-secondary" href="<?=APP_URL?>/login.php">I already have an account</a><?php else:?><a class="button ghost hero-secondary" href="<?=APP_URL?>/favorites.php">View <?=$favouriteCount?> favourite<?=$favouriteCount === 1?'':'s'?></a><?php endif?></div><div class="trust-row"><span>Finance-specific AI</span><span>Source-linked results</span><span>Transparent scoring</span></div></div>
<div class="hero-scene-note"><span class="scene-status"></span> FINANCIAL NEWS → MARKET SENTIMENT<small>Illustrative data environment · not live prices</small></div>
<div class="hero-wordmark" aria-hidden="true">MarketSense</div>
<a class="scroll-cue" href="#market-discover"><span>SCROLL TO DISCOVER</span><i></i><b>↓</b></a>
</section>
<section class="scene discovery-scene" id="market-discover" data-cam="1">
<div class="scene-heading" data-rv="fade"><span>01 / DISCOVER</span><i></i><span>MARKETSENSE</span></div>
<div class="scene-intro" data-rv="up"><h2 class="display">Every company.<br>A story to explore.</h2><p>Find the names you know. Discover the news you need. Search by company name or ticker and open your existing analysis workspace.</p></div>
<section class="home-companies" data-rv="up"><div class="section-title"><div><span class="eyebrow">POPULAR US STOCKS</span><h2>Start with what the market watches</h2><p>A focused starting list of widely followed NASDAQ and NYSE companies.</p></div><a href="<?=APP_URL?>/<?=$user?'search.php':'register.php'?>">Search all US companies <span>→</span></a></div><div class="ticker-carousel"><button class="ticker-scroll-button previous" type="button" data-ticker-scroll="-1" aria-label="Previous popular companies">‹</button><div class="ticker-cloud" id="popularTickerCarousel" tabindex="0" aria-label="Popular US companies"><?php foreach ($popularCompanies as $c):?><?php if ($user):?><form method="post" action="<?=APP_URL?>/api/add_market_company.php" title="<?=e($c['name'])?>"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="ticker" value="<?=e($c['ticker'])?>"><input type="hidden" name="exchange" value="<?=e($c['exchange'])?>"><button type="submit"><b><?=e($c['ticker'])?></b><small><?=e($c['exchange'])?></small><span>Open →</span></button></form><?php else:?><a href="<?=APP_URL?>/register.php" title="<?=e($c['name'])?>"><b><?=e($c['ticker'])?></b><small><?=e($c['exchange'])?></small><span>Open →</span></a><?php endif?><?php endforeach?></div><button class="ticker-scroll-button next" type="button" data-ticker-scroll="1" aria-label="Next popular companies">›</button></div></section>
<section class="home-stats" aria-label="MarketSense statistics" data-rv="up"><article><strong data-count="<?=number_format($companyCount)?>"><?=number_format($companyCount)?></strong><span>US companies</span></article><article><strong data-count="<?=number_format($articleCount)?>"><?=number_format($articleCount)?></strong><span>Articles analysed</span></article><article><strong data-count="<?=number_format($labelCounts['positive'])?>"><?=number_format($labelCounts['positive'])?></strong><span>Positive results</span></article><article><strong data-count="<?=number_format($labelCounts['negative'])?>"><?=number_format($labelCounts['negative'])?></strong><span>Negative results</span></article></section>
</section>
<section class="scene sentiment-scene" id="market-sentiment" data-cam="2">
<div class="scene-heading" data-rv="fade"><span>02 / READ THE SENTIMENT</span><i></i><span>MARKETSENSE</span></div>
<div class="sentiment-layout"><div class="scene-intro" data-rv="up"><h2 class="display">Behind every headline,<br>a different signal.</h2><p>Understand what financial news is saying. Explore positive, neutral and negative coverage, with the evidence behind every classification.</p><div class="sentiment-key"><span><i></i>Positive</span><span><i></i>Neutral</span><span><i></i>Negative</span></div></div>
<div class="sentiment-example" data-rv="up"><div class="hero-visual" aria-label="Illustrative sentiment visual"><div class="hero-orbit orbit-one"></div><div class="hero-orbit orbit-two"></div><div class="floating-ticker ticker-nvda"><span>NVDA</span><b>+2.4%</b><i></i></div><div class="floating-ticker ticker-msft"><span>MSFT</span><b>+0.8%</b><i></i></div><div class="hero-card"><div class="card-top"><div><div class="pulse">EXAMPLE NEWS SENTIMENT</div><small>NVIDIA · 24 illustrative articles</small></div><span class="live-pill">Example</span></div><div class="score">+0.34</div><strong class="home-example-label positive">Overall sentiment: Positive</strong><div class="muted">Positive coverage outweighs negative coverage in this example.</div><div class="bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><div class="mini-legend"><span><i class="positive-dot"></i>Positive 54%</span><span><i class="neutral-dot"></i>Neutral 26%</span><span><i class="negative-dot"></i>Negative 20%</span></div></div></div></div></div>
</section>
<section class="scene analysis-scene" id="market-analysis" data-cam="3">
<div class="scene-heading" data-rv="fade"><span>03 / FINANCE-SPECIFIC AI</span><i></i><span>MARKETSENSE</span></div>
<section class="finbert-home panel" data-rv="up"><div class="finbert-mark">FB</div><div><span class="eyebrow">WHY FINBERT?</span><h2>Built to understand financial language</h2><p>FinBERT is designed for financial text, helping MarketSense interpret language such as guidance, margin pressure and earnings performance more appropriately than a general-purpose sentiment tool.</p></div></section>
<div class="analysis-flow" aria-label="Analysis stages"><span data-rv="up"><small>01</small>FINANCIAL NEWS</span><b aria-hidden="true">→</b><span data-rv="up"><small>02</small>FINBERT ANALYSIS</span><b aria-hidden="true">→</b><span data-rv="up"><small>03</small>SENTIMENT</span><b aria-hidden="true">→</b><span data-rv="up"><small>04</small>MARKET CONTEXT</span></div>
<section class="section-intro" data-rv="up"><span class="eyebrow">HOW IT WORKS</span><h2>From headline to insight<br>in three clear steps</h2><p>MarketSense keeps the workflow straightforward and every result traceable.</p></section><section class="features" data-rv="up"><article><b>01</b><div class="feature-icon">⌕</div><h3>Choose a company</h3><p>Search selected US-listed companies using a familiar company name or ticker symbol.</p></article><article><b>02</b><div class="feature-icon">◎</div><h3>Analyse the news</h3><p>FinBERT classifies finance-specific language and preserves probability scores.</p></article><article><b>03</b><div class="feature-icon">↗</div><h3>Explore the evidence</h3><p>Compare trends, filter history and open every underlying source article.</p></article></section>
</section>
<section class="scene history-scene" id="market-history" data-cam="4">
<div class="scene-heading" data-rv="fade"><span>04 / SEE THE BIGGER PICTURE</span><i></i><span>MARKETSENSE</span></div>
<div class="scene-intro" data-rv="up"><h2 class="display">One headline is a moment.<br>History adds perspective.</h2><p>Follow daily sentiment, compare companies and revisit the original sources. Your existing tools, connected in one place.</p></div>
<div class="history-illustration" data-rv="up" role="img" aria-label="Illustrative sentiment trend, not actual market data"><span>ILLUSTRATIVE SENTIMENT TREND</span><svg viewBox="0 0 1000 220" fill="none" aria-hidden="true"><path d="M0 55H1000M0 110H1000M0 165H1000" stroke="currentColor" opacity=".15"/><path class="history-line" d="M0 160C50 160 60 85 110 115S160 170 220 110S280 65 340 95S400 125 470 70S520 100 590 70S650 140 710 85S780 100 830 55S925 75 1000 20" stroke="#7fbaff" stroke-width="2.5"/><circle cx="470" cy="70" r="5" fill="#35d49a"/><circle cx="710" cy="85" r="5" fill="#7fbaff"/><circle cx="1000" cy="20" r="5" fill="#35d49a"/></svg><div><span>PAST COVERAGE</span><span>DAILY CONTEXT</span><span>RECENT COVERAGE</span></div></div>
<section class="section-intro capability-intro" data-rv="up"><span class="eyebrow">PLATFORM CAPABILITIES</span><h2>More than a sentiment score</h2></section><section class="home-capabilities" data-rv="up"><article><span>◉</span><h3>Confidence and evidence</h3><p>Review class probabilities, explanations and original article sources.</p></article><article><span>⌕</span><h3>News discovery</h3><p>Search analysed articles by keyword, topic, relevance and sentiment.</p></article><article><span>⇄</span><h3>Company comparison</h3><p>Compare sentiment distributions across selected US companies.</p></article><article><span>★</span><h3>Favourites and alerts</h3><p>Save companies and monitor positive, negative or keyword-based news.</p></article><article><span>↗</span><h3>Market context</h3><p>View historical stock prices alongside daily news sentiment.</p></article><article><span>✓</span><h3>Model evaluation</h3><p>Compare FinBERT predictions with independent human labels.</p></article></section>
</section>
<section class="scene closing-scene" id="market-start" data-cam="5">
<div class="scene-heading" data-rv="fade"><span>05 / YOUR NEXT PERSPECTIVE</span><i></i><span>MARKETSENSE</span></div>
<div class="closing-copy" data-rv="up"><span class="eyebrow">FROM INFORMATION TO UNDERSTANDING</span><h2 class="display">See what the<br>market is feeling.</h2><p>Start with a company. Let the news tell its story.</p><a class="button hero-primary" href="<?=APP_URL?>/<?=$user?'search.php':'register.php'?>"><?=$user?'Explore companies →':'Start analysing →'?></a><?php if (!$user):?><a class="closing-signin" href="<?=APP_URL?>/login.php">I already have an account →</a><?php endif?></div>
<section class="academic-notice" data-reveal><span>Academic project</span><p><b>MarketSense is a research and educational system.</b> Sentiment results describe the tone of financial news. They are not stock-price predictions, trading recommendations or financial advice.</p></section>
</section>
</div>
<script src="<?=APP_URL?>/assets/js/home_carousel.js?v=3"></script><script src="<?=APP_URL?>/assets/js/three.kage.min.js" defer></script><script src="<?=APP_URL?>/assets/js/home_motion.js?v=3" defer></script><?php require __DIR__.'/includes/footer.php';?>
