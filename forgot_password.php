<?php
require __DIR__.'/includes/functions.php';
$submitted = false;
$demoLink = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $submitted = true;
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $s = db()->prepare('SELECT user_id,name,email FROM users WHERE email=?');
        $s->execute([$email]);
        if ($account = $s->fetch()) {
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            db()->prepare('DELETE FROM password_reset_tokens WHERE user_id=? OR expires_at<NOW()')->execute([$account['user_id']]);
            db()->prepare('INSERT INTO password_reset_tokens(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE))')->execute([$account['user_id'], $hash]);
            $link = APP_URL.'/reset_password.php?token='.urlencode($token);
            if (DEMO_MODE)$demoLink = $link;
            else @mail($account['email'], 'MarketSense password reset', "Hello {$account['name']},\n\nReset your MarketSense password within 30 minutes:\n$link\n\nIf you did not request this, ignore this email.", 'Content-Type: text/plain; charset=UTF-8');
        }
    }
}
$pageTitle = 'Forgot password';
require __DIR__.'/includes/header.php';?>
<section class="auth"><div class="panel reset-panel"><?php if ($submitted):?><span class="reset-status">✓</span><span class="eyebrow">REQUEST RECEIVED</span><h1>Check your reset instructions</h1><p class="muted">If an account matches that email, a reset link has been prepared. The link expires after 30 minutes.</p><?php if ($demoLink):?><div class="demo-reset"><b>Local demo reset link</b><p>XAMPP email delivery is not configured. Use this link to continue:</p><a class="button" href="<?=e($demoLink)?>">Reset my password →</a></div><?php endif?><a class="button ghost reset-back" href="login.php">Back to sign in</a><?php else:?><span class="eyebrow">ACCOUNT RECOVERY</span><h1>Forgot your password?</h1><p class="muted">Enter the email address used for your MarketSense account.</p><form method="post" class="form"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Email address<input name="email" type="email" autocomplete="email" required autofocus></label><button class="button">Send reset link</button></form><a class="back reset-back" href="login.php">← Back to sign in</a><?php endif?></div></section><?php require __DIR__.'/includes/footer.php';?>

