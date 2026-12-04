<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$nowStr = date('Y-m-d H:i:s');

$stmtStats = $pdo->prepare(
    "SELECT
        (SELECT COUNT(*) FROM users WHERE role = 'user') AS users,
        (SELECT COUNT(*) FROM events WHERE status = 'published' AND end_at >= ?) AS live_events,
        (SELECT COUNT(*) FROM registrations WHERE status = 'pending_approval') AS pending,
        (SELECT COUNT(*) FROM tickets WHERE status IN ('valid','used')) AS tickets,
        (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status IN ('success','refunded','partially_refunded')) AS revenue,
        (SELECT COALESCE(SUM(COALESCE(refund_amount, amount)), 0) FROM payments WHERE status IN ('refunded','partially_refunded')) AS refunded,
        (SELECT COUNT(*) FROM contact_messages WHERE status = 'unread') AS unread_inquiries"
);
$stmtStats->execute([$nowStr]);
$stats = $stmtStats->fetch();

$pending = $pdo->query(
    "SELECT r.*, e.title AS event_title, u.name AS user_name, tt.name AS ticket_type_name
     FROM registrations r
     JOIN events e ON e.id = r.event_id
     JOIN users u ON u.id = r.user_id
     JOIN ticket_types tt ON tt.id = r.ticket_type_id
     WHERE r.status = 'pending_approval'
     ORDER BY r.created_at
     LIMIT 8"
)->fetchAll();

$stmtUpcoming = $pdo->prepare(
    "SELECT e.id, e.title, e.start_at, e.status, e.city,
            COALESCE((SELECT SUM(quantity) FROM ticket_types WHERE event_id = e.id), 0) AS capacity,
            COALESCE((SELECT SUM(quantity) FROM registrations WHERE event_id = e.id AND status = 'confirmed'), 0) AS confirmed,
            COALESCE((SELECT SUM(quantity) FROM registrations WHERE event_id = e.id
                      AND status IN ('pending_payment','pending_approval')), 0) AS pending
     FROM events e
     WHERE e.end_at >= ? AND e.status <> 'cancelled'
     ORDER BY e.start_at
     LIMIT 6"
);
$stmtUpcoming->execute([$nowStr]);
$upcoming = $stmtUpcoming->fetchAll();

$netRevenue = (float)$stats['revenue'] - (float)$stats['refunded'];

