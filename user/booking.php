<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_user();

$reg = find_registration($pdo, int_param('id'));
if (!$reg || (int)$reg['user_id'] !== (int)$user['id']) { // users only see their own bookings
    http_response_code(404);
    exit('Booking not found.');
}
$tickets  = registration_tickets($pdo, (int)$reg['id']);
$payments = registration_payments($pdo, (int)$reg['id']);
$canCancel = in_array($reg['status'], ACTIVE_STATUSES, true) && strtotime($reg['start_at']) > time();
$policy = refund_policy($reg['start_at']);
$paidPayment = successful_card_payment($pdo, (int)$reg['id']);
if ($reg['status'] === 'confirmed' && $paidPayment) {
    $refundNow = refund_amount_for((float)$paidPayment['amount'], $policy['percent']);
    $cancelConfirm = 'Cancel booking ' . $reg['booking_ref'] . '? Refund policy: ' . $policy['label']
        . ' - you will get back ' . money($refundNow) . ' of ' . money($paidPayment['amount']) . '.';
} else {
    $cancelConfirm = 'Cancel booking ' . $reg['booking_ref'] . ' and release the seats?';
}

$pageTitle = 'Booking ' . $reg['booking_ref'];
$activeNav = 'my-bookings';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- Breadcrumbs -->
    <div class="mb-6">
        <a href="<?= e(url('user/index.php')) ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-blue-600 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to My Bookings
        </a>
    </div>

    <!-- Booking Header Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-8 mb-8">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Booking Summary</span>
                <span class="font-mono text-xs font-bold text-slate-500">&middot; <?= e($reg['booking_ref']) ?></span>
            </div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1"><?= e($reg['event_title']) ?></h1>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <?php if ($reg['status'] === 'pending_payment'): ?>
                <a href="<?= e(url('user/checkout.php?id=' . $reg['id'])) ?>"
                   class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-blue-700 transition">
                    Pay <?= e(money($reg['total_amount'])) ?> Now
                </a>
            <?php endif; ?>
            <?php if ($reg['status'] === 'confirmed'): ?>
                <a href="<?= e(url('user/ticket_pdf.php?id=' . $reg['id'])) ?>" 
                   class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-slate-800 transition active:scale-[0.98]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Download PDF Passes</span>
                </a>
            <?php endif; ?>

            <?php if ($canCancel): ?>
                <form method="post" action="<?= e(url('user/cancel.php')) ?>"
                      data-confirm="<?= e($cancelConfirm) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$reg['id'] ?>">
                    <button class="inline-flex items-center rounded-xl bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-700 border border-rose-200 hover:bg-rose-100 transition" type="submit">
                        Cancel Booking
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Status Alerts -->
    <?php if ($reg['status'] === 'pending_payment'):
        $left = hold_seconds_left($reg); ?>
        <div class="mb-8 rounded-2xl bg-amber-50 p-5 text-sm text-amber-900 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <strong>Awaiting payment:</strong> your seats are held until <?= e(fmt_time(hold_expires_at($reg))) ?>.
                If the booking is not paid within <?= (int)HOLD_MINUTES ?> minutes it expires and the seats are released.
            </div>
            <span class="font-mono text-xl font-black" data-countdown="<?= (int)$left ?>"><?= sprintf('%02d:%02d', intdiv($left, 60), $left % 60) ?></span>
        </div>
    <?php elseif ($reg['status'] === 'expired'): ?>
        <div class="mb-8 rounded-2xl bg-slate-50 p-5 text-sm text-slate-700 border border-slate-200">
            <strong>Booking Expired:</strong> payment was not completed within <?= (int)HOLD_MINUTES ?> minutes, so the seats were released for others.
            <a class="font-semibold text-blue-600 hover:underline" href="<?= e(url('event.php?id=' . $reg['event_id'])) ?>">Book again</a>
        </div>
    <?php endif; ?>
    <?php if ($reg['status'] === 'cancelled'): ?>
        <div class="mb-8 rounded-2xl bg-rose-50 p-5 text-sm text-rose-800 border border-rose-200 flex items-center gap-3">
            <svg class="h-5 w-5 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <strong>Booking Cancelled:</strong> This reservation has been cancelled. Any issued passes are now void.
            </div>
        </div>
    <?php endif; ?>

    <?php require __DIR__ . '/../includes/booking_detail.php'; ?>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
