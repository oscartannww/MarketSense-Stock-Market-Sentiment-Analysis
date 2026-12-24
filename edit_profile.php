<?php
declare(strict_types = 1);
require __DIR__.'/includes/auth.php';
$s = db()->prepare('SELECT user_id,name,email,password_hash,created_at FROM users WHERE user_id=?');
$s->execute([$_SESSION['user_id']]);
$account = $s->fetch();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $current = $_POST['current_password'] ?? '';
    if (mb_strlen($name)<2 || mb_strlen($name)>100)$errors[] = 'Name must contain between 2 and 100 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email)>190)$errors[] = 'Enter a valid email address.';
    if (!password_verify($current, $account['password_hash']))$errors[] = 'Current password is incorrect.';
    if (!$errors) {
        try {
            $u = db()->prepare('UPDATE users SET name=?,email=? WHERE user_id=?');
            $u->execute([$name, $email, $account['user_id']]);
            flash('success', 'Your personal details were updated.');
            redirect('profile.php');
        } catch (PDOException $e) {
            $errors[] = $e->getCode() === '23000'?'That email address is already used by another account.':'Your details could not be updated.';
        }
    }
}
$pageTitle = 'Edit personal details';
require __DIR__.'/includes/header.php';?>
<section class="form-page"><a class="back" href="profile.php">← Back to profile</a><form method="post" class="panel form settings-card"><div class="settings-card-head"><span class="settings-icon">✎</span><div><span class="eyebrow">PERSONAL DETAILS</span><h1>Edit your profile</h1><p>Change the information shown on your MarketSense account.</p></div></div><?php foreach ($errors as $error):?><div class="inline-error" role="alert"><?=e($error)?></div><?php endforeach?><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Full name<input name="name" required maxlength="100" autocomplete="name" value="<?=e($_POST['name'] ?? $account['name'])?>"></label><label>Email address<input name="email" type="email" required maxlength="190" autocomplete="email" value="<?=e($_POST['email'] ?? $account['email'])?>"><small>This email is used when signing in.</small></label><label>Current password<input name="current_password" type="password" required autocomplete="current-password"><small>Required to confirm that this is your account.</small></label><div class="split-actions"><a class="button ghost" href="profile.php">Cancel</a><button class="button" type="submit">Save changes</button></div></form></section><?php require __DIR__.'/includes/footer.php';?>

