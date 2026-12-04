<?php
// Loaded at the top of every page: config, security headers, session, database, helpers, mailer.

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/booking.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/sqlite_init.php';

// ---- Debug Mode & Error Reporting Controls ----
if (!defined('APP_DEBUG') || !APP_DEBUG) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(0);
} else {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED);
}
ini_set('log_errors', '1');
$logDir = defined('LOG_DIR') ? LOG_DIR : (__DIR__ . '/../logs');
if (!is_dir($logDir)) {
    @mkdir($logDir, 0750, true);
}
ini_set('error_log', $logDir . '/error.log');

// ---- CORS Policy Handler ----
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && defined('CORS_ALLOWED_ORIGINS') && CORS_ALLOWED_ORIGINS !== '') {
    $allowedCors = array_filter(array_map('trim', explode(',', CORS_ALLOWED_ORIGINS)));
    if (in_array($origin, $allowedCors, true)) {
        header("Access-Control-Allow-Origin: $origin");
        header("Access-Control-Allow-Credentials: true");
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token");
        header("Access-Control-Max-Age: 86400");
    }
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ---- HTTP Security Headers ----
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
    header('X-XSS-Protection: 1; mode=block');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');
    if ((defined('SESSION_SECURE_COOKIE') && SESSION_SECURE_COOKIE) || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://unpkg.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: https:; frame-ancestors 'self';");
}

// ---- Session (secure cookie flags) ----
if (session_status() !== PHP_SESSION_ACTIVE) {
    if (defined('IS_VERCEL_RUNTIME') && IS_VERCEL_RUNTIME && is_dir('/tmp') && is_writable('/tmp')) {
        $sessionDir = '/tmp/ticketnest_sessions';
        if (!is_dir($sessionDir)) {
            @mkdir($sessionDir, 0700, true);
        }
        if (is_dir($sessionDir) && is_writable($sessionDir)) {
            session_save_path($sessionDir);
        }
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $isSecure = (defined('SESSION_SECURE_COOKIE') && SESSION_SECURE_COOKIE) || $isHttps;
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $isSecure,
    ]);
    session_name('TICKETNEST');
    session_start();
}

// ---- Database Connection (Supports MySQL and automatic SQLite fallback) ----
$driver = defined('DB_DRIVER') ? DB_DRIVER : 'auto';
$pdo = null;

$hasMysqlEnv = env('DB_HOST') !== null || env('DATABASE_URL') !== null;
$tryMysql = ($driver === 'mysql') || ($driver === 'auto' && (!(defined('IS_VERCEL_RUNTIME') && IS_VERCEL_RUNTIME) || $hasMysqlEnv));

if ($tryMysql) {
    try {
        if (extension_loaded('pdo_mysql')) {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME),
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_TIMEOUT            => 1, // Quick check
                ]
            );
            $pdo->exec("SET time_zone = '" . date('P') . "'");
            if (!defined('ACTIVE_DB_DRIVER')) define('ACTIVE_DB_DRIVER', 'mysql');
        }
    } catch (PDOException $ex) {
        if ($driver === 'mysql') {
            error_log('MySQL connection failed: ' . $ex->getMessage());
            http_response_code(500);
            exit('<!DOCTYPE html><html><head><title>Database Connection Error</title></head><body><h1>MySQL Connection Failed</h1><p>' . e($ex->getMessage()) . '</p></body></html>');
        }
    }
}

// Seamless SQLite fallback if MySQL is not available or driver is sqlite
if (!$pdo) {
    try {
        $sqliteDir = dirname(DB_SQLITE_PATH);
        if (!is_dir($sqliteDir)) {
            @mkdir($sqliteDir, 0775, true);
        }
        $bundledSqlite = __DIR__ . '/../data/ticketnest.sqlite';
        if (defined('IS_VERCEL_RUNTIME') && IS_VERCEL_RUNTIME && !file_exists(DB_SQLITE_PATH) && is_file($bundledSqlite)) {
            @copy($bundledSqlite, DB_SQLITE_PATH);
        }
        $pdo = new PDO('sqlite:' . DB_SQLITE_PATH, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        if (method_exists($pdo, 'sqliteCreateFunction')) {
            @$pdo->sqliteCreateFunction('NOW', fn() => date('Y-m-d H:i:s'));
        }
        if (!defined('ACTIVE_DB_DRIVER')) define('ACTIVE_DB_DRIVER', 'sqlite');
        init_sqlite_database($pdo);
    } catch (PDOException $ex) {
        error_log('Database connection error: ' . $ex->getMessage());
        http_response_code(500);
        exit('<!DOCTYPE html><html><head><title>Database Connection Error</title></head><body><h1>Database Error</h1><p>Could not initialize local database.</p></body></html>');
    }
}

// Ensure required tables & columns exist if running on MySQL
if (defined('ACTIVE_DB_DRIVER') && ACTIVE_DB_DRIVER === 'mysql') {
    ensure_schema_tables($pdo);
}

// Release seat holds whose 30-minute payment window has passed, so the seats
// are open for booking again on the very next page load (one indexed query).
// bin/expire_holds.php does the same job from cron when nobody is browsing.
release_expired_holds($pdo);
