<?php
// Renders booking details. Expects $reg, $tickets, $payments, and optional $showCodes.
$showCodes = $showCodes ?? ($reg['status'] === 'confirmed');
$isPaidBooking = (float)$reg['total_amount'] > 0;
$timeline = [
    ['Order Created', $reg['created_at'], true],
];
foreach ($payments as $p) {
    if ($p['method'] === 'free') {
        $timeline[] = ['Free Registration Confirmed', $p['created_at'], true];
    } else {
        $timeline[] = [$p['status'] === 'failed' ? 'Payment Failed (' . $p['failure_reason'] . ')' : 'Payment Received (' . money($p['amount']) . ', ' . $p['transaction_ref'] . ')', $p['created_at'], $p['status'] !== 'failed'];
        if ($p['refunded_at']) {
            $refundAmt = $p['refund_amount'] ?? $p['amount'];
            $refundPct = $p['refund_percent'] ?? 100;
            $timeline[] = ['Refund Processed (' . money($refundAmt) . ' - ' . (int)$refundPct . '%)', $p['refunded_at'], true];
        }
    }
}
if ($reg['decided_at']) {
    $timeline[] = [status_label($reg['status']) . ($reg['admin_note'] ? ' - ' . $reg['admin_note'] : ''), $reg['decided_at'], $reg['status'] === 'confirmed'];
}
usort($timeline, fn($a, $b) => strcmp($a[1], $b[1]));
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    
    <!-- Main Left Column (7 cols) -->
    <div class="lg:col-span-7 space-y-8">
        
        <!-- Booking Overview Card -->
        <section class="rounded-3xl bg-white p-7 sm:p-9 border border-slate-200 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Event Details</span>
                    <h2 class="text-2xl font-extrabold text-slate-900 mt-1"><?= e($reg['event_title']) ?></h2>
                    <p class="text-xs text-slate-500 mt-1.5 flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span><?= e(fmt_date($reg['start_at'])) ?> &middot; <?= e(fmt_time($reg['start_at'])) ?> &ndash; <?= e(fmt_time($reg['end_at'])) ?></span>
                    </p>
                </div>
                <div>
                    <?= status_badge($reg['status']) ?>
                </div>
            </div>

            <!-- Metadata List -->
            <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-xs">
                <div>
                    <dt class="font-bold uppercase tracking-wider text-slate-400">Booking Reference</dt>
                    <dd class="mt-1 font-mono font-bold text-slate-900 text-sm bg-slate-50 p-2 rounded-lg border border-slate-100"><?= e($reg['booking_ref']) ?></dd>
                </div>
                <div>
                    <dt class="font-bold uppercase tracking-wider text-slate-400">Location</dt>
                    <dd class="mt-1 font-medium text-slate-800 text-sm"><?= e($reg['venue']) ?>, <?= e($reg['city']) ?></dd>
                </div>
                <div>
                    <dt class="font-bold uppercase tracking-wider text-slate-400">Tier &amp; Quantity</dt>
                    <dd class="mt-1 font-medium text-slate-800 text-sm"><?= (int)$reg['quantity'] ?> &times; <?= e($reg['ticket_type_name']) ?> (@ <?= e(money($reg['unit_price'])) ?>)</dd>
                </div>
                <div>
                    <dt class="font-bold uppercase tracking-wider text-slate-400">Total Admission Value</dt>
                    <dd class="mt-1 font-extrabold text-blue-600 text-base">
                        <?= e(money($reg['total_amount'])) ?>
                        <?php if (!empty($reg['discount_amount']) && (float)$reg['discount_amount'] > 0): ?>
                            <span class="text-xs font-semibold text-emerald-600 ml-1">(Saved <?= e(money($reg['discount_amount'])) ?>)</span>
                        <?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt class="font-bold uppercase tracking-wider text-slate-400">Booked By</dt>
                    <dd class="mt-1 font-medium text-slate-800 text-sm"><?= e($reg['user_name']) ?> &lt;<?= e($reg['user_email']) ?>&gt;</dd>
                </div>
                <div>
                    <dt class="font-bold uppercase tracking-wider text-slate-400">Booking Type</dt>
                    <dd class="mt-1 font-medium text-slate-800 text-sm flex items-center gap-1.5">
                        <span class="inline-block h-2 w-2 rounded-full <?= $isPaidBooking ? 'bg-blue-500' : 'bg-emerald-500' ?>"></span>
                        <span><?= $isPaidBooking ? 'Paid booking (' . (int)HOLD_MINUTES . '-minute payment window)' : 'Free registration' ?></span>
                    </dd>
                </div>
                <?php if ($reg['admin_note']): ?>
                    <div class="sm:col-span-2">
                        <dt class="font-bold uppercase tracking-wider text-slate-400">Organiser Note</dt>
                        <dd class="mt-1 text-slate-700 bg-amber-50 p-3 rounded-xl border border-amber-200 text-sm"><?= e($reg['admin_note']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </section>

        <!-- Ticket Passes Card -->
        <section class="rounded-3xl bg-white p-7 sm:p-9 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 pb-5">
                <div>
                    <h3 class="text-xl font-bold text-slate-900 tracking-tight">Attendee Passes</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Individual entry permits for this booking</p>
                </div>
                <?php if ($reg['status'] === 'confirmed'): ?>
                    <a href="<?= e(url('user/ticket_pdf.php?id=' . $reg['id'])) ?>" class="inline-flex items-center gap-1.5 rounded-xl bg-blue-50 px-3.5 py-1.5 text-xs font-bold text-blue-700 border border-blue-200 hover:bg-blue-100 transition">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Download All PDF</span>
                    </a>
                <?php endif; ?>
            </div>

            <div class="mt-6 space-y-4">
                <?php foreach ($tickets as $i => $t): 
                    $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=' . urlencode($t['ticket_code']);
                ?>
                    <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-700 font-bold text-sm shrink-0">
                                #<?= $i + 1 ?>
                            </div>
                            <div>
                                <div class="font-bold text-slate-900 text-base"><?= e($t['attendee_name']) ?></div>
                                <div class="text-xs text-slate-500 mt-0.5"><?= e($reg['ticket_type_name']) ?></div>
                                <div class="mt-2 flex items-center gap-2">
                                    <?php if ($showCodes): ?>
                                        <code class="rounded bg-slate-100 px-2 py-1 text-xs font-mono font-bold text-blue-700 border border-slate-200">
                                            <?= e($t['ticket_code']) ?>
                                        </code>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400 italic"><?= $reg['status'] === 'pending_payment' ? 'Code released after payment' : 'Code not available' ?></span>
                                    <?php endif; ?>
                                    <?= status_badge($t['status']) ?>
                                </div>
                            </div>
                        </div>

                        <!-- Scannable QR Code Thumbnail if Confirmed -->
                        <?php if ($showCodes): ?>
                            <div class="flex items-center gap-3 shrink-0 sm:border-l sm:border-slate-100 sm:pl-5">
                                <img src="<?= e($qrUrl) ?>" alt="Scannable QR Code" class="h-16 w-16 rounded-lg border border-slate-200 p-1 bg-white shadow-sm" loading="lazy">
                                <div class="text-[11px] text-slate-400 leading-tight">
                                    <span class="block font-semibold text-slate-600">Scan at Gate</span>
                                    <span>Pass #<?= $i + 1 ?></span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

    </div>

    <!-- Right Sidebar (5 cols): Gate Verification & Timeline -->
    <div class="lg:col-span-5 space-y-8">
        
        <!-- Gate Check-in Information -->
        <section class="rounded-3xl bg-white p-7 border border-slate-200 shadow-sm">
            <h3 class="text-lg font-bold text-slate-900 border-b border-slate-100 pb-4">Gate Check-in Information</h3>
            
            <div class="mt-5 space-y-4 text-xs">
                <?php if ($reg['status'] === 'confirmed'): ?>
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 space-y-2">
                    <div class="flex items-center justify-between font-bold text-emerald-900">
                        <span class="flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Admission Confirmed
                        </span>
                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold uppercase text-emerald-800">Verified</span>
                    </div>
                    <p class="text-emerald-800 text-[11px] leading-relaxed">
                        Your attendee passes have been minted and verified. Present the digital QR pass or printed PDF at the venue gate scanner for entry.
                    </p>
                </div>
                <?php else: ?>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-[11px] text-slate-600 leading-relaxed">
                    Passes are not valid for entry while this booking is <?= e(strtolower(status_label($reg['status']))) ?>.
                </div>
                <?php endif; ?>

                <div class="space-y-2.5 pt-2 border-t border-slate-100">
                    <div class="flex items-center justify-between text-slate-500">
                        <span>Check-in Method</span>
                        <span class="font-semibold text-slate-800">Digital QR / Printed PDF</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-500">
                        <span>Admission Type</span>
                        <span class="font-semibold text-slate-800"><?= $isPaidBooking ? 'Paid by card' : 'Free ticket' ?></span>
                    </div>
                    <div class="flex items-center justify-between text-slate-500">
                        <span>Total Reserved Value</span>
                        <span class="font-extrabold text-slate-900"><?= e(money($reg['total_amount'])) ?></span>
                    </div>
                    <div class="flex items-center justify-between text-slate-400 text-[11px]">
                        <span>Issued On</span>
                        <span><?= e(fmt_datetime($reg['created_at'])) ?></span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Payment & Refund Transactions -->
        <section class="rounded-3xl bg-white p-7 border border-slate-200 shadow-sm">
            <h3 class="text-lg font-bold text-slate-900 border-b border-slate-100 pb-4">Payment &amp; Refund Transactions</h3>
            <?php if (!$payments): ?>
                <p class="mt-4 text-xs text-slate-500">
                    <?= $reg['status'] === 'pending_payment' ? 'No payment yet. Pay within ' . (int)HOLD_MINUTES . ' minutes of booking to keep your seats.' : 'No payment was recorded for this booking.' ?>
                </p>
            <?php endif; ?>
            <div class="mt-4 space-y-3">
                <?php foreach ($payments as $p):
                    $hasRefundInfo = $p['refund_percent'] !== null || $p['status'] === 'refunded';
                    $pRefundPct = $p['refund_percent'] !== null ? (int)$p['refund_percent'] : 100;
                    $pRefundAmt = $p['refund_amount'] !== null ? (float)$p['refund_amount'] : (float)$p['amount'];
                ?>
                    <div class="rounded-2xl border border-slate-200 p-4 text-xs space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-slate-900"><?= e($p['transaction_ref']) ?></span>
                            <?= status_badge($p['status']) ?>
                        </div>
                        <div class="flex justify-between text-slate-500">
                            <span><?= $p['method'] === 'free' ? 'Free ticket' : e(($p['card_brand'] ?? 'Card') . ' **** ' . ($p['card_last4'] ?? '')) ?></span>
                            <span class="font-bold text-slate-900"><?= e(money($p['amount'])) ?></span>
                        </div>
                        <div class="flex justify-between text-slate-400 text-[11px]">
                            <span>Paid on</span><span><?= e(fmt_datetime($p['created_at'])) ?></span>
                        </div>
                        <?php if ($p['status'] === 'failed'): ?>
                            <div class="text-rose-600"><?= e($p['failure_reason'] ?? 'Declined') ?></div>
                        <?php endif; ?>
                        <?php if ($hasRefundInfo): ?>
                            <div class="mt-2 rounded-xl <?= $pRefundPct > 0 ? 'bg-emerald-50 border-emerald-200' : 'bg-rose-50 border-rose-200' ?> border p-2.5 space-y-1">
                                <div class="flex justify-between font-semibold <?= $pRefundPct > 0 ? 'text-emerald-800' : 'text-rose-800' ?>">
                                    <span>Refund (<?= $pRefundPct ?>%)</span>
                                    <span><?= e(money($pRefundAmt)) ?></span>
                                </div>
                                <div class="flex justify-between text-slate-500">
                                    <span>Kept (cancellation charge)</span>
                                    <span><?= e(money((float)$p['amount'] - $pRefundAmt)) ?></span>
                                </div>
                                <?php if ($p['refund_ref']): ?>
                                    <div class="flex justify-between text-slate-400 text-[11px]">
                                        <span><?= e($p['refund_ref']) ?></span><span><?= e(fmt_datetime($p['refunded_at'])) ?></span>
                                    </div>
                                <?php else: ?>
                                    <div class="text-[11px] text-rose-700">Cancelled less than <?= (int)REFUND_HALF_HOURS ?> hours before the event - no refund.</div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if ($isPaidBooking && in_array($reg['status'], ['pending_payment', 'confirmed'], true)): ?>
            <?php require __DIR__ . '/refund_policy_card.php'; ?>
        <?php endif; ?>

        <!-- Order Timeline -->
        <section class="rounded-3xl bg-white p-7 border border-slate-200 shadow-sm">
            <h3 class="text-lg font-bold text-slate-900 border-b border-slate-100 pb-4">Order History &amp; Status</h3>
            
            <ol class="mt-6 relative border-l border-slate-200 ml-3 space-y-6">
                <?php foreach ($timeline as [$label, $at, $good]): ?>
                    <li class="ml-6">
                        <span class="absolute -left-2 flex h-4 w-4 items-center justify-center rounded-full <?= $good ? 'bg-blue-600 ring-4 ring-blue-100' : 'bg-rose-500 ring-4 ring-rose-100' ?>">
                            <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                        </span>
                        <h4 class="text-xs font-bold text-slate-900"><?= e($label) ?></h4>
                        <time class="block text-[11px] text-slate-400 mt-0.5"><?= e(fmt_datetime($at)) ?></time>
                    </li>
                <?php endforeach; ?>
                <?php if ($reg['status'] === 'pending_approval'): ?>
                    <li class="ml-6">
                        <span class="absolute -left-2 flex h-4 w-4 items-center justify-center rounded-full bg-amber-500 ring-4 ring-amber-100 animate-pulse">
                            <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                        </span>
                        <h4 class="text-xs font-bold text-amber-700">Awaiting Organiser Approval</h4>
                        <span class="block text-[11px] text-slate-400 mt-0.5">Tickets will be validated shortly.</span>
                    </li>
                <?php endif; ?>
            </ol>
        </section>

    </div>

</div>
