<?php
// Payment page for an unpaid booking.
// The booking holds its seats for HOLD_MINUTES (30). If the user does not pay
// in that window the booking expires and the seats are released for others.
require __DIR__ . '/../includes/bootstrap.php';
$user = require_user();

$regId = int_param('id');
$reg = find_registration($pdo, $regId);
if (!$reg || (int)$reg['user_id'] !== (int)$user['id']) {
    flash('error', 'Booking not found.');
    redirect('user/index.php');
}

if ($reg['status'] === 'expired') {
    flash('error', 'This booking expired because it was not paid within ' . HOLD_MINUTES . ' minutes. The seats were released - please book again.');
    redirect('event.php?id=' . $reg['event_id']);
}
if ($reg['status'] !== 'pending_payment') {
    redirect('user/booking.php?id=' . $reg['id']);
}

$cardErrors = [];
$old = ['cardholder' => '', 'card_number' => '', 'expiry' => ''];

if (is_post()) {
    verify_csrf();
    if (!check_rate_limit('checkout_attempt', 10, 600)) {
        flash('error', 'Too many payment attempts. Please wait a few minutes and try again.');
        redirect('user/checkout.php?id=' . $reg['id']);
    }

    [$cardErrors, $card] = validate_card($_POST);
    $old = [
        'cardholder'  => trim((string)($_POST['cardholder'] ?? '')),
        'card_number' => trim((string)($_POST['card_number'] ?? '')),
        'expiry'      => trim((string)($_POST['expiry'] ?? '')),
    ];

    if (!$cardErrors) {
        $result = pay_registration($pdo, (int)$reg['id'], $card);
        if ($result['ok']) {
            flash('success', $result['message']);
            redirect('user/booking.php?id=' . $reg['id']);
        }
        flash('error', $result['message']);
        redirect($result['expired'] ? 'event.php?id=' . $reg['event_id'] : 'user/checkout.php?id=' . $reg['id']);
    }
}

$secondsLeft = hold_seconds_left($reg);
$expiresAt   = hold_expires_at($reg);
$policy      = refund_policy($reg['start_at']);
$attempts    = array_filter(registration_payments($pdo, (int)$reg['id']), fn($p) => $p['status'] === 'failed');

$pageTitle = 'Pay for booking ' . $reg['booking_ref'];
$activeNav = 'my-bookings';
require __DIR__ . '/../includes/header.php';

$inputClass = 'mt-1 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
?>

