<?php
require_once __DIR__.'/auth.php';
$adminUser = current_user();
if (!$adminUser || ($adminUser['role'] ?? 'user') !== 'admin') {
    http_response_code(403);
    $pageTitle = 'Access denied';
    require __DIR__.'/header.php';?><section class="auth"><div class="panel access-denied"><span class="settings-icon">!</span><h1>Admin access required</h1><p>This area is available only to MarketSense administrators.</p><a class="button" href="<?=APP_URL?>/search.php">Return to companies</a></div></section><?php require __DIR__.'/footer.php';
    exit;
}

