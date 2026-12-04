<?php
// CLI Worker: Run every minute via Cron / Windows Task Scheduler
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("This script can only be executed via the CLI.\n");
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/booking.php';

try {
    if (DB_DRIVER !== 'sqlite' && extension_loaded('pdo_mysql')) {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME),
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    } else {
        $pdo = new PDO('sqlite:' . DB_SQLITE_PATH, null, null,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    }

    // Unpaid bookings older than HOLD_MINUTES (30) expire and their seats are released.
    $count = release_expired_holds($pdo);
    echo "[" . date('Y-m-d H:i:s') . "] {$count} unpaid booking(s) expired; seats released.\n";
} catch (Exception $e) {
    fwrite(STDERR, "[" . date('Y-m-d H:i:s') . "] Error releasing holds: " . $e->getMessage() . "\n");
    exit(1);
}
