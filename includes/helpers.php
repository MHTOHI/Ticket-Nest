<?php
// Small helper functions shared by every page.

/** Escape output for HTML (prevents XSS). */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Neutralizes spreadsheet formula injection (CWE-1236 / CSV Injection).
 * Prepends a single quote if the string begins with =, +, -, @, \t, or \r.
 */
function sanitize_csv_cell($value): string
{
    $str = (string)($value ?? '');
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

/** Get sanitized client IP address. */
function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    return filter_var($ip, FILTER_VALIDATE_IP) ?: '127.0.0.1';
}

/** URL path of the project folder, e.g. "/event-ticketing". */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    if (BASE_URL !== null) {
        return $base = rtrim(BASE_URL, '/');
    }
    $root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $base = ($doc !== '' && stripos($root, $doc) === 0) ? substr($root, strlen($doc)) : '';
    return $base = rtrim($base, '/');
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// ---- Flash messages (shown once on the next page) ----
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ---- CSRF protection for every POST form ----
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid or expired form token. Go back, refresh the page and try again.');
    }
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** Trimmed string from POST. */
function post(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

/** Integer from GET/POST, or 0. */
function int_param(string $key): int
{
    $value = $_GET[$key] ?? $_POST[$key] ?? 0;
    return filter_var($value, FILTER_VALIDATE_INT) !== false ? (int)$value : 0;
}

// ---- Formatting ----
function money($amount): string
{
    return CURRENCY . ' ' . number_format((float)$amount, 2);
}

function fmt_date(?string $dt): string
{
    return $dt ? date('D, j M Y', strtotime($dt)) : '';
}

function fmt_datetime(?string $dt): string
{
    return $dt ? date('j M Y, g:i A', strtotime($dt)) : '';
}

function fmt_time(?string $dt): string
{
    return $dt ? date('g:i A', strtotime($dt)) : '';
}

/** Value for <input type="datetime-local">. */
function dt_local(?string $dt): string
{
    return $dt ? date('Y-m-d\TH:i', strtotime($dt)) : '';
}

/** Random code like "BK-7KQ2M9XA" without look-alike characters (0/O, 1/I). */
function random_code(string $prefix, int $length = 8): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $prefix . $code;
}

function status_label(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}

function status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(status_label($status)) . '</span>';
}

/** Public URL of an event banner, or a high-res curated category fallback image. */
function banner_url(?string $file, ?int $categoryId = null): string
{
    if ($file) {
        if (str_starts_with($file, 'http://') || str_starts_with($file, 'https://')) {
            return $file;
        }
        return url('uploads/' . rawurlencode($file));
    }
    $fallbacks = [
        1 => 'https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=1200&q=80', // Concert
        2 => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1200&q=80', // Conference
        3 => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=1200&q=80', // Workshop
        4 => 'https://images.unsplash.com/photo-1452626038306-9aae5e071dd3?auto=format&fit=crop&w=1200&q=80', // Sports
        5 => 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=1200&q=80', // Festival
    ];
    if ($categoryId && isset($fallbacks[$categoryId])) {
        return $fallbacks[$categoryId];
    }
    return 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=1200&q=80';
}

/**
 * Validate and store an uploaded banner image.
 * Returns the stored file name, null when nothing was uploaded, or throws with a user message.
 */
function save_banner_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The banner upload failed. Please try again.');
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Banner image must be 2 MB or smaller.');
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime])) {
        throw new RuntimeException('Banner must be a JPG, PNG, WEBP or GIF image.');
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }
    $name = 'event_' . bin2hex(random_bytes(8)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('Could not save the banner image.');
    }
    return $name;
}

function delete_banner_file(?string $name): void
{
    if ($name && basename($name) === $name && is_file(UPLOAD_DIR . $name)) {
        unlink(UPLOAD_DIR . $name);
    }
}

/** True when a PDOException is a foreign-key / unique constraint violation. */
function is_constraint_error(PDOException $ex): bool
{
    return $ex->getCode() === '23000';
}

/** Simple pager: returns [page, offset, perPage]. */
function paginate(int $perPage = 10): array
{
    $page = max(1, int_param('page'));
    return [$page, ($page - 1) * $perPage, $perPage];
}

function pager_links(int $page, int $total, int $perPage): string
{
    $pages = (int)ceil($total / $perPage);
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="pager">';
    for ($i = 1; $i <= $pages; $i++) {
        $query = http_build_query(array_merge($_GET, ['page' => $i]));
        $html .= $i === $page
            ? '<span class="current">' . $i . '</span>'
            : '<a href="?' . e($query) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

/** Automatically ensure new tables and indexes exist without requiring manual re-import. */
function ensure_schema_tables(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $done = true;

    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS login_attempts (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              ip_address VARCHAR(45) NOT NULL,
              email VARCHAR(150) NOT NULL,
              attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (id),
              KEY idx_login_attempts_ip_time (ip_address, attempted_at),
              KEY idx_login_attempts_email_time (email, attempted_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS password_resets (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              email VARCHAR(150) NOT NULL,
              token_hash CHAR(64) NOT NULL,
              expires_at DATETIME NOT NULL,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (id),
              KEY idx_pwd_resets_email (email),
              KEY idx_pwd_resets_token (token_hash)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS coupons (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              code VARCHAR(30) NOT NULL,
              discount_type ENUM('percent', 'fixed') NOT NULL DEFAULT 'fixed',
              discount_value DECIMAL(10,2) NOT NULL,
              min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
              max_uses INT UNSIGNED NOT NULL DEFAULT 100,
              times_used INT UNSIGNED NOT NULL DEFAULT 0,
              expires_at DATETIME NULL,
              status ENUM('active', 'disabled') NOT NULL DEFAULT 'active',
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (id),
              UNIQUE KEY uq_coupons_code (code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Safely check and add scanner role, coupon_id, discount_amount if missing
        $cols = $pdo->query("SHOW COLUMNS FROM registrations LIKE 'discount_amount'")->fetch();
        if (!$cols) {
            $pdo->exec("ALTER TABLE registrations ADD COLUMN discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER unit_price");
            $pdo->exec("ALTER TABLE registrations ADD COLUMN coupon_id INT UNSIGNED NULL AFTER total_amount");
        }

        // Refund tracking for the cancellation policy (full / half / no refund)
        $cols = $pdo->query("SHOW COLUMNS FROM payments LIKE 'refund_amount'")->fetch();
        if (!$cols) {
            $pdo->exec("ALTER TABLE payments MODIFY status ENUM('success','failed','refunded','partially_refunded') NOT NULL");
            $pdo->exec("ALTER TABLE payments ADD COLUMN refund_percent TINYINT UNSIGNED NULL AFTER refund_ref");
            $pdo->exec("ALTER TABLE payments ADD COLUMN refund_amount DECIMAL(10,2) NULL AFTER refund_percent");
            $pdo->exec("UPDATE payments SET refund_percent = 100, refund_amount = amount WHERE status = 'refunded'");
        }
    } catch (Throwable $e) {
        // Suppress silently if privileges prevent DDL in locked environments
    }
}
