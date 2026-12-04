<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_user();

$status = (string)($_GET['status'] ?? '');
$valid = ['pending_payment', 'pending_approval', 'confirmed', 'rejected', 'cancelled', 'expired'];

$sql = 'SELECT r.*, e.title AS event_title, e.start_at, e.venue, e.city, e.banner, e.category_id, tt.name AS ticket_type_name
        FROM registrations r
        JOIN events e ON e.id = r.event_id
        JOIN ticket_types tt ON tt.id = r.ticket_type_id
        WHERE r.user_id = ?';
$params = [$user['id']];
if (in_array($status, $valid, true)) {
    $sql .= ' AND r.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY r.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// SQLite / MySQL compatible datetime query
$nowStr = date('Y-m-d H:i:s');
$stats = $pdo->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN r.status = 'confirmed' AND e.end_at >= ? THEN r.quantity END), 0) AS upcoming_tickets,
        COALESCE(SUM(CASE WHEN r.status IN ('pending_payment','pending_approval') THEN 1 ELSE 0 END), 0) AS pending,
        COALESCE(SUM(CASE WHEN r.status IN ('pending_approval','confirmed') THEN r.total_amount ELSE 0 END), 0) AS spent
     FROM registrations r JOIN events e ON e.id = r.event_id WHERE r.user_id = ?"
);
$stats->execute([$nowStr, $user['id']]);
$stats = $stats->fetch();

$pageTitle = 'My Bookings & Passes';
$activeNav = 'my-bookings';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- User Welcome Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Attendee Dashboard</span>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Hello, <?= e($user['name']) ?></h1>
            <p class="text-sm text-slate-500 mt-1">Manage your event reservations, download PDF passes, and check gate status.</p>
        </div>
        <a href="<?= e(url('index.php')) ?>" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition self-start sm:self-auto">
            <span>Discover More Events</span>
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
            </svg>
        </a>
    </div>

    <!-- Stat Metric Cards -->
    <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 text-xl font-bold">
                🎟️
            </div>
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Upcoming Passes</span>
                <div class="text-2xl font-black text-slate-900 mt-0.5"><?= (int)$stats['upcoming_tickets'] ?></div>
            </div>
        </div>

        <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-600 text-xl font-bold">
                ⏳
            </div>
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pending Actions</span>
                <div class="text-2xl font-black text-slate-900 mt-0.5"><?= (int)$stats['pending'] ?></div>
            </div>
        </div>

        <div class="rounded-2xl bg-white p-6 border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 text-xl font-bold">
                💳
            </div>
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Invested</span>
                <div class="text-2xl font-black text-slate-900 mt-0.5"><?= e(money($stats['spent'])) ?></div>
            </div>
        </div>
    </div>

    <!-- Bookings Section -->
    <div class="mt-12 rounded-3xl bg-white border border-slate-200 shadow-sm overflow-hidden">
        
        <!-- Filter Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-6 border-b border-slate-100 bg-slate-50/50">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Your Booking History</h2>
                <p class="text-xs text-slate-500 mt-0.5">Showing <?= count($bookings) ?> booking<?= count($bookings) === 1 ? '' : 's' ?></p>
            </div>

            <form method="get" class="flex items-center gap-2">
                <label for="status-filter" class="sr-only">Filter by status</label>
                <select id="status-filter" name="status" onchange="this.form.submit()" 
                        class="rounded-xl border-slate-300 text-xs font-semibold text-slate-700 py-2 pl-3 pr-8 focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <?php foreach ($valid as $s): ?>
                        <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <!-- Bookings List -->
        <?php if (!$bookings): ?>
            <div class="p-12 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
                    <svg class="h-7 w-7 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">No bookings found</h3>
                <p class="mt-1 text-xs text-slate-500">You haven't reserved tickets matching the selected filter.</p>
                <div class="mt-5">
                    <a href="<?= e(url('index.php')) ?>" class="inline-flex rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition">
                        Explore Upcoming Events
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="divide-y divide-slate-100">
                <?php foreach ($bookings as $b): 
                    $banner = banner_url($b['banner'], (int)$b['category_id']);
                ?>
                    <div class="p-6 hover:bg-slate-50/80 transition flex flex-col md:flex-row md:items-center justify-between gap-6">
                        
                        <!-- Event Info with Thumbnail -->
                        <div class="flex items-start sm:items-center gap-4">
                            <img src="<?= e($banner) ?>" alt="<?= e($b['event_title']) ?>" 
                                 class="h-16 w-24 rounded-xl object-cover shrink-0 border border-slate-200 shadow-sm hidden sm:block">
                            
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100">
                                        <?= e($b['booking_ref']) ?>
                                    </span>
                                    <?= status_badge($b['status']) ?>
                                </div>
                                
                                <h3 class="font-bold text-slate-900 text-base mt-1.5 hover:text-blue-600 transition">
                                    <a href="<?= e(url('user/booking.php?id=' . $b['id'])) ?>">
                                        <?= e($b['event_title']) ?>
                                    </a>
                                </h3>

                                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mt-1">
                                    <span class="flex items-center gap-1">
                                        <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <?= e(fmt_date($b['start_at'])) ?>
                                    </span>
                                    <span>&middot;</span>
                                    <span class="flex items-center gap-1">
                                        <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <?= e($b['venue']) ?>, <?= e($b['city']) ?>
                                    </span>
                                    <span>&middot;</span>
                                    <span class="flex items-center gap-1">
                                        <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                                        </svg>
                                        <?= (int)$b['quantity'] ?> &times; <?= e($b['ticket_type_name']) ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Price & Action Buttons -->
                        <div class="flex items-center justify-between md:justify-end gap-6 border-t md:border-t-0 pt-4 md:pt-0 border-slate-100">
                            <div class="text-left md:text-right">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block">Total</span>
                                <span class="text-base font-extrabold text-slate-900"><?= e(money($b['total_amount'])) ?></span>
                            </div>

                            <div class="flex items-center gap-2">
                                <?php if ($b['status'] === 'pending_payment'): ?>
                                    <a href="<?= e(url('user/checkout.php?id=' . $b['id'])) ?>" 
                                       class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-slate-800 transition">
                                        <span>Pay Now</span>
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                        </svg>
                                    </a>
                                <?php elseif ($b['status'] === 'confirmed'): ?>
                                    <a href="<?= e(url('user/ticket_pdf.php?id=' . $b['id'])) ?>" 
                                       class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-slate-800 transition">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                        <span>Download PDF</span>
                                    </a>
                                <?php endif; ?>

                                <a href="<?= e(url('user/booking.php?id=' . $b['id'])) ?>" 
                                   class="inline-flex items-center rounded-xl bg-slate-100 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition">
                                    Details
                                </a>
                            </div>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
