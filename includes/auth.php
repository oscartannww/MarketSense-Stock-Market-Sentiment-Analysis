<?php
require_once __DIR__ . '/functions.php';
if (empty($_SESSION['user_id'])) {
    flash('error', 'Please sign in to continue.');
    redirect('login.php');
}

