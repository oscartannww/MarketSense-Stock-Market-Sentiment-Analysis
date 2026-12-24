<?php
declare(strict_types = 1);
require __DIR__.'/includes/admin_auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $target = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $role = in_array($_POST['role'] ?? '', ['user', 'admin'], true)?$_POST['role']:null;
    if ($target && $role && $target !== (int)$_SESSION['user_id']) {
        db()->prepare('UPDATE users SET role=? WHERE user_id=?')->execute([$role, $target]);
        flash('success', 'User role updated.');
    } elseif ($target === (int)$_SESSION['user_id'])flash('error', 'You cannot change your own role while signed in.');
    redirect('admin.php');
}
$stats = ['users' => (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn(), 'companies' => (int)db()->query('SELECT COUNT(*) FROM companies')->fetchColumn(), 'articles' => (int)db()->query('SELECT COUNT(*) FROM news_articles')->fetchColumn()];
$companies = db()->query('SELECT c.*,(SELECT COUNT(*) FROM news_articles n WHERE n.company_id=c.company_id) article_count,(SELECT MAX(r.analysed_at) FROM news_articles n2 JOIN sentiment_results r ON r.news_id=n2.news_id WHERE n2.company_id=c.company_id) last_analysed FROM companies c ORDER BY c.company_name')->fetchAll();
$users = db()->query('SELECT user_id,name,email,role,created_at FROM users ORDER BY created_at DESC')->fetchAll();
$cache = __DIR__.'/finbert/cache';
$health = ['News provider' => NEWS_API_KEY !== ''?'Configured':'Demo mode — API key missing', 'FinBERT Python' => is_executable(PYTHON_BIN)?'Ready':'Not executable', 'FinBERT model cache' => is_dir($cache) && is_writable($cache)?'Writable':'Needs attention', 'Database' => 'Connected', 'Session timeout' => '15 minutes'];
$pageTitle = 'Admin dashboard';
require __DIR__.'/includes/header.php';?>
<section class="page-head"><div><span class="eyebrow">ADMINISTRATION</span><h1>Admin dashboard</h1><p>Review users, cached companies and production readiness.</p></div></section>
<section class="admin-stats"><article class="panel"><span>Registered users</span><strong><?=$stats['users']?></strong></article><article class="panel"><span>Cached companies</span><strong><?=$stats['companies']?></strong></article><article class="panel"><span>News articles</span><strong><?=$stats['articles']?></strong></article></section>
<a class="panel admin-tool-link" href="evaluation.php"><span class="settings-icon">✓</span><div><span class="eyebrow">ACADEMIC TESTING</span><h2>FinBERT evaluation</h2><p>Label articles and review model accuracy, precision, recall and F1 scores.</p></div><b>Open evaluation →</b></a>
<section class="admin-grid"><section class="panel settings-card"><div class="settings-card-head"><span class="settings-icon">◎</span><div><h2>System health</h2><p>Configuration checks for publishing.</p></div></div><div class="health-list"><?php foreach ($health as $label => $value):$ok = !str_contains($value, 'missing') && !str_contains($value, 'attention') && !str_contains($value, 'Not ');?><div><span><?=e($label)?></span><b class="<?=$ok?'positive':'negative'?>"><?=$ok?'✓':'!'?> <?=e($value)?></b></div><?php endforeach?></div><p class="muted">Companies are loaded automatically from the US market directory. Manual company creation has been removed.</p></section>
<section class="panel admin-users"><div class="section-title"><div><h2>User accounts</h2><p class="muted">Change roles carefully. Admins can access evaluation and administration.</p></div></div><div class="admin-user-list"><?php foreach ($users as $u):?><div><span class="avatar"><?=e(strtoupper(mb_substr($u['name'], 0, 1)))?></span><p><b><?=e($u['name'])?></b><small><?=e($u['email'])?> · joined <?=date('d M Y', strtotime($u['created_at']))?></small></p><?php if ((int)$u['user_id'] === (int)$_SESSION['user_id']):?><span class="role-badge <?=e($u['role'])?>"><?=ucfirst(e($u['role']))?> · You</span><?php else:?><form method="post" class="role-form"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="user_id" value="<?=$u['user_id']?>"><select name="role" aria-label="Role for <?=e($u['name'])?>"><option value="user" <?=$u['role'] === 'user'?'selected':''?>>User</option><option value="admin" <?=$u['role'] === 'admin'?'selected':''?>>Admin</option></select><button class="button small">Update</button></form><?php endif?></div><?php endforeach?></div></section></section>
<section class="panel admin-company-list"><div class="section-title"><div><h2>Cached company workspaces</h2><p class="muted">Created automatically when a user opens a company from US stock search.</p></div><span class="role-badge admin"><?=count($companies)?> total</span></div><div class="table-wrap"><table><thead><tr><th>Company</th><th>Ticker</th><th>Exchange</th><th>Articles</th><th>Last analysed</th><th>Dashboard</th></tr></thead><tbody><?php foreach ($companies as $c):?><tr><td><b><?=e($c['company_name'])?></b></td><td><?=e($c['ticker_symbol'])?></td><td><?=e($c['exchange'])?></td><td><?=$c['article_count']?></td><td><?=$c['last_analysed']?date('d M Y H:i', strtotime($c['last_analysed'])):'Never'?></td><td><a href="dashboard.php?company_id=<?=$c['company_id']?>">Open →</a></td></tr><?php endforeach?></tbody></table></div></section>
<?php require __DIR__.'/includes/footer.php';?>
