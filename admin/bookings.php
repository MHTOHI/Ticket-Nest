<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$statuses = ['pending_payment', 'pending_approval', 'confirmed', 'rejected', 'cancelled', 'expired'];
$status  = (string)($_GET['status'] ?? '');
$eventId = int_param('event_id');
$q       = trim((string)($_GET['q'] ?? ''));

$where = ['1 = 1'];
$params = [];
if (in_array($status, $statuses, true)) {
    $where[] = 'r.status = ?';
    $params[] = $status;
}
if ($eventId) {
    $where[] = 'r.event_id = ?';
    $params[] = $eventId;
}
if ($q !== '') {
    $where[] = '(r.booking_ref LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
$whereSql = implode(' AND ', $where);

[$page, $offset, $perPage] = paginate(15);
$count = $pdo->prepare("SELECT COUNT(*) FROM registrations r JOIN users u ON u.id = r.user_id WHERE $whereSql");
$count->execute($params);
$total = (int)$count->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT r.*, e.title AS event_title, u.name AS user_name, u.email AS user_email, tt.name AS ticket_type_name
     FROM registrations r
     JOIN events e ON e.id = r.event_id
     JOIN users u ON u.id = r.user_id
     JOIN ticket_types tt ON tt.id = r.ticket_type_id
     WHERE $whereSql
     ORDER BY (CASE WHEN r.status = 'pending_approval' THEN 1 ELSE 2 END) ASC, r.created_at DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$counts = $pdo->query('SELECT status, COUNT(*) AS n FROM registrations GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$events = $pdo->query('SELECT id, title FROM events ORDER BY start_at DESC')->fetchAll();

$pageTitle = 'Manage Bookings';
$activeNav = 'admin-bookings';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-8 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Order Management</span>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Bookings &amp; Passes</h1>
            <p class="text-sm text-slate-500 mt-1">Review ticket reservations, approve gate entries, and manage refunds.</p>
        </div>
    </div>

    <!-- Status Tabs -->
    <div class="flex flex-wrap items-center gap-2 mb-6">
        <a href="?" class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition <?= $status === '' ? 'bg-indigo-600 text-white shadow' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
            All Orders <span class="ml-1 opacity-75 font-mono">(<?= array_sum($counts) ?>)</span>
        </a>
        <?php foreach ($statuses as $s): 
            $isActive = ($status === $s);
            $n = (int)($counts[$s] ?? 0);
        ?>
            <a href="?status=<?= $s ?>" class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition <?= $isActive ? 'bg-indigo-600 text-white shadow' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
                <?= e(status_label($s)) ?> <span class="ml-1 opacity-75 font-mono">(<?= $n ?>)</span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Search & Filter Filter-Bar -->
    <form method="get" class="mb-8 flex flex-col sm:flex-row gap-3">
        <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        
        <div class="relative flex-1">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by booking ref, attendee name, email..."
                   class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-xs text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
        </div>

        <select name="event_id" class="rounded-xl border-slate-300 text-xs font-medium text-slate-700 py-2.5 px-3">
            <option value="">All Events</option>
            <?php foreach ($events as $ev): ?>
                <option value="<?= $ev['id'] ?>" <?= $eventId === (int)$ev['id'] ? 'selected' : '' ?>><?= e($ev['title']) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-bold text-white hover:bg-slate-800 transition">
            Filter
        </button>

        <?php if ($q !== '' || $eventId > 0): ?>
            <a href="?status=<?= e($status) ?>" class="rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-medium text-slate-600 hover:bg-slate-200 transition flex items-center justify-center">
                Clear
            </a>
        <?php endif; ?>
    </form>

    <!-- Bookings Table -->
    <div class="overflow-hidden rounded-3xl bg-white border border-slate-200 shadow-sm">
        <?php if (!$bookings): ?>
            <div class="p-12 text-center text-slate-500 text-sm">
                No bookings found for the selected criteria.
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4">Reference</th>
                            <th class="px-6 py-4">Attendee</th>
                            <th class="px-6 py-4">Event</th>
                            <th class="px-6 py-4">Tickets</th>
                            <th class="px-6 py-4">Total</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($bookings as $b): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold text-indigo-600 whitespace-nowrap">
                                    <a href="<?= e(url('admin/booking.php?id=' . $b['id'])) ?>" class="hover:underline">
                                        <?= e($b['booking_ref']) ?>
                                    </a>
                                    <span class="block text-[10px] text-slate-400 font-sans font-normal"><?= e(fmt_datetime($b['created_at'])) ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-bold text-slate-900 block"><?= e($b['user_name']) ?></span>
                                    <span class="text-slate-400 text-[11px]"><?= e($b['user_email']) ?></span>
                                </td>
                                <td class="px-6 py-4 font-medium text-slate-800 max-w-xs truncate">
                                    <?= e($b['event_title']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?= (int)$b['quantity'] ?> &times; <?= e($b['ticket_type_name']) ?>
                                </td>
                                <td class="px-6 py-4 font-extrabold text-slate-900 whitespace-nowrap">
                                    <?= e(money($b['total_amount'])) ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?= status_badge($b['status']) ?>
                                </td>
                                <td class="px-6 py-4 text-right space-x-1 whitespace-nowrap">
                                    <?php if ($b['status'] === 'pending_approval'): ?>
                                        <form method="post" action="<?= e(url('admin/booking_action.php')) ?>" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-700 transition">
                                                Approve
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="<?= e(url('admin/booking.php?id=' . $b['id'])) ?>" class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition">
                                        Details
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pager -->
            <?php if ($total > $perPage): ?>
                <div class="p-6 border-t border-slate-100 flex justify-center">
                    <?= pager_links($page, $total, $perPage) ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
