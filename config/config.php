<?php
// ---------------------------------------------------------------
// TicketNest configuration
// Reads from .env if present, otherwise uses default configuration.
// ---------------------------------------------------------------

// Simple environment file loader (no external dependencies needed)
(function () {
    $envPath = __DIR__ . '/../.env';
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (str_contains($line, '=')) {
            [$key, $val] = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            // Strip surrounding quotes
            if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
                $val = substr($val, 1, -1);
            }
            if (!array_key_exists($key, $_SERVER) && !array_key_exists($key, $_ENV)) {
                putenv("{$key}={$val}");
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
    }
})();

function env(string $key, $default = null)
{
    $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($val === false || $val === null || $val === '') {
        return $default;
    }
    return match (strtolower($val)) {
        'true' => true,
        'false' => false,
        'null' => null,
        default => $val,
    };
}

define('APP_ENV', env('APP_ENV', 'production'));
define('APP_DEBUG', (bool)env('APP_DEBUG', false));
define('APP_KEY', env('APP_KEY', 'base64:7f92b7c62d04a6e8b4e72351c89f1a23847e192c730fa1e5d8b746c92e104a3f'));
define('CORS_ALLOWED_ORIGINS', (string)env('CORS_ALLOWED_ORIGINS', ''));
define('SESSION_SECURE_COOKIE', (bool)env('SESSION_SECURE_COOKIE', false));
define('APP_NAME', env('APP_NAME', 'TicketNest'));
define('CURRENCY', env('CURRENCY', 'BDT'));

$isVercelRuntime = isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL') !== false || !is_writable(__DIR__ . '/../data');
define('IS_VERCEL_RUNTIME', $isVercelRuntime);

// Parse optional DATABASE_URL (e.g. mysql://user:pass@host:3306/dbname)
$dbUrl = env('DATABASE_URL', null);
$dbUrlParts = is_string($dbUrl) ? (parse_url($dbUrl) ?: []) : [];

define('DB_DRIVER', env('DB_DRIVER', 'auto')); // 'auto', 'mysql', or 'sqlite'
define('DB_SQLITE_PATH', env('DB_SQLITE_PATH', $isVercelRuntime ? '/tmp/ticketnest.sqlite' : (__DIR__ . '/../data/ticketnest.sqlite')));

define('DB_HOST', env('DB_HOST', $dbUrlParts['host'] ?? '127.0.0.1'));
define('DB_PORT', (int)env('DB_PORT', $dbUrlParts['port'] ?? 3306));
define('DB_NAME', env('DB_NAME', isset($dbUrlParts['path']) ? ltrim($dbUrlParts['path'], '/') : 'ticketnest'));
define('DB_USER', env('DB_USER', isset($dbUrlParts['user']) ? urldecode($dbUrlParts['user']) : 'root'));
define('DB_PASS', env('DB_PASS', isset($dbUrlParts['pass']) ? urldecode($dbUrlParts['pass']) : ''));

// URL path of the project folder, e.g. '/event-ticketing'.
// Leave null to detect it automatically.
define('BASE_URL', env('BASE_URL', null));

// Minutes a booking holds seats while the user completes payment.
// If the booking is not paid within this window it expires and the seats are released.
define('HOLD_MINUTES', (int)env('HOLD_MINUTES', 30));

// Cancellation refund policy (hours before the event starts):
//   cancelled REFUND_FULL_HOURS or more before the start  -> 100% refund
//   between REFUND_HALF_HOURS and REFUND_FULL_HOURS       -> REFUND_HALF_PERCENT refund
//   less than REFUND_HALF_HOURS before the start          -> no refund
define('REFUND_FULL_HOURS', 36);
define('REFUND_HALF_HOURS', 24);
define('REFUND_HALF_PERCENT', 50);

// Banner uploads & log directory (use /tmp on read-only Vercel filesystem)
define('UPLOAD_DIR', $isVercelRuntime ? '/tmp/ticketnest_uploads/' : (__DIR__ . '/../uploads/'));
define('LOG_DIR', $isVercelRuntime ? '/tmp/ticketnest_logs' : (__DIR__ . '/../logs'));
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);

// Mail Configuration
define('MAIL_DRIVER', env('MAIL_DRIVER', 'log'));
define('MAIL_FROM_ADDRESS', env('MAIL_FROM_ADDRESS', 'no-reply@ticketnest.test'));
define('MAIL_FROM_NAME', env('MAIL_FROM_NAME', APP_NAME));

date_default_timezone_set('Asia/Dhaka');
