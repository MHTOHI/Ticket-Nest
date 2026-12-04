<?php
require __DIR__ . '/includes/bootstrap.php';

$id = int_param('id');
$stmt = $pdo->prepare(
    'SELECT e.*, c.name AS category_name FROM events e
     JOIN categories c ON c.id = e.category_id WHERE e.id = ?'
);
$stmt->execute([$id]);
$event = $stmt->fetch();

// Drafts are only visible to admins.
if (!$event || ($event['status'] === 'draft' && !is_admin())) {
    http_response_code(404);
    $pageTitle = 'Event not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="mx-auto max-w-xl py-20 text-center">
            <h1 class="text-3xl font-extrabold text-slate-900">Event Not Found</h1>
            <p class="mt-2 text-slate-500">The event you are looking for has been removed or is no longer accessible.</p>
            <a href="' . e(url('index.php')) . '" class="mt-6 inline-flex rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white shadow hover:bg-slate-800">Back to all events</a>
          </div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$types = ticket_types_with_availability($pdo, $id);
$user = current_user();
$started = strtotime($event['start_at']) <= time();
$canBook = $event['status'] === 'published' && !$started && $types;
$banner = banner_url($event['banner'], (int)$event['category_id']);

// Values to re-fill the form after a failed booking attempt.
$old = $_SESSION['booking_old'] ?? [];
$errors = $_SESSION['booking_errors'] ?? [];
unset($_SESSION['booking_old'], $_SESSION['booking_errors']);

$pageTitle = $event['title'];
$activeNav = 'events';
require __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs Navigation -->
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-6">
    <nav class="flex items-center gap-2 text-xs font-medium text-slate-500">
        <a href="<?= e(url('index.php')) ?>" class="hover:text-blue-600 transition flex items-center gap-1">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            All Events
        </a>
        <span>/</span>
        <span class="text-slate-400"><?= e($event['category_name']) ?></span>
        <span>/</span>
        <span class="text-slate-800 font-semibold truncate max-w-xs"><?= e($event['title']) ?></span>
    </nav>
</div>

<!-- Hero Banner Container -->
<section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 mt-4">
    <div class="relative overflow-hidden rounded-3xl bg-slate-900 text-white shadow-2xl">
        <!-- Background Hero Image -->
        <div class="absolute inset-0 z-0">
            <img src="<?= e($banner) ?>" alt="<?= e($event['title']) ?>" class="h-full w-full object-cover opacity-40">
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-900/80 to-transparent"></div>
        </div>

        <!-- Banner Content -->
        <div class="relative z-10 p-6 sm:p-10 lg:p-14 flex flex-col justify-end min-h-[360px] sm:min-h-[420px]">
            <div class="flex flex-wrap items-center gap-2 mb-4">
                <span class="inline-flex items-center rounded-full bg-blue-600/90 backdrop-blur px-3 py-1 text-xs font-semibold text-white shadow">
                    <?= e($event['category_name']) ?>
                </span>
                <?php if ($event['status'] === 'cancelled'): ?>
                    <span class="inline-flex items-center rounded-full bg-rose-500 px-3 py-1 text-xs font-bold text-white shadow">
                        Cancelled
                    </span>
                <?php elseif ($started): ?>
                    <span class="inline-flex items-center rounded-full bg-slate-700/80 px-3 py-1 text-xs font-semibold text-slate-200">
                        Event Concluded
                    </span>
                <?php else: ?>
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/80 backdrop-blur px-3 py-1 text-xs font-semibold text-white shadow">
                        <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
                        Booking Open
                    </span>
                <?php endif; ?>
            </div>

            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white max-w-3xl leading-tight">
                <?= e($event['title']) ?>
            </h1>

            <div class="mt-6 flex flex-wrap items-center gap-4 sm:gap-8 text-sm text-slate-300 font-medium">
                <div class="flex items-center gap-2">
                    <svg class="h-5 w-5 text-sky-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span><?= e(fmt_date($event['start_at'])) ?> &middot; <?= e(fmt_time($event['start_at'])) ?> &ndash; <?= e(fmt_time($event['end_at'])) ?></span>
                </div>
                <div class="flex items-center gap-2">
                    <svg class="h-5 w-5 text-sky-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span><?= e($event['venue']) ?>, <?= e($event['city']) ?></span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Main Event Two-Column Grid -->
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10 lg:py-14">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        
        <!-- Left Content Column (7 cols) -->
        <div class="lg:col-span-7 space-y-10">
            
            <!-- About Section -->
            <section class="rounded-3xl bg-white p-7 sm:p-9 border border-slate-200/80 shadow-sm">
                <h2 class="text-2xl font-bold text-slate-900 tracking-tight">About This Event</h2>
                <div class="mt-4 text-slate-600 leading-relaxed space-y-4 whitespace-pre-line text-base">
                    <?= e($event['description']) ?>
                </div>

                <!-- Event Highlights Grid -->
                <div class="mt-8 pt-8 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex items-start gap-3 rounded-2xl bg-slate-50 p-4 border border-slate-100">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-800 shrink-0 font-bold">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                            </svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-900">Instant Digital Pass</div>
                            <div class="text-xs text-slate-500 mt-0.5">Scannable QR e-ticket sent directly to your phone.</div>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-2xl bg-slate-50 p-4 border border-slate-100">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-800 shrink-0 font-bold">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-900">Buyer Protection</div>
                            <div class="text-xs text-slate-500 mt-0.5">Cancel 36h+ before: 100% refund. 24-36h: 50%. Under 24h: no refund. Organiser cancellation: always 100%.</div>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-2xl bg-slate-50 p-4 border border-slate-100">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-800 shrink-0 font-bold">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-900">Early Gate Access</div>
                            <div class="text-xs text-slate-500 mt-0.5">Doors open 60 minutes prior to scheduled start time.</div>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-2xl bg-slate-50 p-4 border border-slate-100">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-800 shrink-0 font-bold">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                            </svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-900">ID Verification</div>
                            <div class="text-xs text-slate-500 mt-0.5">Bring matching photo ID or Student ID for special tiers.</div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Ticket Tiers Overview Card -->
            <section class="rounded-3xl bg-white p-7 sm:p-9 border border-slate-200/80 shadow-sm">
                <h3 class="text-xl font-bold text-slate-900 tracking-tight">Available Ticket Types &amp; Capacity</h3>
                <p class="text-xs text-slate-500 mt-1">Live seat availability updated in real-time.</p>

                <?php if (!$types): ?>
                    <p class="mt-4 text-sm text-slate-500">Tickets have not been released for this event yet.</p>
                <?php else: ?>
                    <div class="mt-6 space-y-4">
                        <?php foreach ($types as $t): 
                            $pct = $t['quantity'] > 0 ? min(100, round(($t['held'] / $t['quantity']) * 100)) : 0;
                            $isSoldOut = ($t['available'] === 0);
                        ?>
                            <div class="rounded-2xl border p-5 transition <?= $isSoldOut ? 'border-slate-200 bg-slate-50/70 opacity-70' : 'border-slate-200 bg-white hover:border-slate-300' ?>">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-slate-900 text-base"><?= e($t['name']) ?></span>
                                            <?php if ($isSoldOut): ?>
                                                <span class="inline-flex rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700">Sold out</span>
                                            <?php elseif ($t['available'] <= 15): ?>
                                                <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Only <?= $t['available'] ?> left</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($t['description']): ?>
                                            <p class="text-xs text-slate-500 mt-1"><?= e($t['description']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="sm:text-right shrink-0">
                                        <div class="text-lg font-black text-slate-900">
                                            <?= (float)$t['price'] == 0 ? '<span class="text-emerald-600">Free</span>' : e(money($t['price'])) ?>
                                        </div>
                                        <span class="text-[11px] text-slate-400">Max <?= (int)$t['max_per_order'] ?> per order</span>
                                    </div>
                                </div>

                                <!-- Capacity Progress Bar -->
                                <div class="mt-4 flex items-center gap-3">
                                    <div class="h-2 flex-1 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full bg-slate-900 rounded-full transition-all duration-500" style="width: <?= $pct ?>%"></div>
                                    </div>
                                    <span class="text-[11px] font-medium text-slate-500 shrink-0">
                                        <?= $t['available'] ?> of <?= $t['quantity'] ?> spots remaining
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Venue Location Card -->
            <section class="rounded-3xl bg-white p-7 sm:p-9 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-bold text-slate-900 tracking-tight">Venue &amp; Location</h3>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                        <svg class="h-3.5 w-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <?= e($event['city']) ?>
                    </span>
                </div>
                <p class="mt-2 text-sm text-slate-600 font-medium"><?= e($event['venue']) ?></p>
                <div class="mt-4 rounded-2xl bg-slate-50 p-6 text-center border border-slate-200/80">
                    <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-slate-200 text-slate-600 mb-2">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                        </svg>
                    </div>
                    <div class="text-sm font-semibold text-slate-800"><?= e($event['venue']) ?></div>
                    <div class="text-xs text-slate-500 mt-1"><?= e($event['city']) ?>, Bangladesh</div>
                    <div class="mt-3 text-[11px] text-slate-500 font-medium">Directions &amp; venue details included with your ticket e-pass.</div>
                </div>
            </section>

        </div>

        <!-- Right Column: Sticky Booking Widget (5 cols) -->
        <div class="lg:col-span-5 sticky top-28 space-y-6">
            
            <div class="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xl shadow-slate-200/50">
                <div class="flex items-center justify-between border-b border-slate-100 pb-5">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-900">Book Your Tickets</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Select tier and attendee details</p>
                    </div>
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-slate-800">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                        </svg>
                    </span>
                </div>

                <?php if ($event['status'] === 'cancelled'): ?>
                    <div class="mt-6 rounded-2xl bg-rose-50 p-5 text-sm text-rose-800 border border-rose-200">
                        <strong>Event Cancelled:</strong> This event has been called off by the organiser. All previous bookings have been refunded.
                    </div>
                <?php elseif ($started): ?>
                    <div class="mt-6 rounded-2xl bg-slate-50 p-5 text-sm text-slate-600 border border-slate-200">
                        <strong>Booking Closed:</strong> This event has already commenced.
                    </div>
                <?php elseif (!$canBook): ?>
                    <div class="mt-6 rounded-2xl bg-amber-50 p-5 text-sm text-amber-800 border border-amber-200">
                        <strong>Not Available:</strong> Tickets are currently not on sale.
                    </div>
                <?php elseif (!$user): ?>
                    <div class="mt-6 text-center space-y-4">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-800">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <h4 class="font-bold text-slate-900 text-base">Sign in to Reserve Tickets</h4>
                        <p class="text-xs text-slate-500 leading-relaxed">
                            Create an account or sign in to hold seats, apply promo codes, and download instant PDF passes.
                        </p>
                        <div class="space-y-2 pt-2">
                            <a href="<?= e(url('login.php?next=' . urlencode('event.php?id=' . $id))) ?>" 
                               class="w-full inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-slate-800 transition active:scale-[0.98]">
                                Sign In to Book
                            </a>
                            <a href="<?= e(url('register.php')) ?>" 
                               class="w-full inline-flex items-center justify-center rounded-xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-200 transition">
                                Create Free Account
                            </a>
                        </div>
                    </div>
                <?php elseif ($user['role'] === 'admin'): ?>
                    <div class="mt-6 rounded-2xl bg-slate-50 p-5 border border-slate-200 text-sm text-slate-800 space-y-3">
                        <div class="font-bold flex items-center gap-2">
                            <svg class="h-4 w-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Admin Controls</span>
                        </div>
                        <p class="text-xs text-slate-500 leading-relaxed">You are viewing this event as an Administrator. You can modify tiers or review registered attendees.</p>
                        <div class="space-y-2 pt-2">
                            <a href="<?= e(url('admin/event_form.php?id=' . $id)) ?>" class="block text-center rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white hover:bg-slate-800 transition">
                                Edit Event Details
                            </a>
                            <a href="<?= e(url('admin/ticket_types.php?event_id=' . $id)) ?>" class="block text-center rounded-xl bg-white border border-slate-300 px-4 py-2.5 text-xs font-semibold text-slate-800 hover:bg-slate-100 transition">
                                Manage Ticket Tiers
                            </a>
                            <a href="<?= e(url('admin/attendees.php?event_id=' . $id)) ?>" class="block text-center rounded-xl bg-white border border-slate-300 px-4 py-2.5 text-xs font-semibold text-slate-800 hover:bg-slate-100 transition">
                                Export Attendee Manifest (CSV)
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    
                    <?php if ($errors): ?>
                        <div class="mt-4 rounded-xl bg-rose-50 p-4 text-xs font-medium text-rose-800 border border-rose-200 space-y-1">
                            <?php foreach ($errors as $err): ?>
                                <div>&bull; <?= e($err) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url('book.php')) ?>" data-booking-form novalidate class="mt-6 space-y-5">
                        <?= csrf_field() ?>
                        <input type="hidden" name="event_id" value="<?= $id ?>">

                        <!-- Ticket Type Radio Cards -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2.5">
                                Select Ticket Type
                            </label>
                            
                            <div class="space-y-2.5">
                                <?php
                                $selectedType = (int)($old['ticket_type_id'] ?? 0);
                                if (!$selectedType) {
                                    foreach ($types as $t) {
                                        if ($t['available'] > 0) { $selectedType = (int)$t['id']; break; }
                                    }
                                }
                                foreach ($types as $t): 
                                    $isSold = ($t['available'] === 0);
                                    $isSelected = ($selectedType === (int)$t['id'] && !$isSold);
                                ?>
                                    <label class="relative flex items-center justify-between rounded-xl border p-3.5 cursor-pointer transition <?= $isSold ? 'opacity-50 cursor-not-allowed bg-slate-50 border-slate-200' : ($isSelected ? 'border-slate-900 bg-slate-50 ring-2 ring-slate-900/10' : 'border-slate-200 hover:border-slate-300 bg-white') ?>">
                                        <div class="flex items-center gap-3">
                                            <input type="radio" name="ticket_type_id" value="<?= (int)$t['id'] ?>"
                                                   data-price="<?= e($t['price']) ?>"
                                                   data-max="<?= min((int)$t['max_per_order'], $t['available']) ?>"
                                                   <?= $isSold ? 'disabled' : '' ?> 
                                                   <?= $isSelected ? 'checked' : '' ?>
                                                   class="h-4 w-4 text-slate-900 border-slate-300 focus:ring-slate-900">
                                            <div>
                                                <div class="text-sm font-bold text-slate-900"><?= e($t['name']) ?></div>
                                                <div class="text-[11px] text-slate-500">Max <?= (int)$t['max_per_order'] ?> &middot; <?= $t['available'] ?> remaining</div>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-sm font-extrabold text-slate-900">
                                                <?= (float)$t['price'] == 0 ? '<span class="text-emerald-600">Free</span>' : e(money($t['price'])) ?>
                                            </span>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Quantity Selector with Stepper -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="quantity" class="text-xs font-bold uppercase tracking-wider text-slate-700">
                                    Number of Tickets
                                </label>
                                <span class="text-[11px] text-slate-500" id="quantityLimitNote">Max per order</span>
                            </div>
                            
                            <div class="flex items-center gap-3">
                                <button type="button" id="btnQtyMinus" class="flex h-11 w-11 items-center justify-center rounded-xl border border-slate-300 bg-slate-50 font-bold text-slate-700 hover:bg-slate-100 transition">
                                    &minus;
                                </button>
                                <input type="number" id="quantity" name="quantity" min="1" max="10"
                                       value="<?= (int)($old['quantity'] ?? 1) ?>" required data-quantity
                                       class="h-11 flex-1 text-center font-bold text-slate-900 rounded-xl border-slate-300 focus:border-blue-500 focus:ring-blue-500">
                                <button type="button" id="btnQtyPlus" class="flex h-11 w-11 items-center justify-center rounded-xl border border-slate-300 bg-slate-50 font-bold text-slate-700 hover:bg-slate-100 transition">
                                    +
                                </button>
                            </div>
                        </div>

                        <!-- Dynamic Attendee Names Container -->
                        <div class="space-y-3 pt-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Attendee Information
                            </label>
                            <div class="space-y-2.5" data-attendees
                                 data-default-name="<?= e($user['name']) ?>"
                                 data-old='<?= e(json_encode(array_values($old['attendees'] ?? []))) ?>'>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Attendee 1 Full Name</label>
                                    <input type="text" name="attendees[]" value="<?= e($old['attendees'][0] ?? $user['name']) ?>" 
                                           maxlength="100" required
                                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500">
                                </div>
                            </div>
                        </div>

                        <!-- Live Subtotal Calculation Card -->
                        <div class="rounded-2xl bg-slate-50 p-4 border border-slate-200/80 flex items-center justify-between">
                            <div>
                                <span class="text-xs text-slate-500 font-medium block">Total Estimate</span>
                                <span class="text-[11px] text-slate-400">Seats held <?= (int)HOLD_MINUTES ?> min while you pay</span>
                            </div>
                            <div class="text-right">
                                <span class="text-2xl font-black text-slate-900" data-total>&mdash;</span>
                            </div>
                        </div>

                        <!-- Submit CTA Button -->
                        <button type="submit" 
                                class="w-full rounded-xl bg-slate-900 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-slate-800 transition duration-150 flex items-center justify-center gap-2 active:scale-[0.98]">
                            <span>Hold Seats &amp; Continue to Payment</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </button>

                        <div class="flex items-center gap-2 text-[11px] text-slate-500 justify-center">
                            <svg class="h-4 w-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            <span>Pay within <?= (int)HOLD_MINUTES ?> minutes or the seats are released</span>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

        </div>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
