<?php
require __DIR__ . '/../includes/bootstrap.php';

if (!is_post()) {
    redirect('user/index.php');
}
verify_csrf();
$user = require_user();

$reg = find_registration($pdo, int_param('id'));
if (!$reg || (int)$reg['user_id'] !== (int)$user['id']) {
    http_response_code(404);
    exit('Booking not found.');
}
if (strtotime($reg['start_at']) <= time()) {
    flash('error', 'This event has already started, so the booking can no longer be cancelled.');
    redirect('user/booking.php?id=' . $reg['id']);
}

// Refund depends on how early the customer cancels (see refund_policy()):
// 36h+ before the start = 100%, 24-36h = 50%, under 24h = 0%.
$policy = refund_policy($reg['start_at']);
$note = $reg['status'] === 'confirmed'
    ? 'Cancelled by user - ' . $policy['label']
    : 'Cancelled by user before payment';
$result = change_registration_status($pdo, (int)$reg['id'], 'cancelled', $note, $policy['percent']);
flash($result['ok'] ? 'success' : 'error', $result['message']);
redirect('user/booking.php?id=' . $reg['id']);
