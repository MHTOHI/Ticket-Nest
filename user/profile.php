<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_login();

$errors = [];
$form = (string)($_POST['form'] ?? '');

if (is_post() && $form === 'details') {
    verify_csrf();
    $name  = post('name');
    $email = strtolower(post('email'));
    $phone = post('phone');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || !preg_match("/^[\p{L} .'-]+$/u", $name)) {
        $errors['name'] = 'Enter your full name (letters only, 2-100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $user['id']]);
        if ($stmt->fetchColumn()) {
            $errors['email'] = 'Another account already uses this email.';
        }
    }
    if ($phone !== '' && !preg_match('/^\+?[0-9 -]{7,20}$/', $phone)) {
        $errors['phone'] = 'Enter a valid phone number or leave it empty.';
    }
    if (!$errors) {
        $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?')
            ->execute([$name, $email, $phone ?: null, $user['id']]);
        flash('success', 'Profile details updated.');
        redirect('user/profile.php');
    }
    $user = array_merge($user, ['name' => $name, 'email' => $email, 'phone' => $phone]);
}

if (is_post() && $form === 'password') {
    verify_csrf();
    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['new_password_confirm'] ?? '');

    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    if (!password_verify($current, (string)$stmt->fetchColumn())) {
        $errors['current_password'] = 'Current password is incorrect.';
    } elseif ($problem = password_problem($new)) {
        $errors['new_password'] = $problem;
    } elseif ($new !== $confirm) {
        $errors['new_password_confirm'] = 'Passwords do not match.';
    }
    if (!$errors) {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        session_regenerate_id(true);
        flash('success', 'Password successfully updated.');
        redirect('user/profile.php');
    }
}

$pageTitle = 'Account Profile';
$activeNav = 'profile';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Profile Header Banner -->
    <div class="flex items-center gap-4 border-b border-slate-200 pb-8 mb-8">
        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-900 font-extrabold text-white text-2xl shadow-sm">
            <?= e(strtoupper(substr($user['name'], 0, 1))) ?>
        </div>
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight"><?= e($user['name']) ?></h1>
                <?php if ($user['role'] === 'admin'): ?>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-800">Admin</span>
                <?php elseif ($user['role'] === 'scanner'): ?>
                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">Gate Staff</span>
                <?php else: ?>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">Attendee</span>
                <?php endif; ?>
            </div>
            <p class="text-xs text-slate-500 mt-1"><?= e($user['email']) ?> &middot; Member since <?= e(fmt_date($user['created_at'])) ?></p>
        </div>
    </div>

    <!-- Two-Column Settings Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-start">
        
        <!-- Left: Profile Details -->
        <div class="rounded-3xl bg-white p-7 sm:p-8 border border-slate-200 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900 border-b border-slate-100 pb-3 mb-6">Personal Details</h2>
            
            <form method="post" novalidate data-validate class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="details">

                <div>
                    <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Full Name</label>
                    <input id="name" name="name" value="<?= e($user['name']) ?>" required minlength="2" maxlength="100" autocomplete="name"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['name']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                    <?php if (isset($errors['name'])): ?>
                        <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span><?= e($errors['name']) ?></span>
                        </p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Email Address</label>
                    <input id="email" type="email" name="email" value="<?= e($user['email']) ?>" required autocomplete="email"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['email']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                    <?php if (isset($errors['email'])): ?>
                        <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span><?= e($errors['email']) ?></span>
                        </p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Phone Number</label>
                    <input id="phone" type="tel" name="phone" value="<?= e($user['phone'] ?? '') ?>" pattern="\+?[0-9 \-]{7,20}" autocomplete="tel"
                           placeholder="01700000000"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['phone']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                    <?php if (isset($errors['phone'])): ?>
                        <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span><?= e($errors['phone']) ?></span>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full rounded-xl bg-slate-900 py-3 text-xs font-bold text-white shadow hover:bg-slate-800 transition duration-150 active:scale-[0.98]">
                        Update Information
                    </button>
                </div>
            </form>
        </div>

        <!-- Right: Change Password -->
        <div class="rounded-3xl bg-white p-7 sm:p-8 border border-slate-200 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900 border-b border-slate-100 pb-3 mb-6">Change Password</h2>

            <form method="post" novalidate data-validate class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="password">

                <div>
                    <label for="current_password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Current Password</label>
                    <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['current_password']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                    <?php if (isset($errors['current_password'])): ?>
                        <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span><?= e($errors['current_password']) ?></span>
                        </p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="new_password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">New Password</label>
                    <input id="new_password" type="password" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password"
                           placeholder="At least 8 characters with letter &amp; number"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['new_password']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                    <?php if (isset($errors['new_password'])): ?>
                        <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span><?= e($errors['new_password']) ?></span>
                        </p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="new_password_confirm" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Confirm New Password</label>
                    <input id="new_password_confirm" type="password" name="new_password_confirm" required minlength="8" maxlength="72" data-match="new_password" autocomplete="new-password"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['new_password_confirm']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                    <?php if (isset($errors['new_password_confirm'])): ?>
                        <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span><?= e($errors['new_password_confirm']) ?></span>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full rounded-xl bg-slate-900 py-3 text-xs font-bold text-white shadow hover:bg-slate-800 transition duration-150 active:scale-[0.98]">
                        Change Security Password
                    </button>
                </div>
            </form>
        </div>

    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