$pageTitle = 'Organiser & Admin Dashboard';
$activeNav = 'admin';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Admin Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-8">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-800">
                    Administrator Center
                </span>
            </div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Platform Overview</h1>
            <p class="text-sm text-slate-500 mt-1">Real-time revenue metrics, capacity tracking, inquiries, and pending ticket approvals.</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="<?= e(url('admin/event_form.php')) ?>" 
               class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white shadow-md hover:bg-slate-800 transition active:scale-[0.98]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                </svg>
                <span>Create New Event</span>
            </a>
            <a href="<?= e(url('admin/messages.php')) ?>" 
               class="inline-flex items-center gap-2 rounded-xl bg-white border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-xs hover:bg-slate-50 transition">
                <span>Inquiries (<?= (int)$stats['unread_inquiries'] ?>)</span>
            </a>
            <a href="<?= e(url('admin/checkin.php')) ?>" 
               class="inline-flex items-center gap-2 rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200 transition">
                <span>Gate Scanner</span>
            </a>
        </div>
    </div>

    <!-- Stat Metric Cards (6 cards) -->
    <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
        <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Net Revenue</span>
            <div class="text-2xl font-black text-slate-900 mt-1"><?= e(money($netRevenue)) ?></div>
            <span class="text-[11px] text-slate-400 mt-1 block"><?= e(money($stats['refunded'])) ?> refunded</span>
        </div>

        <a href="<?= e(url('admin/bookings.php?status=pending_approval')) ?>" 
           class="rounded-2xl bg-white p-5 border border-slate-200 shadow-xs hover:border-amber-400 transition group block">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block group-hover:text-amber-600">Needs Approval</span>
            <div class="text-2xl font-black text-amber-600 mt-1"><?= (int)$stats['pending'] ?></div>
            <span class="text-[11px] text-amber-700 mt-1 block">Review orders &rarr;</span>
        </a>

        <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Live Events</span>
            <div class="text-2xl font-black text-blue-600 mt-1"><?= (int)$stats['live_events'] ?></div>
            <span class="text-[11px] text-slate-400 mt-1 block">Currently on sale</span>
        </div>

        <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Tickets Issued</span>
            <div class="text-2xl font-black text-emerald-600 mt-1"><?= (int)$stats['tickets'] ?></div>
            <span class="text-[11px] text-slate-400 mt-1 block">Valid &amp; used</span>
        </div>

        <a href="<?= e(url('admin/messages.php')) ?>" 
           class="rounded-2xl bg-white p-5 border border-slate-200 shadow-xs hover:border-blue-400 transition group block">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block group-hover:text-blue-600">Inquiries</span>
            <div class="text-2xl font-black <?= (int)$stats['unread_inquiries'] > 0 ? 'text-rose-600' : 'text-slate-900' ?> mt-1">
                <?= (int)$stats['unread_inquiries'] ?>
            </div>
            <span class="text-[11px] text-slate-500 mt-1 block">Support inbox &rarr;</span>
        </a>

        <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-xs">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Active Users</span>
            <div class="text-2xl font-black text-slate-900 mt-1"><?= (int)$stats['users'] ?></div>
            <span class="text-[11px] text-slate-400 mt-1 block">Registered attendees</span>
        </div>
    </div>

    <!-- Two-Column Grid: Approvals & Event Occupancy -->
    <div class="mt-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Left: Pending Approvals (6 cols) -->
        <div class="lg:col-span-6 space-y-4">
            <div class="rounded-3xl bg-white p-6 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Waiting for Approval</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Paid reservations awaiting gate release</p>
                    </div>
                    <a href="<?= e(url('admin/bookings.php?status=pending_approval')) ?>" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                        View All (<?= (int)$stats['pending'] ?>) &rarr;
                    </a>
                </div>

                <?php if (!$pending): ?>
                    <div class="py-12 text-center text-slate-400 text-xs">
                        <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 mb-2">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        All bookings approved! No pending orders.
                    </div>
                <?php else: ?>
                    <div class="mt-4 divide-y divide-slate-100">
                        <?php foreach ($pending as $b): ?>
                            <div class="py-3.5 flex items-center justify-between gap-4">
                                <div class="text-xs">
                                    <div class="flex items-center gap-2">
                                        <a href="<?= e(url('admin/booking.php?id=' . $b['id'])) ?>" class="font-mono font-bold text-blue-600 hover:underline">
                                            <?= e($b['booking_ref']) ?>
                                        </a>
                                        <span class="font-semibold text-slate-900">&middot; <?= e($b['user_name']) ?></span>
                                    </div>
                                    <div class="text-slate-500 mt-0.5">
                                        <?= (int)$b['quantity'] ?> &times; <?= e($b['ticket_type_name']) ?> &middot; <?= e($b['event_title']) ?>
                                    </div>
                                    <div class="font-extrabold text-slate-900 mt-1">
                                        <?= e(money($b['total_amount'])) ?>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <form method="post" action="<?= e(url('admin/booking_action.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 transition shadow-sm">
                                            Approve
                                        </button>
                                    </form>
                                    <a href="<?= e(url('admin/booking.php?id=' . $b['id'])) ?>" class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                                        Review
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Upcoming Events & Occupancy (6 cols) -->
        <div class="lg:col-span-6 space-y-4">
            <div class="rounded-3xl bg-white p-6 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Live Events &amp; Occupancy</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Seat capacity and bookings progress</p>
                    </div>
                    <a href="<?= e(url('admin/events.php')) ?>" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                        Manage Events &rarr;
                    </a>
                </div>

                <div class="mt-4 divide-y divide-slate-100">
                    <?php foreach ($upcoming as $ev): 
                        $cap = (int)$ev['capacity'];
                        $conf = (int)$ev['confirmed'];
                        $pend = (int)$ev['pending'];
                        $confPct = $cap > 0 ? min(100, round(($conf / $cap) * 100)) : 0;
                        $pendPct = $cap > 0 ? min(100, round(($pend / $cap) * 100)) : 0;
                    ?>
                        <div class="py-4">
                            <div class="flex items-center justify-between">
                                <a href="<?= e(url('event.php?id=' . $ev['id'])) ?>" class="text-sm font-bold text-slate-900 hover:text-blue-600 transition truncate max-w-xs">
                                    <?= e($ev['title']) ?>
                                </a>
                                <span class="text-xs font-mono font-semibold text-slate-600">
                                    <?= $conf ?> / <?= $cap ?> booked
                                </span>
                            </div>

                            <div class="flex items-center gap-2 text-xs text-slate-400 mt-1">
                                <span class="flex items-center gap-1">
                                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <?= e(fmt_date($ev['start_at'])) ?>
                                </span>
                                <span>&middot;</span>
                                <span class="flex items-center gap-1">
                                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <?= e($ev['city']) ?>
                                </span>
                            </div>

                            <!-- Progress Bar (Confirmed = blue, Pending = amber) -->
                            <div class="mt-3 h-2 w-full rounded-full bg-slate-100 flex overflow-hidden">
                                <div class="bg-blue-600 h-full" style="width: <?= $confPct ?>%" title="Confirmed: <?= $conf ?>"></div>
                                <div class="bg-amber-400 h-full" style="width: <?= $pendPct ?>%" title="Pending: <?= $pend ?>"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
