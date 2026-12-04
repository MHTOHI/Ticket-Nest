<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$status = (string)($_GET['status'] ?? '');
$q = trim((string)($_GET['q'] ?? ''));

$where = ['1 = 1'];
$params = [];
if (in_array($status, ['draft', 'published', 'cancelled'], true)) {
    $where[] = 'e.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $where[] = '(e.title LIKE ? OR e.venue LIKE ?)';
    array_push($params, "%$q%", "%$q%");
}

$stmt = $pdo->prepare(
    "SELECT e.*, c.name AS category_name,
            (SELECT COUNT(*) FROM ticket_types WHERE event_id = e.id) AS type_count,
            COALESCE((SELECT SUM(quantity) FROM ticket_types WHERE event_id = e.id), 0) AS capacity,
            COALESCE((SELECT SUM(quantity) FROM registrations WHERE event_id = e.id
                      AND status IN ('pending_payment','pending_approval','confirmed')), 0) AS held
     FROM events e JOIN categories c ON c.id = e.category_id
     WHERE " . implode(' AND ', $where) . '
     ORDER BY e.start_at DESC'
);
$stmt->execute($params);
$events = $stmt->fetchAll();

$pageTitle = 'Manage Events';
$activeNav = 'admin-events';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Admin Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-8 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Event Administration</span>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Events Directory</h1>
            <p class="text-sm text-slate-500 mt-1">Manage event listings, ticket inventory, categories, and attendee rosters.</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="<?= e(url('admin/categories.php')) ?>" class="rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition">
                Manage Categories
            </a>
            <a href="<?= e(url('admin/event_form.php')) ?>" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white shadow hover:bg-indigo-700 transition flex items-center gap-1.5">
                <span>+ Create Event</span>
            </a>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <form method="get" class="mb-8 flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by title, city, or venue..."
                   class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-xs text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
        </div>
        <select name="status" class="rounded-xl border-slate-300 text-xs font-medium text-slate-700 py-2.5 px-3">
            <option value="">All Statuses</option>
            <?php foreach (['draft', 'published', 'cancelled'] as $s): ?>
                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-bold text-white hover:bg-slate-800 transition">
            Filter
        </button>
        <?php if ($q !== '' || $status !== ''): ?>
            <a href="<?= e(url('admin/events.php')) ?>" class="rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-medium text-slate-600 hover:bg-slate-200 transition flex items-center justify-center">
                Reset
            </a>
        <?php endif; ?>
    </form>

    <!-- Events Table Card -->
    <div class="overflow-hidden rounded-3xl bg-white border border-slate-200 shadow-sm">
        <?php if (!$events): ?>
            <div class="p-12 text-center text-slate-500 text-sm">
                No events found matching your filter criteria.
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4">Event</th>
                            <th class="px-6 py-4">Date &amp; Time</th>
                            <th class="px-6 py-4">Category</th>
                            <th class="px-6 py-4">Capacity &amp; Sold</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($events as $ev): 
                            $banner = banner_url($ev['banner'], (int)$ev['category_id']);
                            $cap = (int)$ev['capacity'];
                            $held = (int)$ev['held'];
                            $pct = $cap > 0 ? min(100, round(($held / $cap) * 100)) : 0;
                        ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <img src="<?= e($banner) ?>" alt="" class="h-10 w-14 rounded-lg object-cover border border-slate-200 shrink-0">
                                        <div>
                                            <a href="<?= e(url('event.php?id=' . $ev['id'])) ?>" class="font-bold text-slate-900 hover:text-indigo-600 text-sm block">
                                                <?= e($ev['title']) ?>
                                            </a>
                                            <span class="text-slate-400 text-[11px]"><?= e($ev['venue']) ?>, <?= e($ev['city']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-medium text-slate-700 whitespace-nowrap">
                                    <?= e(fmt_datetime($ev['start_at'])) ?>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
                                        <?= e($ev['category_name']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-800"><?= $held ?> / <?= $cap ?></div>
                                    <div class="h-1.5 w-24 rounded-full bg-slate-100 overflow-hidden mt-1">
                                        <div class="h-full bg-indigo-600 rounded-full" style="width: <?= $pct ?>%"></div>
                                    </div>
                                    <span class="text-[10px] text-slate-400"><?= (int)$ev['type_count'] ?> ticket tiers</span>
                                </td>
                                <td class="px-6 py-4">
                                    <?= status_badge($ev['status']) ?>
                                </td>
                                <td class="px-6 py-4 text-right space-x-1 whitespace-nowrap">
                                    <a href="<?= e(url('admin/event_form.php?id=' . $ev['id'])) ?>" class="rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition">
                                        Edit
                                    </a>
                                    <a href="<?= e(url('admin/ticket_types.php?event_id=' . $ev['id'])) ?>" class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition">
                                        Tiers
                                    </a>
                                    <a href="<?= e(url('admin/attendees.php?event_id=' . $ev['id'])) ?>" class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition">
                                        Attendees
                                    </a>
                                    <form method="post" action="<?= e(url('admin/event_delete.php')) ?>" 
                                          data-confirm="Delete &quot;<?= e($ev['title']) ?>&quot;? This cannot be undone." class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$ev['id'] ?>">
                                        <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition">
                                            Delete
                                        </button>
                                    </form>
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
