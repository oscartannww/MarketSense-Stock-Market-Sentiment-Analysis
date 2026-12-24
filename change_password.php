<?php
declare(strict_types = 1);
require __DIR__.'/includes/auth.php';
$s = db()->prepare('SELECT user_id,password_hash FROM users WHERE user_id=?');
$s->execute([$_SESSION['user_id']]);
$account = $s->fetch();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!password_verify($current, $account['password_hash']))$errors[] = 'Current password is incorrect.';
    if (strlen($new)<8)$errors[] = 'New password must contain at least 8 characters.';
    if ($new !== $confirm)$errors[] = 'New password and confirmation do not match.';
    if ($new !== '' && password_verify($new, $account['password_hash']))$errors[] = 'Choose a password different from your current password.';
    if (!$errors) {
        $u = db()->prepare('UPDATE users SET password_hash=? WHERE user_id=?');
        $u->execute([password_hash($new, PASSWORD_DEFAULT), $account['user_id']]);
        session_regenerate_id(true);
        flash('success', 'Your password was changed successfully.');
        redirect('profile.php');
    }
}
$pageTitle = 'Change password';
require __DIR__.'/includes/header.php';?>
<section class="form-page"><a class="back" href="profile.php">← Back to profile</a><form method="post" class="panel form settings-card"><div class="settings-card-head"><span class="settings-icon">⌾</span><div><span class="eyebrow">PASSWORD & SECURITY</span><h1>Change your password</h1><p>Use at least eight characters and avoid passwords used elsewhere.</p></div></div><?php foreach ($errors as $error):?><div class="inline-error" role="alert"><?=e($error)?></div><?php endforeach?><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Current password<input name="current_password" type="password" required autocomplete="current-password"></label><label>New password<input name="new_password" type="password" required minlength="8" autocomplete="new-password"></label><label>Confirm new password<input name="confirm_password" type="password" required minlength="8" autocomplete="new-password"></label><div class="split-actions"><a class="button ghost" href="profile.php">Cancel</a><button class="button" type="submit">Change password</button></div></form></section><?php require __DIR__.'/includes/footer.php';?>

