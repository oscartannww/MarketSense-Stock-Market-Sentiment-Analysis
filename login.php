<?php
require __DIR__.'/includes/functions.php';
if (current_user())redirect('index.php');
$error = '';
$attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'locked_until' => 0];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $now = time();
    if (($attempts['locked_until'] ?? 0)>$now) {
        $error = 'Too many unsuccessful attempts. Try again in '.(($attempts['locked_until']-$now)).' seconds.';
    } else {
        $s = db()->prepare('SELECT user_id,password_hash FROM users WHERE email=?');
        $s->execute([strtolower(trim($_POST['email'] ?? ''))]);
        $row = $s->fetch();
        if ($row && password_verify($_POST['password'] ?? '', $row['password_hash'])) {
            unset($_SESSION['login_attempts']);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$row['user_id'];
            redirect('index.php');
        }
        $attempts['count'] = (int)($attempts['count'] ?? 0)+1;
        if ($attempts['count'] >= 5) {
            $attempts = ['count' => 0, 'locked_until' => $now+60];
            $error = 'Too many unsuccessful attempts. Sign in is temporarily locked for 60 seconds.';
        } else {
            $error = 'Email or password is incorrect. '.(5-$attempts['count']).' attempt(s) remaining.';
        }
        $_SESSION['login_attempts'] = $attempts;
    }
}
$pageTitle = 'Sign in';
require __DIR__.'/includes/header.php';?>
<section class="auth auth-switch-page"><form method="post" class="panel form auth-switch-card"><nav class="auth-tabs" aria-label="Account access"><a class="active" href="login.php">Sign in</a><a href="register.php">Create account</a></nav><div class="auth-card-intro"><span class="eyebrow">WELCOME BACK</span><h1>Sign in</h1><p>Continue exploring US market news sentiment.</p></div><?php if ($error):?><div class="inline-error"><?=e($error)?></div><?php endif?><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Email address<input name="email" type="email" autocomplete="email" placeholder="you@example.com" required autofocus></label><label>Password<input name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required></label><div class="forgot-link-row"><a href="forgot_password.php">Forgot password?</a></div><button class="button auth-submit">Sign in</button><p class="auth-switch-hint">New to MarketSense? <a href="register.php">Create an account</a></p></form></section><?php require __DIR__.'/includes/footer.php';?>
