<?php
require_once __DIR__.'/functions.php';
$user = current_user();
$flash = take_flash();
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$unread = 0;
if ($user) {
    try {
        $s = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
        $s->execute([$user['user_id']]);
        $unread = (int)$s->fetchColumn();
    } catch (Throwable $e) {
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="<?=$currentPage === 'index.php'?'#111210':'#101714'?>"><meta name="csrf" content="<?=e(csrf_token())?>"><title><?=e($pageTitle ?? APP_NAME)?> · <?=APP_NAME?></title><link rel="stylesheet" href="<?=APP_URL?>/assets/css/app.css?v=8"><link rel="stylesheet" href="<?=APP_URL?>/assets/css/ui.css?v=10"><?php if (!empty($pageCss)):?><link rel="stylesheet" href="<?=APP_URL?>/assets/css/<?=e($pageCss)?>"><?php endif?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script><script src="<?=APP_URL?>/assets/js/app.js?v=11" defer></script><script src="<?=APP_URL?>/assets/js/analytics.js?v=3" defer></script><script src="<?=APP_URL?>/assets/js/evaluation_reader.js?v=1" defer></script><script src="<?=APP_URL?>/assets/js/analysis_progress.js?v=1" defer></script></head>
<body><a class="skip-link" href="#main-content">Skip to content</a><?php if ($user || $currentPage !== 'index.php'):?><header class="topbar"><a class="brand" href="<?=APP_URL?>/index.php"><span class="brand-word">MarketSense</span></a><nav aria-label="Primary navigation"><?php if ($user):?><span class="nav-primary"><a class="nav-link <?=$currentPage === 'search.php'?'active':''?>" href="<?=APP_URL?>/search.php">Companies</a><a class="nav-link <?=in_array($currentPage, ['favorites.php', 'compare.php'], true)?'active':''?>" href="<?=APP_URL?>/favorites.php"><span class="nav-star">★</span> Favourites</a><a class="nav-link <?=$currentPage === 'compare.php'?'active':''?>" href="<?=APP_URL?>/compare.php">Compare</a><a class="nav-link <?=$currentPage === 'alerts.php'?'active':''?>" href="<?=APP_URL?>/alerts.php">Alerts<?=$unread?' ('.$unread.')':''?></a><?php if (($user['role'] ?? 'user') === 'admin'):?><a class="nav-link admin-nav <?=in_array($currentPage, ['admin.php', 'evaluation.php'], true)?'active':''?>" href="<?=APP_URL?>/admin.php">Admin</a><?php endif?></span><span class="nav-account"><a class="user-link <?=in_array($currentPage, ['profile.php', 'edit_profile.php', 'change_password.php'], true)?'active':''?>" href="<?=APP_URL?>/profile.php"><span class="avatar"><?=e(strtoupper(mb_substr($user['name'], 0, 1)))?></span><span><?=e($user['name'])?></span></a><a class="nav-link logout-link" href="<?=APP_URL?>/logout.php">Log out</a></span><?php else:?><a class="nav-link <?=$currentPage === 'login.php'?'active':''?>" href="<?=APP_URL?>/login.php">Sign in</a><a class="button small" href="<?=APP_URL?>/register.php">Create account</a><?php endif?></nav></header><?php endif?><?php if ($flash):?><div class="flash <?=e($flash['type'])?>" role="status"><?=e($flash['message'])?></div><?php endif?><main id="main-content">
