<?php
require __DIR__ . '/includes/bootstrap.php';

// Accept POST with CSRF verification, or GET with csrf query parameter (prevents Logout CSRF)
if (is_post()) {
    verify_csrf();
} else {
    $token = (string)($_GET['csrf'] ?? '');
    if (!hash_equals(csrf_token(), $token)) {
        flash('error', 'Invalid logout token. Please use the logout button.');
        redirect('index.php');
    }
}

logout_user();
session_start();
flash('success', 'You have been logged out.');
redirect('index.php');
