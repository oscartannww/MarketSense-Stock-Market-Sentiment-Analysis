<?php
require __DIR__.'/includes/functions.php';
$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$valid = preg_match('/^[a-f0-9]{64}$/', $token) === 1;
$error = '';
$success = false;
$row = null;
if ($valid) {
    $s = db()->prepare('SELECT reset_id,user_id FROM password_reset_tokens WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW()');
    $s->execute([hash('sha256', $token)]);
    $row = $s->fetch();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!$row)$error = 'This reset link is invalid or has expired.';
    elseif (strlen($password)<8)$error = 'Password must contain at least 8 characters.';
    elseif ($password !== $confirm)$error = 'The passwords do not match.';
    else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
            $pdo->prepare('UPDATE password_reset_tokens SET used_at=NOW() WHERE reset_id=?')->execute([$row['reset_id']]);
            $pdo->commit();
            $success = true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = 'The password could not be updated. Please try again.';
        }
    }
}
$pageTitle = 'Reset password';
require __DIR__.'/includes/header.php';?>
<section class="auth"><div class="panel reset-panel"><?php if ($success):?><span class="reset-status">✓</span><span class="eyebrow">PASSWORD UPDATED</span><h1>Password reset complete</h1><p class="muted">You can now sign in using your new password.</p><a class="button reset-back" href="login.php">Continue to sign in →</a><?php elseif (!$row):?><span class="eyebrow">LINK UNAVAILABLE</span><h1>Reset link expired</h1><p class="inline-error">This password-reset link is invalid, expired or has already been used.</p><a class="button reset-back" href="forgot_password.php">Request another link</a><?php else:?><span class="eyebrow">CREATE NEW PASSWORD</span><h1>Reset your password</h1><?php if ($error):?><div class="inline-error"><?=e($error)?></div><?php endif?><form method="post" class="form"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="token" value="<?=e($token)?>"><label>New password<input name="password" type="password" minlength="8" autocomplete="new-password" required><small>Use at least 8 characters.</small></label><label>Confirm new password<input name="confirm_password" type="password" minlength="8" autocomplete="new-password" required></label><button class="button">Update password</button></form><?php endif?></div></section><?php require __DIR__.'/includes/footer.php';?>

