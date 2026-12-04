<?php
// Attendee list of one event, with CSV export.
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$eventId = int_param('event_id');
$stmt = $pdo->prepare('SELECT * FROM events WHERE id = ?');
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) {
    http_response_code(404);
    exit('Event not found.');
}

$stmt = $pdo->prepare(
    "SELECT t.ticket_code, t.attendee_name, t.status, t.checked_in_at,
            r.booking_ref, r.id AS registration_id, tt.name AS ticket_type_name, u.name AS booked_by, u.email
     FROM tickets t
     JOIN registrations r ON r.id = t.registration_id
     JOIN ticket_types tt ON tt.id = r.ticket_type_id
     JOIN users u ON u.id = r.user_id
     WHERE r.event_id = ? AND r.status = 'confirmed'
     ORDER BY t.attendee_name"
);
$stmt->execute([$eventId]);
$attendees = $stmt->fetchAll();
$checkedIn = count(array_filter($attendees, fn($a) => $a['status'] === 'used'));

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendees-event-' . $eventId . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Attendee', 'Ticket code', 'Ticket type', 'Booking ref', 'Booked by', 'Email', 'Status', 'Checked in at']);
    foreach ($attendees as $a) {
        fputcsv($out, [
            sanitize_csv_cell($a['attendee_name']),
            sanitize_csv_cell($a['ticket_code']),
            sanitize_csv_cell($a['ticket_type_name']),
            sanitize_csv_cell($a['booking_ref']),
            sanitize_csv_cell($a['booked_by']),
            sanitize_csv_cell($a['email']),
            sanitize_csv_cell($a['status']),
            sanitize_csv_cell($a['checked_in_at'])
        ]);
    }
    exit;
}

$pageTitle = 'Attendees - ' . $event['title'];
$activeNav = 'admin-events';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Breadcrumbs -->
    <div class="mb-6">
        <a href="<?= e(url('admin/events.php')) ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Events
        </a>
    </div>

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-8 mb-8">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Roster &amp; Gate Verification</span>
            </div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1"><?= e($event['title']) ?> &mdash; Attendees</h1>
            <p class="text-xs text-slate-500 mt-1"><?= e(fmt_datetime($event['start_at'])) ?> &middot; <strong><?= $checkedIn ?> of <?= count($attendees) ?></strong> checked in at gate</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="?event_id=<?= $eventId ?>&export=csv" class="rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white shadow hover:bg-slate-800 transition flex items-center gap-2">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Export CSV Manifest</span>
            </a>
            <a href="<?= e(url('admin/checkin.php')) ?>" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white shadow hover:bg-indigo-700 transition">
                Gate Scanner
            </a>
        </div>
    </div>

    <!-- Attendees Table -->
    <div class="overflow-hidden rounded-3xl bg-white border border-slate-200 shadow-sm">
        <?php if (!$attendees): ?>
            <div class="p-12 text-center text-slate-500 text-xs">
                No confirmed attendees for this event yet.
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4">Attendee</th>
                            <th class="px-6 py-4">Ticket Code</th>
                            <th class="px-6 py-4">Tier</th>
                            <th class="px-6 py-4">Order Ref</th>
                            <th class="px-6 py-4">Purchaser</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Checked In</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($attendees as $a): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-bold text-slate-900 text-sm">
                                    <?= e($a['attendee_name']) ?>
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-indigo-600">
                                    <code><?= e($a['ticket_code']) ?></code>
                                </td>
                                <td class="px-6 py-4 font-medium text-slate-700">
                                    <?= e($a['ticket_type_name']) ?>
                                </td>
                                <td class="px-6 py-4 font-mono">
                                    <a href="<?= e(url('admin/booking.php?id=' . $a['registration_id'])) ?>" class="text-indigo-600 hover:underline">
                                        <?= e($a['booking_ref']) ?>
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="block text-slate-800 font-semibold"><?= e($a['booked_by']) ?></span>
                                    <span class="text-slate-400 text-[11px]"><?= e($a['email']) ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <?= status_badge($a['status']) ?>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <?php if ($a['checked_in_at']): ?>
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                                            <?= e(fmt_datetime($a['checked_in_at'])) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-slate-400 italic text-[11px]">Not yet checked in</span>
                                    <?php endif; ?>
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
