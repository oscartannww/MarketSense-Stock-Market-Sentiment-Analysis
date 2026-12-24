<?php
declare(strict_types = 1);
define('APP_NAME', 'MarketSense');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost/stock_market_sentiment');
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'stock_market_sentiment');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('NEWS_API_KEY', getenv('NEWS_API_KEY') ?: '');
define('NEWS_API_URL', 'https://newsapi.org/v2/everything');
define('DEMO_MODE', filter_var(getenv('DEMO_MODE') ?: 'true', FILTER_VALIDATE_BOOLEAN));
define('PYTHON_BIN', getenv('PYTHON_BIN') ?: __DIR__ . '/../finbert/python_runner.sh');
define('FINBERT_SCRIPT', __DIR__ . '/../finbert/sentiment_service.py');
define('FINBERT_TIMEOUT', 90);
if (session_status() !== PHP_SESSION_ACTIVE) {
    $sessionLifetime = 900;
    // Fifteen minutes of inactivity.
    ini_set('session.gc_maxlifetime', (string)$sessionLifetime);
    session_set_cookie_params(['lifetime' => $sessionLifetime, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
    $now = time();
    if (!empty($_SESSION['user_id'])) {
        if (!empty($_SESSION['last_activity']) && $now - (int)$_SESSION['last_activity'] > $sessionLifetime) {
            unset($_SESSION['user_id'], $_SESSION['last_activity']);
            $_SESSION['flash'] = ['type' => 'info', 'message' => 'Your session expired after 15 minutes of inactivity. Please sign in again.'];
            session_regenerate_id(true);
        } else {
            $_SESSION['last_activity'] = $now;
            setcookie(session_name(), session_id(), ['expires' => $now+$sessionLifetime, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
        }
    }
}
