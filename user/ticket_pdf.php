<?php
// Downloads the tickets of a confirmed booking as a PDF (one ticket per page).
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/pdf.php';
$user = require_login();

$reg = find_registration($pdo, int_param('id'));
if (!$reg || ((int)$reg['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin')) {
    http_response_code(404);
    exit('Booking not found.');
}
if ($reg['status'] !== 'confirmed') {
    flash('error', 'Tickets can be downloaded once the booking is confirmed.');
    redirect($user['role'] === 'admin' ? 'admin/booking.php?id=' . $reg['id'] : 'user/booking.php?id=' . $reg['id']);
}
$tickets = registration_tickets($pdo, (int)$reg['id']);
$policy  = refund_policy($reg['start_at']);
$payment = successful_card_payment($pdo, (int)$reg['id']);

$ink    = [17, 24, 39];
$muted  = [107, 114, 128];
$brand  = [67, 56, 202];
$light  = [238, 242, 255];
$border = [203, 213, 225];
$white  = [255, 255, 255];

$pdf = new SimplePdf();
$count = count($tickets);

foreach ($tickets as $i => $t) {
    $pdf->addPage();

    // Ticket frame + header band
    $pdf->rect(40, 40, 515, 380, $white);
    $pdf->strokeRect(40, 40, 515, 380, $border, 1);
    $pdf->rect(40, 40, 515, 72, $brand);
    $pdf->text(60, 72, APP_NAME, 22, true, $white);
    $pdf->text(60, 94, 'Event Management & Ticketing', 9, false, [199, 210, 254]);
    $pdf->text(430, 72, 'E-TICKET', 16, true, $white);
    $pdf->text(430, 94, 'ADMIT ONE', 9, false, [199, 210, 254]);

    // Event
    $y = $pdf->wrappedText(60, 145, $reg['event_title'], 42, 18, 22, $ink, 2);
    $pdf->text(60, $y + 2, fmt_date($reg['start_at']) . '  |  ' . fmt_time($reg['start_at']) . ' - ' . fmt_time($reg['end_at']), 11, true, $brand);
    $pdf->text(60, $y + 20, $reg['venue'] . ', ' . $reg['city'], 11, false, $muted);
    $pdf->line(60, 222, 535, 222, $border, 0.8);

    // Details grid
    $field = function (float $x, float $y, string $label, string $value) use ($pdf, $muted, $ink) {
        $pdf->text($x, $y, strtoupper($label), 8, false, $muted);
        $pdf->text($x, $y + 17, $value, 12, true, $ink);
    };
    $field(60, 244, 'Attendee', mb_strimwidth($t['attendee_name'], 0, 26, '...'));
    $field(250, 244, 'Ticket type', mb_strimwidth($reg['ticket_type_name'], 0, 22, '...'));
    $field(430, 244, 'Price', $reg['unit_price'] > 0 ? money($reg['unit_price']) : 'FREE');
    $field(60, 290, 'Booking ref', $reg['booking_ref']);
    $field(250, 290, 'Ticket', ($i + 1) . ' of ' . $count);
    $field(430, 290, 'Booked by', mb_strimwidth($reg['user_name'], 0, 18, '...'));

    // Tear line + barcode
    $pdf->line(40, 328, 555, 328, $border, 1, 4);
    $pdf->rect(56, 340, 300, 70, $light);
    $pdf->barcode39(66, 346, $t['ticket_code'], 44, 1.0);
    $pdf->text(66, 404, $t['ticket_code'], 11, true, $ink);
    $pdf->text(376, 362, 'Show this barcode at the', 9, false, $muted);
    $pdf->text(376, 375, 'entrance. Each code can be', 9, false, $muted);
    $pdf->text(376, 388, 'scanned only once.', 9, false, $muted);
    $pdf->text(376, 406, $t['status'] === 'used' ? 'STATUS: CHECKED IN' : 'STATUS: VALID', 9, true, $t['status'] === 'used' ? [180, 83, 9] : [21, 128, 61]);
    $secSig = strtoupper(substr(hash_hmac('sha256', $t['ticket_code'] . '|' . $t['id'], 'ticketnest_sec_pass'), 0, 8));
    $pdf->text(376, 420, 'VERIFICATION HASH: ' . $secSig, 8, false, $muted);

    // Instructions below the ticket
    $pdf->text(40, 465, 'Important information', 12, true, $ink);
    $notes = [
        'Gates open 60 minutes before the start time. Please arrive early.',
        'This ticket is valid for one person only and is non-transferable.',
        'Carry a photo ID matching the attendee name printed on this ticket.',
        'Do not share this ticket - the first scan of the barcode is accepted.',
        'Refund policy: 100% refund if cancelled before ' . date('j M Y, g:i A', strtotime($policy['full_until']))
            . ' (' . REFUND_FULL_HOURS . 'h before start),',
        REFUND_HALF_PERCENT . '% refund until ' . date('j M Y, g:i A', strtotime($policy['half_until']))
            . ' (' . REFUND_HALF_HOURS . 'h before start), no refund after that.',
        $payment
            ? 'Payment: ' . $payment['transaction_ref'] . ' | ' . money($payment['amount']) . ' | '
                . ($payment['card_brand'] ?? 'Card') . ' **** ' . ($payment['card_last4'] ?? '') . ' | ' . date('j M Y, g:i A', strtotime($payment['created_at']))
            : 'Payment: free ticket - no payment taken.',
    ];
    $y = 487;
    foreach ($notes as $note) {
        $pdf->text(48, $y, '-  ' . $note, 10, false, $muted);
        $y += 17;
    }
    $pdf->line(40, 800, 555, 800, $border, 0.5);
    $pdf->text(40, 815, 'Generated ' . date('j M Y, g:i A') . ' | ' . APP_NAME . ' | Booking ' . $reg['booking_ref'], 8, false, $muted);
}

$fileName = 'tickets-' . $reg['booking_ref'] . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Cache-Control: private, no-store');
echo $pdf->output();
