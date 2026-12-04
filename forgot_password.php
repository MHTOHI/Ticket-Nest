<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$sent = false;
$email = '';
$clientIp = client_ip();

if (is_post()) {
    verify_csrf();
    $email = strtolower(post('email'));

    // Rate limit reset requests (max 5 per IP per 15 minutes)
    if (is_login_rate_limited($pdo, $clientIp, 'pwd_reset_' . $email)) {
        http_response_code(429);
        flash('error', 'Too many requests. Please wait 15 minutes before requesting another reset.');
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        record_login_failure($pdo, $clientIp, 'pwd_reset_' . $email);

        $stmt = $pdo->prepare('SELECT id, name FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $rawToken  = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Clean old tokens for this email
            $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);

            $stmt = $pdo->prepare('INSERT INTO password_resets (email, token_hash, expires_at) VALUES (?, ?, ?)');
            $stmt->execute([$email, $tokenHash, $expiresAt]);

            $resetUrl = url('reset_password.php?token=' . urlencode($rawToken) . '&email=' . urlencode($email));
            mail_password_reset($email, $user['name'], $resetUrl);
        }

        $sent = true;
    } else {
        flash('error', 'Please enter a valid email address.');
    }
}

$pageTitle = 'Forgot Password';
$activeNav = 'login';
require __DIR__ . '/includes/header.php';
?>

<div class="mx-auto max-w-md px-4 py-16">
    <div class="rounded-3xl bg-white p-8 sm:p-10 border border-slate-200 shadow-xl text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-800 mb-4 shadow-sm">
            <svg class="h-7 w-7 text-slate-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
            </svg>
        </div>

        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Reset Your Password</h1>
        <p class="text-xs text-slate-500 mt-1">Enter your registered email address and we'll generate a secure reset link.</p>

        <?php if ($sent): ?>
            <div class="mt-6 rounded-2xl bg-emerald-50 p-5 text-xs font-semibold text-emerald-800 border border-emerald-200 text-left">
                <strong>Check your inbox:</strong> If an account is registered with <strong><?= e($email) ?></strong>, we have dispatched instructions to reset your password.
            </div>
            <div class="mt-6">
                <a href="<?= e(url('login.php')) ?>" class="inline-flex rounded-xl bg-slate-100 px-5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-200 transition">
                    &larr; Return to Sign In
                </a>
            </div>
        <?php else: ?>
            <form method="post" novalidate data-validate class="mt-6 space-y-4 text-left">
                <?= csrf_field() ?>
                <div>
                    <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Account Email Address
                    </label>
                    <input id="email" type="email" name="email" value="<?= e($email) ?>" required autocomplete="email" autofocus
                           placeholder="you@example.com"
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500">
                </div>

                <button type="submit" 
                        class="w-full rounded-xl bg-slate-900 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-slate-800 transition duration-150 active:scale-[0.98]">
                    Send Password Reset Link
                </button>
            </form>

            <div class="mt-6 pt-4 border-t border-slate-100 text-xs text-slate-500">
                Remembered your password? 
                <a href="<?= e(url('login.php')) ?>" class="font-bold text-blue-600 hover:text-blue-700">
                    Back to Sign In
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
