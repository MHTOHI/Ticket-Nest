<?php
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();

if (is_post() && post('action') === 'delete') {
    verify_csrf();
    $id = int_param('id');
    if ($id === (int)$admin['id']) {
        flash('error', 'You cannot delete your own account.');
    } else {
        try {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$id]);
            flash('success', $stmt->rowCount() ? 'User deleted.' : 'User not found.');
        } catch (PDOException $ex) {
            if (!is_constraint_error($ex)) {
                throw $ex;
            }
            flash('error', 'This user has bookings, so the account cannot be deleted.');
        }
    }
    redirect('admin/users.php');
}

$q = trim((string)($_GET['q'] ?? ''));
$role = (string)($_GET['role'] ?? '');
$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ?)';
    array_push($params, "%$q%", "%$q%");
}
if (in_array($role, ['user', 'admin', 'scanner'], true)) {
    $where[] = 'u.role = ?';
    $params[] = $role;
}
$stmt = $pdo->prepare(
    'SELECT u.*, (SELECT COUNT(*) FROM registrations r WHERE r.user_id = u.id) AS booking_count
     FROM users u
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY u.created_at DESC'
);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
$activeNav = 'admin-users';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-8 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Access Management</span>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">User Accounts &amp; Roles</h1>
            <p class="text-sm text-slate-500 mt-1">Manage attendee profiles, assign gate scanner credentials, and configure administrators.</p>
        </div>

        <div>
            <a href="<?= e(url('admin/user_form.php')) ?>" class="rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-bold text-white shadow hover:bg-slate-800 transition flex items-center gap-1.5 active:scale-[0.98]">
                <span>+ Create User Account</span>
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="get" class="mb-8 flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name or email address..."
                   class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-xs text-slate-900 focus:border-blue-500 focus:ring-blue-500">
        </div>
        <select name="role" class="rounded-xl border-slate-300 text-xs font-medium text-slate-700 py-2.5 px-3">
            <option value="">All Roles</option>
            <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>Attendees (Users)</option>
            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrators</option>
            <option value="scanner" <?= $role === 'scanner' ? 'selected' : '' ?>>Gate Staff (Scanners)</option>
        </select>
        <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-bold text-white hover:bg-slate-800 transition">
            Filter
        </button>
        <?php if ($q !== '' || $role !== ''): ?>
            <a href="<?= e(url('admin/users.php')) ?>" class="rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-medium text-slate-600 hover:bg-slate-200 transition flex items-center justify-center">
                Clear
            </a>
        <?php endif; ?>
    </form>

    <!-- Users Table -->
    <div class="overflow-hidden rounded-3xl bg-white border border-slate-200 shadow-sm">
        <?php if (!$users): ?>
            <div class="p-12 text-center text-slate-500 text-sm">
                No users found matching your search.
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4">User</th>
                            <th class="px-6 py-4">Email</th>
                            <th class="px-6 py-4">Phone</th>
                            <th class="px-6 py-4">Role</th>
                            <th class="px-6 py-4">Orders</th>
                            <th class="px-6 py-4">Joined</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($users as $u): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 font-bold text-slate-700 text-xs">
                                            <?= e(strtoupper(substr($u['name'], 0, 1))) ?>
                                        </div>
                                        <span class="font-bold text-slate-900"><?= e($u['name']) ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-slate-500 font-medium">
                                    <?= e($u['email']) ?>
                                </td>
                                <td class="px-6 py-4 text-slate-500">
                                    <?= e($u['phone'] ?: '—') ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="inline-flex rounded-full bg-slate-900 text-white px-2.5 py-0.5 text-[10px] font-bold">Admin</span>
                                    <?php elseif ($u['role'] === 'scanner'): ?>
                                        <span class="inline-flex rounded-full bg-emerald-100 text-emerald-800 px-2.5 py-0.5 text-[10px] font-bold">Gate Staff</span>
                                    <?php else: ?>
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600">Attendee</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 font-mono font-bold">
                                    <a href="<?= e(url('admin/bookings.php?q=' . urlencode($u['email']))) ?>" class="text-blue-600 hover:underline">
                                        <?= (int)$u['booking_count'] ?> orders
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-slate-400 whitespace-nowrap">
                                    <?= e(fmt_date($u['created_at'])) ?>
                                </td>
                                <td class="px-6 py-4 text-right space-x-1 whitespace-nowrap">
                                    <a href="<?= e(url('admin/user_form.php?id=' . $u['id'])) ?>" class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                                        Edit
                                    </a>
                                    <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                                        <form method="post" data-confirm="Delete user <?= e($u['email']) ?>?" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                                Delete
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
