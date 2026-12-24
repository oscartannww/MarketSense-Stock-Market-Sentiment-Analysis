<?php
declare(strict_types = 1);
session_save_path(sys_get_temp_dir());
require __DIR__ . '/../includes/functions.php';
$failures = [];
function check(bool $ok, string $name):void {
global $failures; echo ($ok?'PASS':'FAIL')." $name\n"; if (!$ok)$failures[] = $name; }
check(clean_news_text('<b>Profit</b>', "  rises\n strongly ") === 'Profit. rises strongly', 'conservative news preprocessing');
check(strlen(csrf_token()) === 64, 'CSRF token generation');
check(password_verify('Capstone123!', password_hash('Capstone123!', PASSWORD_DEFAULT)), 'password hashing');
try {
    $count = db()->query('SELECT COUNT(*) FROM companies')->fetchColumn();
    check($count !== false, 'database connection and dynamic company storage');
} catch (Throwable $e) {
    check(false, 'database connection: '.$e->getMessage());
}
exit($failures?1:0);
