<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if (!is_post()) {
    redirect('admin/events.php');
}
verify_csrf();

$stmt = $pdo->prepare('SELECT id, title, banner FROM events WHERE id = ?');
$stmt->execute([int_param('id')]);
$event = $stmt->fetch();

if ($event) {
    try {
        // ticket_types are removed by ON DELETE CASCADE; bookings block deletion (RESTRICT).
        $pdo->prepare('DELETE FROM events WHERE id = ?')->execute([$event['id']]);
        delete_banner_file($event['banner']);
        flash('success', 'Event "' . $event['title'] . '" deleted.');
    } catch (PDOException $ex) {
        if (!is_constraint_error($ex)) {
            throw $ex;
        }
        flash('error', 'This event has bookings, so it cannot be deleted. Set its status to "Cancelled" instead - that refunds every booking.');
    }
}
redirect('admin/events.php');
