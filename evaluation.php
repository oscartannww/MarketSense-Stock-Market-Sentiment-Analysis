<?php
declare(strict_types = 1);
require __DIR__.'/includes/admin_auth.php';
$labels = ['positive', 'neutral', 'negative'];
$target = 100;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $newsId = filter_input(INPUT_POST, 'news_id', FILTER_VALIDATE_INT);
    $human = $_POST['human_label'] ?? '';
    $notes = mb_substr(trim($_POST['evaluator_notes'] ?? ''), 0, 1000);
    $returnQuery = trim($_POST['return_query'] ?? '');
    if ($newsId && in_array($human, $labels, true)) {
        $s = db()->prepare('SELECT sentiment_label FROM sentiment_results WHERE news_id=?');
        $s->execute([$newsId]);
        $model = $s->fetchColumn();
        if ($model) {
            $exists = db()->prepare('SELECT evaluation_id FROM model_evaluation_items WHERE news_id=?');
            $exists->execute([$newsId]);
            $editing = (bool)$exists->fetchColumn();
            $u = db()->prepare('INSERT INTO model_evaluation_items(news_id,human_label,model_label,evaluator_notes,evaluated_by) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE human_label=VALUES(human_label),model_label=VALUES(model_label),evaluator_notes=VALUES(evaluator_notes),evaluated_by=VALUES(evaluated_by),evaluated_at=CURRENT_TIMESTAMP');
            $u->execute([$newsId, $human, $model, $notes?:null, $_SESSION['user_id']]);
            flash('success', $editing?'Evaluation record updated.':'Human label saved. FinBERT’s prediction is now visible below.');
            redirect('evaluation.php'.($returnQuery?'?'.$returnQuery:''));
        }
    }
    flash('error', 'Select a valid human label.');
    redirect('evaluation.php');
}
$allRows = db()->query('SELECT e.*,n.title,n.source,n.published_at,c.company_id,c.company_name,c.ticker_symbol,r.positive_score,r.neutral_score,r.negative_score,u.name evaluator_name FROM model_evaluation_items e JOIN news_articles n ON n.news_id=e.news_id JOIN companies c ON c.company_id=n.company_id JOIN sentiment_results r ON r.news_id=n.news_id JOIN users u ON u.user_id=e.evaluated_by ORDER BY e.evaluated_at DESC')->fetchAll();
$total = count($allRows);
$correct = count(array_filter($allRows, fn($r) => $r['human_label'] === $r['model_label']));
$incorrect = $total-$correct;
$matrix = [];
$metrics = [];
$macroP = $macroR = $macroF1 = $weightedF1 = 0;
foreach ($labels as $h)foreach ($labels as $m)$matrix[$h][$m] = 0;
foreach ($allRows as $row)$matrix[$row['human_label']][$row['model_label']]++;
foreach ($labels as $label) {
    $tp = $fp = $fn = $support = 0;
    foreach ($allRows as $r) {
        if ($r['human_label'] === $label)$support++;
        if ($r['human_label'] === $label && $r['model_label'] === $label)$tp++;
        elseif ($r['human_label'] !== $label && $r['model_label'] === $label)$fp++;
        elseif ($r['human_label'] === $label && $r['model_label'] !== $label)$fn++;
    }
    $p = $tp+$fp?$tp/($tp+$fp):0;
    $rec = $tp+$fn?$tp/($tp+$fn):0;
    $f1 = $p+$rec?2*$p*$rec/($p+$rec):0;
    $metrics[$label] = ['precision' => $p, 'recall' => $rec, 'f1' => $f1, 'support' => $support];
    $macroP += $p;
    $macroR += $rec;
    $macroF1 += $f1;
    $weightedF1 += $f1*$support;
}
$macroP /= 3;
$macroR /= 3;
$macroF1 /= 3;
$weightedF1 = $total?$weightedF1/$total:0;
$progress = min(100, $total/$target*100);
$match = $_GET['match'] ?? '';
$humanFilter = $_GET['human'] ?? '';
$modelFilter = $_GET['model'] ?? '';
$companyFilter = (int)($_GET['company'] ?? 0);
$sourceFilter = trim($_GET['source'] ?? '');
$rows = array_values(array_filter($allRows, function ($r)use($match, $humanFilter, $modelFilter, $companyFilter, $sourceFilter) {
    if ($match === 'correct' && $r['human_label'] !== $r['model_label'])return false;
    if ($match === 'incorrect' && $r['human_label'] === $r['model_label'])return false;
    if (in_array($humanFilter, ['positive', 'neutral', 'negative'], true) && $r['human_label'] !== $humanFilter)return false;
    if (in_array($modelFilter, ['positive', 'neutral', 'negative'], true) && $r['model_label'] !== $modelFilter)return false;
    if ($companyFilter && (int)$r['company_id'] !== $companyFilter)return false;
    if ($sourceFilter !== '' && $r['source'] !== $sourceFilter)return false;
    return true;
}));
$filterCompanies = [];
$filterSources = [];
foreach ($allRows as $r) {
    $filterCompanies[$r['company_id']] = $r['ticker_symbol'].' · '.$r['company_name'];
    $filterSources[$r['source']] = $r['source'];
}
asort($filterCompanies);
ksort($filterSources);
$candidates = db()->query('SELECT n.news_id,n.title,n.source,n.published_at,c.company_name,c.ticker_symbol FROM news_articles n JOIN companies c ON c.company_id=n.company_id JOIN sentiment_results r ON r.news_id=n.news_id LEFT JOIN model_evaluation_items e ON e.news_id=n.news_id WHERE e.evaluation_id IS NULL ORDER BY (SELECT COUNT(*) FROM model_evaluation_items ex JOIN news_articles nx ON nx.news_id=ex.news_id WHERE nx.company_id=n.company_id) ASC,n.published_at DESC LIMIT 8')->fetchAll();
$returnQuery = http_build_query(array_filter(['match' => $match, 'human' => $humanFilter, 'model' => $modelFilter, 'company' => $companyFilter?:null, 'source' => $sourceFilter]));
$pageTitle = 'Model evaluation';
require __DIR__.'/includes/header.php';?>
<link rel="stylesheet" href="<?=APP_URL?>/assets/css/evaluation_publish.css?v=2">
<section class="page-head evaluation-head"><div><span class="eyebrow">ADMIN · ACADEMIC TESTING</span><h1>FinBERT evaluation</h1><p>Label articles independently, then review how closely FinBERT agrees.</p></div><a class="button ghost" href="export_evaluation.php">Export CSV</a></section>
<section class="panel evaluation-progress"><div class="progress-copy"><div><span class="eyebrow">YOUR PROGRESS</span><h2><?=$total?> of <?=$target?> articles evaluated</h2><p><?=$total >= $target?'Recommended target reached.':($target-$total).' labels remaining to reach the recommended target.'?></p></div><strong><?=number_format($progress)?>%</strong></div><div class="progress-track"><i style="width:<?=$progress?>%"></i></div></section>
<section class="evaluation-quick-stats"><article class="panel"><span>Accuracy</span><strong><?=$total?number_format($correct/$total*100, 1):'0.0'?>%</strong></article><article class="panel"><span>Macro F1</span><strong><?=number_format($macroF1*100, 1)?>%</strong></article><article class="panel positive-stat"><span>Correct</span><strong><?=$correct?></strong></article><article class="panel negative-stat"><span>Incorrect</span><strong><?=$incorrect?></strong></article></section>
<section class="evaluation-main-grid">
<section class="panel label-workspace"><div class="section-title"><div><span class="eyebrow">STEP 1</span><h2>Label an article</h2><p class="muted">Read first, then choose your own judgement.</p></div><span class="blind-badge">◉ FinBERT hidden</span></div><?php foreach ($candidates as $index => $c):?><form method="post" class="label-card <?=$index === 0?'current':''?>"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="news_id" value="<?=$c['news_id']?>"><div class="label-card-copy"><span><?=e($c['ticker_symbol'])?> · <?=e($c['source'])?></span><button class="evaluation-read" type="button" data-news-id="<?=$c['news_id']?>"><?=e($c['title'])?></button></div><div class="label-actions"><label class="sr-only" for="label<?=$c['news_id']?>">Human sentiment</label><select id="label<?=$c['news_id']?>" name="human_label" required><option value="">Choose sentiment…</option><option value="positive">Positive</option><option value="neutral">Neutral</option><option value="negative">Negative</option></select><button class="button small">Save</button></div><details class="note-toggle"><summary>＋ Add an optional note</summary><textarea name="evaluator_notes" maxlength="1000" rows="2" placeholder="Why did you choose this label?"></textarea></details></form><?php endforeach?><?php if (!$candidates):?><div class="empty compact"><p>All currently available articles have been evaluated.</p></div><?php endif?><p class="candidate-help">Showing up to 8 articles at a time, prioritised across less-evaluated companies.</p></section>
<section class="panel matrix-card"><div><span class="eyebrow">STEP 2</span><h2>See where predictions differ</h2><p class="muted">Rows show human labels. Columns show FinBERT.</p></div><div class="confusion-matrix"><span></span><?php foreach ($labels as $label):?><b><?=ucfirst($label)?></b><?php endforeach?><?php foreach ($labels as $human):?><b>Human<br><?=ucfirst($human)?></b><?php foreach ($labels as $model):?><span class="<?=$human === $model?'correct':'error'?>"><?=$matrix[$human][$model]?></span><?php endforeach;
endforeach?></div><p class="matrix-help"><i></i> Green cells are matches. Other cells show classification mistakes.</p></section>
</section>
<section class="panel records-panel"><div class="section-title"><div><span class="eyebrow">STEP 3</span><h2>Review completed records</h2><p class="muted"><?=count($rows)?> of <?=$total?> records shown</p></div></div><details class="filter-drawer" <?=array_filter([$match, $humanFilter, $modelFilter, $companyFilter, $sourceFilter])?'open':''?>><summary>Filter evaluation records</summary><form class="evaluation-filters" method="get"><select name="match"><option value="">All results</option><option value="correct" <?=$match === 'correct'?'selected':''?>>Matches only</option><option value="incorrect" <?=$match === 'incorrect'?'selected':''?>>Mismatches only</option></select><select name="human"><option value="">Any human label</option><?php foreach ($labels as $label):?><option value="<?=$label?>" <?=$humanFilter === $label?'selected':''?>>Human: <?=ucfirst($label)?></option><?php endforeach?></select><select name="model"><option value="">Any FinBERT label</option><?php foreach ($labels as $label):?><option value="<?=$label?>" <?=$modelFilter === $label?'selected':''?>>FinBERT: <?=ucfirst($label)?></option><?php endforeach?></select><select name="company"><option value="">Any company</option><?php foreach ($filterCompanies as $id => $name):?><option value="<?=$id?>" <?=$companyFilter === (int)$id?'selected':''?>><?=e($name)?></option><?php endforeach?></select><select name="source"><option value="">Any source</option><?php foreach ($filterSources as $source):?><option value="<?=e($source)?>" <?=$sourceFilter === $source?'selected':''?>><?=e($source)?></option><?php endforeach?></select><button class="button small">Apply filters</button><a href="evaluation.php">Reset</a></form></details>
<div class="table-wrap"><table class="evaluation-record-table"><thead><tr><th>Article</th><th>Human</th><th>FinBERT</th><th>Result</th><th></th></tr></thead><tbody><?php foreach ($rows as $r):?><tr><td><b><?=e(mb_strimwidth($r['title'], 0, 70, '…'))?></b><small><?=e($r['ticker_symbol'])?> · <?=e($r['source'])?></small></td><td><span class="badge <?=e($r['human_label'])?>"><?=ucfirst(e($r['human_label']))?></span></td><td><span class="badge <?=e($r['model_label'])?>"><?=ucfirst(e($r['model_label']))?></span></td><td><span class="match-pill <?=$r['human_label'] === $r['model_label']?'yes':'no'?>"><?=$r['human_label'] === $r['model_label']?'✓ Match':'✕ Different'?></span></td><td><details class="edit-evaluation"><summary>Edit</summary><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="news_id" value="<?=$r['news_id']?>"><input type="hidden" name="return_query" value="<?=e($returnQuery)?>"><select name="human_label"><?php foreach ($labels as $label):?><option value="<?=$label?>" <?=$r['human_label'] === $label?'selected':''?>><?=ucfirst($label)?></option><?php endforeach?></select><textarea name="evaluator_notes" maxlength="1000" rows="3" placeholder="Optional note…"><?=e($r['evaluator_notes'])?></textarea><small><?=e($r['evaluator_name'])?> · <?=date('d M Y H:i', strtotime($r['updated_at']))?></small><button class="button small">Save changes</button></form></details></td></tr><?php endforeach?><?php if (!$rows):?><tr><td colspan="5" class="muted">No evaluation records match these filters.</td></tr><?php endif?></tbody></table></div></section>
<details class="panel advanced-evaluation"><summary><div><span class="eyebrow">OPTIONAL DETAIL</span><h2>Advanced metrics and methodology</h2><p>Open this section when preparing your FYP analysis.</p></div><b>View details ＋</b></summary><div class="advanced-content"><section><h3>Performance by class</h3><div class="table-wrap"><table><thead><tr><th>Class</th><th>Precision</th><th>Recall</th><th>F1</th><th>Samples</th></tr></thead><tbody><?php foreach ($metrics as $label => $m):?><tr><td><?=ucfirst($label)?></td><td><?=number_format($m['precision']*100, 1)?>%</td><td><?=number_format($m['recall']*100, 1)?>%</td><td><b><?=number_format($m['f1']*100, 1)?>%</b></td><td><?=$m['support']?></td></tr><?php endforeach?></tbody></table></div><p>Macro precision <?=number_format($macroP*100, 1)?>% · Macro recall <?=number_format($macroR*100, 1)?>% · Weighted F1 <?=number_format($weightedF1*100, 1)?>%</p></section><section><h3>Evaluation methodology</h3><ol><li>The human judgement is treated as the reference label.</li><li>FinBERT stays hidden until the label is submitted.</li><li>Use multiple companies, sources and sentiment classes.</li><li>Accuracy measures overall correctness; Macro F1 treats classes equally.</li><li>Financial tone can be subjective, so a second evaluator would strengthen reliability.</li><li>This evaluates text classification—not investment performance.</li></ol></section></div></details>
<?php require __DIR__.'/includes/footer.php';?>
