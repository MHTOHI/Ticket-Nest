<?php
// Approve / reject / cancel / delete a booking.
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if (!is_post()) {
    redirect('admin/bookings.php');
}
verify_csrf();

$id     = int_param('id');
$action = post('action');
$note   = post('note');

$back = match (post('back')) {
    'dashboard' => 'admin/index.php',
    'list'      => 'admin/bookings.php',
    default     => 'admin/booking.php?id=' . $id,
};

if (in_array($action, ['reject', 'cancel'], true) && (mb_strlen($note) < 3 || mb_strlen($note) > 255)) {
    flash('error', 'Please give a reason (3-255 characters).');
    redirect('admin/booking.php?id=' . $id);
}

if ($action === 'delete') {
    $stmt = $pdo->prepare(
        "DELETE FROM registrations WHERE id = ? AND status IN ('rejected','cancelled','expired')"
    );
    $stmt->execute([$id]);
    flash($stmt->rowCount() ? 'success' : 'error',
        $stmt->rowCount() ? 'Booking record deleted.' : 'Only closed bookings (rejected, cancelled, expired) can be deleted.');
    redirect('admin/bookings.php');
}

$newStatus = ['approve' => 'confirmed', 'reject' => 'rejected', 'cancel' => 'cancelled'][$action] ?? '';
$result = change_registration_status($pdo, $id, $newStatus, $note !== '' ? $note : null);
flash($result['ok'] ? 'success' : 'error', $result['message']);
redirect($back);
