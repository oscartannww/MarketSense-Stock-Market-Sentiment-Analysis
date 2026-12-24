<?php
require __DIR__.'/includes/auth.php';
$account = current_user();
$userId = (int)$_SESSION['user_id'];
$s = db()->prepare('SELECT c.* FROM user_favorite_companies f JOIN companies c ON c.company_id=f.company_id WHERE f.user_id=? ORDER BY f.created_at DESC LIMIT 6');
$s->execute([$userId]);
$favorites = $s->fetchAll();
$s = db()->prepare('SELECT COUNT(*) FROM user_favorite_companies WHERE user_id=?');
$s->execute([$userId]);
$favoriteCount = (int)$s->fetchColumn();
$s = db()->prepare('SELECT COUNT(*) FROM alert_preferences WHERE user_id=? AND (negative_news=1 OR positive_news=1 OR keyword IS NOT NULL)');
$s->execute([$userId]);
$alertCount = (int)$s->fetchColumn();
$s = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
$s->execute([$userId]);
$unreadCount = (int)$s->fetchColumn();
$pageTitle = 'Your profile';
require __DIR__.'/includes/header.php';?>
<section class="page-head profile-head"><div><span class="eyebrow">YOUR ACCOUNT</span><h1>Profile</h1><p>Review your account, saved companies and monitoring activity.</p></div><div class="profile-summary"><span class="profile-avatar"><?=e(strtoupper(mb_substr($account['name'], 0, 1)))?></span><div><b><?=e($account['name'])?></b><small>Member since <?=date('j M Y', strtotime($account['created_at']))?></small></div></div></section><section class="profile-stats"><article class="panel"><span>Favourite companies</span><strong><?=$favoriteCount?></strong></article><article class="panel"><span>Active alert preferences</span><strong><?=$alertCount?></strong></article><article class="panel"><span>Unread notifications</span><strong><?=$unreadCount?></strong></article></section><section class="profile-overview panel"><div class="profile-row"><span>Name</span><b><?=e($account['name'])?></b></div><div class="profile-row"><span>Email address</span><b><?=e($account['email'])?></b></div><div class="profile-row"><span>Account status</span><b class="account-active"><i></i> Active</b></div><div class="profile-row"><span>Session security</span><b>Automatic logout after 15 minutes of inactivity</b></div></section><section class="profile-actions"><a class="panel profile-action" href="edit_profile.php"><span class="settings-icon">✎</span><div><h2>Edit personal details</h2><p>Update your name or login email address.</p></div><b>Continue →</b></a><a class="panel profile-action" href="change_password.php"><span class="settings-icon">⌾</span><div><h2>Change password</h2><p>Update your password and secure your account.</p></div><b>Continue →</b></a><a class="panel profile-action" href="alerts.php"><span class="settings-icon">◉</span><div><h2>Alert activity</h2><p>Review your preferences and notifications.</p></div><b>Continue →</b></a><a class="panel profile-action" href="favorites.php"><span class="settings-icon">★</span><div><h2>Saved companies</h2><p>Search, sort and manage your favourites.</p></div><b>Continue →</b></a></section><section class="profile-favorites"><div class="section-title"><div><span class="eyebrow">SAVED COMPANIES</span><h2>Your favourites</h2></div><a href="favorites.php">View all →</a></div><?php if ($favorites):?><div class="favorite-chips"><?php foreach ($favorites as $c):?><a href="dashboard.php?company_id=<?=$c['company_id']?>"><span><?=e($c['ticker_symbol'])?></span><b><?=e($c['company_name'])?></b><i>→</i></a><?php endforeach?></div><?php else:?><div class="empty compact"><p>You have not saved a favourite company yet.</p><a class="button small" href="search.php">Browse companies</a></div><?php endif?></section><?php require __DIR__.'/includes/footer.php';?>
