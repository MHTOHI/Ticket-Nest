<?php
// Login state, role checks, rate limiting and password rules.

/** The logged-in user (fresh from the database), or null. */
function current_user(): ?array
{
    global $pdo;
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['user_id'])) {
        $stmt = $pdo->prepare('SELECT id, name, email, phone, role, created_at FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        if (!$user) {
            unset($_SESSION['user_id']); // account was deleted
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function is_scanner(): bool
{
    return in_array(current_user()['role'] ?? '', ['admin', 'scanner'], true);
}

function login_user(array $user): void
{
    session_regenerate_id(true); // prevent session fixation
    $_SESSION['user_id'] = (int)$user['id'];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Please log in to continue.');
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('403 - Admins only.');
    }
    return $user;
}

/** Gate staff or admins allowed (e.g. check-in scanner). */
function require_staff(): array
{
    $user = require_login();
    if (!in_array($user['role'], ['admin', 'scanner'], true)) {
        http_response_code(403);
        exit('403 - Gate staff and Admins only.');
    }
    return $user;
}

/** Normal users only (admins and scanners manage events, they do not book them). */
function require_user(): array
{
    $user = require_login();
    if ($user['role'] !== 'user') {
        flash('info', 'Staff accounts manage events. Use a customer account to book tickets.');
        redirect($user['role'] === 'scanner' ? 'admin/checkin.php' : 'admin/index.php');
    }
    return $user;
}

/** Password rule shared by registration, profile, reset and admin forms. */
function password_problem(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if (strlen($password) > 72) {
        return 'Password must be 72 characters or fewer.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}

// ---- Persistent & Sliding-Window Rate Limiting ----

/**
 * Universal Sliding-Window Rate Limiter.
 * Tracks sensitive actions per IP or custom identifier.
 * Sets HTTP 429 and Retry-After header on threshold breach.
 */
function check_rate_limit(string $action, int $maxAttempts = 30, int $windowSeconds = 60, ?string $identifier = null): bool
{
    $identifier = $identifier ?? client_ip();
    $bucketKey = 'rl_' . md5($action . '_' . $identifier);
    $now = time();

    if (!isset($_SESSION[$bucketKey]) || !is_array($_SESSION[$bucketKey])) {
        $_SESSION[$bucketKey] = [];
    }

    // Retain only requests within the sliding window
    $_SESSION[$bucketKey] = array_filter(
        $_SESSION[$bucketKey],
        fn($timestamp) => ($now - $timestamp) < $windowSeconds
    );

    if (count($_SESSION[$bucketKey]) >= $maxAttempts) {
        $oldest = reset($_SESSION[$bucketKey]);
        $retryAfter = max(1, $windowSeconds - ($now - $oldest));
        if (!headers_sent()) {
            header('Retry-After: ' . $retryAfter);
            http_response_code(429);
        }
        return false;
    }

    $_SESSION[$bucketKey][] = $now;
    return true;
}

/**
 * Persistent Database Rate Limiter for Login/Auth (MySQL & SQLite compatible).
 * Locks out IPs/emails after 5 failures in 15 minutes.
 */
function is_login_rate_limited(PDO $pdo, string $ip, string $email): bool
{
    try {
        $cutoff = date('Y-m-d H:i:s', time() - 900);
        // Purge expired records older than 15 minutes using parameterized timestamp
        $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([$cutoff]);

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE (ip_address = ? OR email = ?) AND attempted_at >= ?');
        $stmt->execute([$ip, $email, $cutoff]);
        return (int)$stmt->fetchColumn() >= 5;
    } catch (Throwable $e) {
        // Fallback to session rate limiting if DB table unavailable
        return !check_rate_limit('login_attempt', 5, 900, $ip);
    }
}

function record_login_failure(PDO $pdo, string $ip, string $email): void
{
    try {
        $stmt = $pdo->prepare('INSERT INTO login_attempts (ip_address, email) VALUES (?, ?)');
        $stmt->execute([$ip, $email]);
    } catch (Throwable $e) {
        // Handled gracefully
    }
}

function clear_login_failures(PDO $pdo, string $ip, string $email): void
{
    try {
        $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = ? OR email = ?');
        $stmt->execute([$ip, $email]);
    } catch (Throwable $e) {
    }
}
