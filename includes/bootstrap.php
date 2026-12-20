<?php
// includes/bootstrap.php
// Every page and action starts with this file. It loads the config, starts the
// session, connects to the database once and loads the shared helper functions.

// 1. Load the local config (each developer makes their own config/local.php)
// HERTECH_CONFIG (set on the server, never by a visitor) lets the tests use their own file
$config_file = getenv('HERTECH_CONFIG') ?: __DIR__ . '/../config/local.php';
if (!is_file($config_file)) {
    http_response_code(500);
    exit('Setup needed: copy config/local.example.php to config/local.php and fill in your values.');
}
$config = require $config_file;

$required_keys = ['db_host', 'db_port', 'db_name', 'db_user', 'db_password', 'base_url', 'upload_dir', 'app_env'];
foreach ($required_keys as $key) {
    if (!is_array($config) || !array_key_exists($key, $config)) {
        http_response_code(500);
        exit('Setup needed: config/local.php is missing the setting "' . $key . '".');
    }
}

// 2. Constants used everywhere
define('BASE_URL', rtrim((string) $config['base_url'], '/'));
define('UPLOAD_DIR', (string) $config['upload_dir']);
define('APP_ENV', $config['app_env'] === 'production' ? 'production' : 'local');

// 3. Errors: show them while developing, hide them (but log them) when deployed
error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'local' ? '1' : '0');
ini_set('log_errors', '1');

// 4. Time zone (Accra is the same as UTC)
date_default_timezone_set('Africa/Accra');

// 5. Safe cookie-only sessions
$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $is_https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_name('hertech_session');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// 6. One shared database connection
try {
    $pdo = new PDO(
        'mysql:host=' . $config['db_host'] . ';port=' . (int) $config['db_port'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4',
        $config['db_user'],
        $config['db_password'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    $pdo->exec("SET time_zone = '+00:00'");
} catch (PDOException $error) {
    error_log('HerTech Bridge database connection failed: ' . $error->getMessage());
    http_response_code(500);
    exit('The site cannot reach its database right now. Please try again later.');
}

// The config array is not needed any more, so we do not keep the password around
unset($config, $required_keys, $key, $config_file);

// 7. Shared helpers first, then each module's own include file (if it exists yet)
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/identity.php';
require_once __DIR__ . '/ui.php';
foreach (['community.php', 'opportunities.php', 'impact.php'] as $module_file) {
    if (is_file(__DIR__ . '/' . $module_file)) {
        require_once __DIR__ . '/' . $module_file;
    }
}
unset($module_file);

// 8. If something unexpected breaks, log it and show a safe page (no SQL, no passwords)
set_exception_handler(function (Throwable $error) {
    error_log('HerTech Bridge error: ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Something went wrong</title></head><body>';
    echo '<h1>Something went wrong</h1><p>Sorry, we could not finish that. Please go back and try again.</p>';
    if (APP_ENV === 'local') {
        echo '<pre>' . htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    echo '</body></html>';
});
