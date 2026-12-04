<?php
// Cancellation & refund policy card. Expects $reg (a booking from find_registration()).
// Shows the three refund tiers with the exact deadlines for this event and
// highlights the tier that would apply if the booking were cancelled right now.
$policy = $policy ?? refund_policy($reg['start_at']);
$paidAmount = (float)$reg['total_amount'];
$eventStarted = strtotime($reg['start_at']) <= time();
$tiers = [
    ['full', 'Full refund (100%)', 'Cancel ' . REFUND_FULL_HOURS . '+ hours before the event', 'Until ' . fmt_datetime($policy['full_until']), 100],
    ['half', 'Half refund (' . REFUND_HALF_PERCENT . '%)', 'Cancel ' . REFUND_HALF_HOURS . '-' . REFUND_FULL_HOURS . ' hours before the event', fmt_datetime($policy['full_until']) . ' - ' . fmt_datetime($policy['half_until']), REFUND_HALF_PERCENT],
    ['none', 'No refund (0%)', 'Cancel less than ' . REFUND_HALF_HOURS . ' hours before the event', 'From ' . fmt_datetime($policy['half_until']), 0],
];
?>
<section class="rounded-3xl bg-white p-7 border border-slate-200 shadow-sm">
    <h3 class="text-lg font-bold text-slate-900 border-b border-slate-100 pb-4">Cancellation &amp; Refund Policy</h3>
    <ul class="mt-4 space-y-2.5 text-xs">
        <?php foreach ($tiers as [$key, $title, $rule, $window, $pct]):
            $current = !$eventStarted && $policy['tier'] === $key; ?>
            <li class="rounded-xl border p-3 <?= $current ? 'border-blue-300 bg-blue-50' : 'border-slate-200 bg-white' ?>">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-slate-900"><?= e($title) ?></span>
                    <?php if ($current): ?>
                        <span class="rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-bold uppercase text-white">Applies now</span>
                    <?php endif; ?>
                </div>
                <div class="text-slate-500 mt-0.5"><?= e($rule) ?></div>
                <div class="text-slate-400 text-[11px] mt-0.5"><?= e($window) ?></div>
                <?php if ($paidAmount > 0): ?>
                    <div class="mt-1 font-semibold text-slate-700">You get back: <?= e(money(refund_amount_for($paidAmount, $pct))) ?></div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="mt-4 text-[11px] text-slate-400 leading-relaxed">
        Times are counted back from the event start (<?= e(fmt_datetime($reg['start_at'])) ?>).
        If the organiser cancels the event or your booking, you always get a 100% refund.
    </p>
</section>
