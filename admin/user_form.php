<?php
// Admin: create or edit a user account (including role).
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();

$id = int_param('id');
$data = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'user'];
if ($id) {
    $stmt = $pdo->prepare('SELECT id, name, email, phone, role FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) {
        http_response_code(404);
        exit('User not found.');
    }
}
$errors = [];

if (is_post()) {
    verify_csrf();
    $data = array_merge($data, [
        'name'  => post('name'),
        'email' => strtolower(post('email')),
        'phone' => post('phone'),
        'role'  => post('role'),
    ]);
    $password = (string)($_POST['password'] ?? '');

    if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 100 || !preg_match("/^[\p{L} .'-]+$/u", $data['name'])) {
        $errors['name'] = 'Enter a full name (letters only, 2-100 characters).';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$data['email'], $id]);
        if ($stmt->fetchColumn()) {
            $errors['email'] = 'Another account already uses this email.';
        }
    }
    if ($data['phone'] !== '' && !preg_match('/^\+?[0-9 -]{7,20}$/', $data['phone'])) {
        $errors['phone'] = 'Enter a valid phone number or leave it empty.';
    }
    if (!in_array($data['role'], ['user', 'admin', 'scanner'], true)) {
        $errors['role'] = 'Choose a role.';
    } elseif ($id === (int)$admin['id'] && $data['role'] !== 'admin') {
        $errors['role'] = 'You cannot remove your own admin role.';
    }
    if (!$id || $password !== '') { // required for new users, optional when editing
        if ($problem = password_problem($password)) {
            $errors['password'] = $problem;
        }
    }

    if (!$errors) {
        if ($id) {
            $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ?, role = ? WHERE id = ?')
                ->execute([$data['name'], $data['email'], $data['phone'] ?: null, $data['role'], $id]);
            if ($password !== '') {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            flash('success', 'User updated.');
        } else {
            $pdo->prepare('INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)')
                ->execute([$data['name'], $data['email'], $data['phone'] ?: null, password_hash($password, PASSWORD_DEFAULT), $data['role']]);
            flash('success', 'User created.');
        }
        redirect('admin/users.php');
    }
}

$pageTitle = $id ? 'Edit User' : 'Add User';
$activeNav = 'admin-users';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Breadcrumbs -->
    <div class="mb-6">
        <a href="<?= e(url('admin/users.php')) ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Users Directory
        </a>
    </div>

    <div class="rounded-3xl bg-white p-7 sm:p-9 border border-slate-200 shadow-sm">
        <div class="border-b border-slate-100 pb-5 mb-6">
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Access Management</span>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1"><?= $id ? 'Edit User Account' : 'Create New User' ?></h1>
        </div>

        <form method="post" novalidate data-validate class="space-y-4">
            <?= csrf_field() ?>

            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Full Name</label>
                <input id="name" name="name" value="<?= e($data['name']) ?>" required minlength="2" maxlength="100" autocomplete="name"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
                <?php if (isset($errors['name'])): ?>
                    <p class="mt-1 text-xs text-rose-600"><?= e($errors['name']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Email Address</label>
                <input id="email" type="email" name="email" value="<?= e($data['email']) ?>" required autocomplete="email"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
                <?php if (isset($errors['email'])): ?>
                    <p class="mt-1 text-xs text-rose-600"><?= e($errors['email']) ?></p>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Phone (Optional)</label>
                    <input id="phone" type="tel" name="phone" value="<?= e($data['phone'] ?? '') ?>" pattern="\+?[0-9 \-]{7,20}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="role" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Role Permission</label>
                    <select id="role" name="role" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs font-semibold text-slate-800">
                        <option value="user" <?= $data['role'] === 'user' ? 'selected' : '' ?>>Attendee (User)</option>
                        <option value="scanner" <?= $data['role'] === 'scanner' ? 'selected' : '' ?>>Gate Staff (Scanner)</option>
                        <option value="admin" <?= $data['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    <?= $id ? 'New Password (leave blank to keep current)' : 'Account Password' ?>
                </label>
                <input id="password" type="password" name="password" <?= $id ? '' : 'required' ?> minlength="8" maxlength="72" autocomplete="new-password"
                       placeholder="At least 8 chars with letter &amp; number"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
                <?php if (isset($errors['password'])): ?>
                    <p class="mt-1 text-xs text-rose-600"><?= e($errors['password']) ?></p>
                <?php endif; ?>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3">
                <a href="<?= e(url('admin/users.php')) ?>" class="rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                    Cancel
                </a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-bold text-white shadow hover:bg-indigo-700">
                    <?= $id ? 'Save Changes' : 'Create Account' ?>
                </button>
            </div>
        </form>
    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
