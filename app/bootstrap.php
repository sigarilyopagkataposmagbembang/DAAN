<?php

declare(strict_types=1);

use Dotenv\Dotenv;

define('DAAN_ROOT', dirname(__DIR__));

$autoloadPath = DAAN_ROOT . '/vendor/autoload.php';
if (is_file($autoloadPath)) {
    require_once $autoloadPath;
}

if (class_exists(Dotenv::class)) {
    Dotenv::createImmutable(DAAN_ROOT)->safeLoad();
}

require_once DAAN_ROOT . '/app/config/database.php';
require_once DAAN_ROOT . '/app/helpers/security.php';
require_once DAAN_ROOT . '/app/helpers/csrf.php';
require_once DAAN_ROOT . '/app/helpers/flash.php';

$appConfig = require DAAN_ROOT . '/app/config/app.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', (string) $appConfig['session_lifetime']);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $now = time();
    $lastActivity = (int) ($_SESSION['last_activity'] ?? $now);
    $sessionStarted = (int) ($_SESSION['session_started'] ?? $now);
    if (($now - $lastActivity) > $appConfig['session_lifetime'] || ($now - $sessionStarted) > 43200) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = $now;
    $_SESSION['session_started'] ??= $now;
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