<div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 py-8">

    <div class="mb-6">
        <a href="<?= e(url('user/booking.php?id=' . $reg['id'])) ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-blue-600 transition">
            &larr; Booking details
        </a>
    </div>

    <!-- Hold countdown -->
    <div class="mb-8 rounded-2xl border border-amber-200 bg-amber-50 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="text-sm text-amber-900">
            <strong>Your seats are on hold.</strong>
            Complete payment within <?= (int)HOLD_MINUTES ?> minutes of booking (before <?= e(fmt_time($expiresAt)) ?>).
            If you don't pay in time the booking expires and the seats go back on sale.
        </div>
        <div class="text-right shrink-0">
            <span class="block text-[11px] font-semibold uppercase tracking-wider text-amber-700">Time left to pay</span>
            <span class="font-mono text-2xl font-black text-amber-900" data-countdown="<?= (int)$secondsLeft ?>">
                <?= sprintf('%02d:%02d', intdiv($secondsLeft, 60), $secondsLeft % 60) ?>
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- Card form -->
        <section class="lg:col-span-7 rounded-3xl bg-white p-7 sm:p-9 border border-slate-200 shadow-sm">
            <h1 class="text-2xl font-extrabold text-slate-900">Payment</h1>
            <p class="text-xs text-slate-500 mt-1">Simulated card gateway - no real money is charged.</p>

            <?php if ($attempts): ?>
                <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800">
                    <?= count($attempts) ?> earlier payment attempt(s) failed. Last reason: <?= e(end($attempts)['failure_reason'] ?? 'declined') ?>.
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('user/checkout.php?id=' . $reg['id'])) ?>" class="mt-6 space-y-4" data-card-form>
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$reg['id'] ?>">

                <div>
                    <label for="cardholder" class="text-xs font-bold uppercase tracking-wider text-slate-500">Name on card</label>
                    <input id="cardholder" name="cardholder" required maxlength="100" autocomplete="cc-name"
                           value="<?= e($old['cardholder']) ?>" class="<?= $inputClass ?>">
                    <?php if (isset($cardErrors['cardholder'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($cardErrors['cardholder']) ?></p><?php endif; ?>
                </div>

                <div>
                    <label for="card_number" class="text-xs font-bold uppercase tracking-wider text-slate-500">Card number</label>
                    <input id="card_number" name="card_number" required inputmode="numeric" maxlength="23" autocomplete="cc-number"
                           placeholder="4242 4242 4242 4242" value="<?= e($old['card_number']) ?>" class="<?= $inputClass ?> font-mono">
                    <?php if (isset($cardErrors['card_number'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($cardErrors['card_number']) ?></p><?php endif; ?>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="expiry" class="text-xs font-bold uppercase tracking-wider text-slate-500">Expiry (MM/YY)</label>
                        <input id="expiry" name="expiry" required maxlength="7" placeholder="12/28" autocomplete="cc-exp"
                               value="<?= e($old['expiry']) ?>" class="<?= $inputClass ?> font-mono">
                        <?php if (isset($cardErrors['expiry'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($cardErrors['expiry']) ?></p><?php endif; ?>
                    </div>
                    <div>
                        <label for="cvv" class="text-xs font-bold uppercase tracking-wider text-slate-500">CVV</label>
                        <input id="cvv" name="cvv" required inputmode="numeric" maxlength="4" autocomplete="cc-csc"
                               placeholder="123" class="<?= $inputClass ?> font-mono">
                        <?php if (isset($cardErrors['cvv'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($cardErrors['cvv']) ?></p><?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="w-full rounded-xl bg-slate-900 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-slate-800 transition active:scale-[0.98]">
                    Pay <?= e(money($reg['total_amount'])) ?> &amp; Confirm Booking
                </button>

                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-[11px] text-slate-500 leading-relaxed">
                    <strong class="text-slate-700">Test cards:</strong>
                    4242 4242 4242 4242 (Visa, approved) &middot; 5555 5555 5555 4444 (Mastercard, approved) &middot;
                    4000 0000 0000 0002 (declined) &middot; 4000 0000 0000 9995 (insufficient funds).
                    Use any future expiry and any 3-digit CVV. The CVV is never stored.
                </div>
            </form>

            <form method="post" action="<?= e(url('user/cancel.php')) ?>" class="mt-4 text-center"
                  data-confirm="Cancel booking <?= e($reg['booking_ref']) ?> and release the seats? No payment has been taken.">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$reg['id'] ?>">
                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Cancel this booking instead</button>
            </form>
        </section>

        <!-- Order summary + refund policy -->
        <div class="lg:col-span-5 space-y-6">
            <section class="rounded-3xl bg-white p-7 border border-slate-200 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900 border-b border-slate-100 pb-4">Order Summary</h2>
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Event</dt><dd class="font-semibold text-slate-900 text-right"><?= e($reg['event_title']) ?></dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Starts</dt><dd class="text-slate-800 text-right"><?= e(fmt_datetime($reg['start_at'])) ?></dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Booking ref</dt><dd class="font-mono font-bold text-slate-900"><?= e($reg['booking_ref']) ?></dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Tickets</dt><dd class="text-slate-800"><?= (int)$reg['quantity'] ?> &times; <?= e($reg['ticket_type_name']) ?> @ <?= e(money($reg['unit_price'])) ?></dd></div>
                    <div class="flex justify-between gap-4 border-t border-slate-100 pt-3"><dt class="font-bold text-slate-900">Total to pay</dt><dd class="text-xl font-black text-slate-900"><?= e(money($reg['total_amount'])) ?></dd></div>
                </dl>
            </section>

            <?php require __DIR__ . '/../includes/refund_policy_card.php'; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
