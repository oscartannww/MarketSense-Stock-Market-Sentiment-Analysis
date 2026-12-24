<?php
require __DIR__.'/includes/functions.php';
if (current_user()) redirect('search.php');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (mb_strlen($name)<2) $errors[] = 'Enter a name of at least 2 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($password)<8) $errors[] = 'Password must contain at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'The passwords do not match.';
    if (!$errors) {
        try {
            $s = db()->prepare('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)');
            $s->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)db()->lastInsertId();
            redirect('search.php');
        } catch (PDOException $e) {
            $errors[] = $e->getCode() === '23000'?'That email is already registered.':'Registration failed. Please try again.';
        }
    }
}
$pageTitle = 'Create account';
require __DIR__.'/includes/header.php'; ?>
<section class="auth auth-switch-page"><form method="post" class="panel form auth-switch-card"><nav class="auth-tabs" aria-label="Account access"><a href="login.php">Sign in</a><a class="active" href="register.php">Create account</a></nav><div class="auth-card-intro"><span class="eyebrow">JOIN MARKETSENSE</span><h1>Create account</h1><p>Build your personal US market research workspace.</p></div><?php foreach ($errors as $x):?><div class="inline-error"><?=e($x)?></div><?php endforeach?><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Full name<input name="name" autocomplete="name" placeholder="Your full name" required maxlength="100" value="<?=e($_POST['name'] ?? '')?>"></label><label>Email address<input name="email" type="email" autocomplete="email" placeholder="you@example.com" required value="<?=e($_POST['email'] ?? '')?>"></label><label>Password<input name="password" type="password" autocomplete="new-password" placeholder="At least 8 characters" required minlength="8"></label><label>Confirm password<input name="confirm_password" type="password" autocomplete="new-password" placeholder="Enter the password again" required minlength="8"></label><button class="button auth-submit" type="submit">Create account</button><p class="auth-switch-hint">Already registered? <a href="login.php">Sign in</a></p></form></section><?php require __DIR__.'/includes/footer.php';?>
