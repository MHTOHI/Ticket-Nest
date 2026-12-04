<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$reg = find_registration($pdo, int_param('id'));
if (!$reg) {
    http_response_code(404);
    exit('Booking not found.');
}
$tickets   = registration_tickets($pdo, (int)$reg['id']);
$payments  = registration_payments($pdo, (int)$reg['id']);
$showCodes = true;
$closed    = !in_array($reg['status'], ACTIVE_STATUSES, true);

$pageTitle = 'Booking ' . $reg['booking_ref'];
$activeNav = 'admin-bookings';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Breadcrumbs -->
    <div class="mb-6">
        <a href="<?= e(url('admin/bookings.php')) ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Bookings List
        </a>
    </div>

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-8 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Booking Inspection</span>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Order #<?= e($reg['booking_ref']) ?></h1>
            <p class="text-xs text-slate-500 mt-1">Booked by <?= e($reg['user_name']) ?> (<?= e($reg['user_email']) ?>)</p>
        </div>

        <div class="flex items-center gap-3">
            <?php if ($reg['status'] === 'confirmed'): ?>
                <a href="<?= e(url('user/ticket_pdf.php?id=' . $reg['id'])) ?>" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white shadow hover:bg-indigo-700 transition flex items-center gap-2">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Download PDF Passes</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Admin Action Card Panel -->
    <section class="mb-8 rounded-3xl bg-white p-7 border border-slate-200 shadow-sm">
        <h2 class="text-lg font-bold text-slate-900 border-b border-slate-100 pb-3 mb-6">Administrative Actions</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if ($reg['status'] === 'pending_approval'): ?>
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5 flex flex-col justify-between">
                    <div>
                        <h4 class="font-bold text-emerald-950 text-sm">Approve Ticket Order</h4>
                        <p class="text-xs text-emerald-700 mt-1 leading-relaxed">Payment is verified. Approving releases official scannable QR passes to the attendee.</p>
                    </div>
                    <form method="post" action="<?= e(url('admin/booking_action.php')) ?>" class="mt-4">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$reg['id'] ?>">
                        <input type="hidden" name="action" value="approve">
                        <button class="w-full rounded-xl bg-emerald-600 py-2.5 text-xs font-bold text-white hover:bg-emerald-700 shadow-sm transition" type="submit">
                            Approve Order &amp; Generate Tickets
                        </button>
                    </form>
                </div>

                <div class="rounded-2xl border border-rose-200 bg-rose-50/50 p-5 flex flex-col justify-between">
                    <div>
                        <h4 class="font-bold text-rose-950 text-sm">Reject &amp; Refund</h4>
                        <p class="text-xs text-rose-700 mt-1 leading-relaxed">Declines this booking and returns a full refund to the customer's card.</p>
                    </div>
                    <form method="post" action="<?= e(url('admin/booking_action.php')) ?>" class="mt-4 space-y-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$reg['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <input id="reject_note" name="note" required minlength="3" maxlength="255" placeholder="Reason (e.g. Duplicate booking)"
                               class="w-full rounded-xl border border-rose-300 px-3 py-2 text-xs text-slate-900 bg-white">
                        <button class="w-full rounded-xl bg-rose-600 py-2.5 text-xs font-bold text-white hover:bg-rose-700 shadow-sm transition" type="submit">
                            Reject &amp; Refund
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if (in_array($reg['status'], ['pending_payment', 'confirmed'], true)): ?>
                <div class="rounded-2xl border border-amber-200 bg-amber-50/50 p-5 flex flex-col justify-between">
                    <div>
                        <h4 class="font-bold text-amber-950 text-sm">Cancel Booking</h4>
                        <p class="text-xs text-amber-700 mt-1 leading-relaxed">Releases the seats back to available capacity<?= $reg['status'] === 'confirmed' && $reg['total_amount'] > 0 ? ' and gives the customer a full 100% refund (organiser cancellation)' : '' ?>. Customer self-cancellations follow the 36h / 24h refund policy instead.</p>
                    </div>
                    <form method="post" action="<?= e(url('admin/booking_action.php')) ?>" class="mt-4 space-y-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$reg['id'] ?>">
                        <input type="hidden" name="action" value="cancel">
                        <input id="cancel_note" name="note" required minlength="3" maxlength="255" placeholder="Cancellation reason"
                               class="w-full rounded-xl border border-amber-300 px-3 py-2 text-xs text-slate-900 bg-white">
                        <button class="w-full rounded-xl bg-amber-600 py-2.5 text-xs font-bold text-white hover:bg-amber-700 shadow-sm transition" type="submit">
                            Cancel<?= $reg['status'] === 'confirmed' && $reg['total_amount'] > 0 ? ' &amp; Refund' : '' ?>
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($closed): ?>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 flex flex-col justify-between">
                    <div>
                        <h4 class="font-bold text-slate-900 text-sm">Purge Record</h4>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">This order is already concluded. You can permanently delete this database row.</p>
                    </div>
                    <form method="post" action="<?= e(url('admin/booking_action.php')) ?>" data-confirm="Permanently delete this booking record and its payments?" class="mt-4">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$reg['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <button class="w-full rounded-xl bg-slate-200 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-300 transition" type="submit">
                            Delete Record Permanently
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php require __DIR__ . '/../includes/booking_detail.php'; ?>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
