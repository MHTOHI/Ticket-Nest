<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$email = strtolower(trim((string)($_GET['email'] ?? $_POST['email'] ?? '')));

if ($token === '' || $email === '') {
    flash('error', 'Invalid password reset link.');
    redirect('login.php');
}

$tokenHash = hash('sha256', $token);
$nowStr = date('Y-m-d H:i:s');
$stmt = $pdo->prepare('SELECT id FROM password_resets WHERE email = ? AND token_hash = ? AND expires_at > ?');
$stmt->execute([$email, $tokenHash, $nowStr]);
$resetRecord = $stmt->fetch();

if (!$resetRecord) {
    flash('error', 'This password reset link is invalid or has expired. Please request a new one.');
    redirect('forgot_password.php');
}

$errors = [];

if (is_post()) {
    verify_csrf();
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');

    if ($problem = password_problem($password)) {
        $errors['password'] = $problem;
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }

    if (!$errors) {
        // Update user password and remove used token
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE email = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $email]);

        $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);

        flash('success', 'Your password has been updated! You can now sign in with your new credentials.');
        redirect('login.php');
    }
}

$pageTitle = 'Set New Password';
$activeNav = 'login';
require __DIR__ . '/includes/header.php';
?>

<div class="mx-auto max-w-md px-4 py-16">
    <div class="rounded-3xl bg-white p-8 sm:p-10 border border-slate-200 shadow-xl">
        <span class="text-xs font-bold uppercase tracking-wider text-blue-600 block mb-1">Account Security</span>
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Create New Password</h1>
        <p class="text-xs text-slate-500 mt-1">Set a new secure password for <strong><?= e($email) ?></strong>.</p>

        <?php if (!empty($errors)): ?>
            <div class="mt-5 rounded-2xl bg-rose-50 p-4 text-xs font-medium text-rose-800 border border-rose-200" role="alert">
                <div class="font-bold flex items-center gap-2 text-rose-900 mb-1.5">
                    <svg class="h-4 w-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Please correct the errors below:</span>
                </div>
                <ul class="list-disc list-inside space-y-1 ml-1 text-rose-700">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" novalidate data-validate class="mt-6 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <input type="hidden" name="email" value="<?= e($email) ?>">

            <div>
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    New Password
                </label>
                <input id="password" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" autofocus
                       placeholder="At least 8 chars with letter &amp; number"
                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['password']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                <?php if (isset($errors['password'])): ?>
                    <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span><?= e($errors['password']) ?></span>
                    </p>
                <?php endif; ?>
            </div>

            <div>
                <label for="password_confirm" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Confirm New Password
                </label>
                <input id="password_confirm" type="password" name="password_confirm" required minlength="8" maxlength="72" data-match="password" autocomplete="new-password"
                       placeholder="Re-type new password"
                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['password_confirm']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                <?php if (isset($errors['password_confirm'])): ?>
                    <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span><?= e($errors['password_confirm']) ?></span>
                    </p>
                <?php endif; ?>
            </div>

            <button type="submit" 
                    class="w-full rounded-xl bg-slate-900 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-slate-800 transition duration-150 active:scale-[0.98]">
                Update &amp; Save Password
            </button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
