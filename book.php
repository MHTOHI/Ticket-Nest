<?php
// Handles the "Book tickets" form: validates, holds seats, creates the booking.
require __DIR__ . '/includes/bootstrap.php';

if (!is_post()) {
    redirect('index.php');
}
verify_csrf();
$user = require_user();

$eventId      = int_param('event_id');
$ticketTypeId = int_param('ticket_type_id');
$quantity     = int_param('quantity');
$attendees    = array_map(fn($n) => trim((string)$n), (array)($_POST['attendees'] ?? []));

$back = function (array $errors) use ($eventId, $ticketTypeId, $quantity, $attendees) {
    $_SESSION['booking_errors'] = $errors;
    $_SESSION['booking_old'] = ['ticket_type_id' => $ticketTypeId, 'quantity' => $quantity, 'attendees' => $attendees];
    redirect('event.php?id=' . $eventId);
};

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND status = 'published'");
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) {
    flash('error', 'This event is not available for booking.');
    redirect('index.php');
}
if (strtotime($event['start_at']) <= time()) {
    $back(['Booking is closed because the event has started.']);
}

$errors = [];
if ($quantity < 1) {
    $errors[] = 'Choose at least 1 ticket.';
}
// One attendee name per ticket; missing names default to the account holder.
$attendees = array_slice(array_pad($attendees, max($quantity, 1), ''), 0, max($quantity, 1));
foreach ($attendees as $i => $name) {
    if ($name === '') {
        $attendees[$i] = $name = $user['name'];
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || !preg_match("/^[\p{L} .'-]+$/u", $name)) {
        $errors[] = 'Attendee ' . ($i + 1) . ': enter a valid name (letters only, 2-100 characters).';
    }
}
if ($errors) {
    $back($errors);
}

try {
    $pdo->beginTransaction();

    // Lock the ticket type row so two people can't buy the last seat at once.
    $lockSql = (defined('ACTIVE_DB_DRIVER') && ACTIVE_DB_DRIVER === 'sqlite') ? '' : ' FOR UPDATE';
    $stmt = $pdo->prepare("SELECT * FROM ticket_types WHERE id = ? AND event_id = ?$lockSql");
    $stmt->execute([$ticketTypeId, $eventId]);
    $type = $stmt->fetch();
    if (!$type) {
        throw new RuntimeException('Please choose a ticket type.');
    }
    if ($quantity > (int)$type['max_per_order']) {
        throw new RuntimeException('You can book at most ' . $type['max_per_order'] . ' ' . $type['name'] . ' tickets per order.');
    }
    $available = (int)$type['quantity'] - seats_held($pdo, $ticketTypeId);
    if ($quantity > $available) {
        throw new RuntimeException($available > 0
            ? 'Only ' . $available . ' ' . $type['name'] . ' ticket(s) left.'
            : $type['name'] . ' is sold out.');
    }

    $total = round((float)$type['price'] * $quantity, 2);
    $ref = random_code('BK-');
    $now = date('Y-m-d H:i:s');
    $isFree = $total <= 0;

    // Paid tickets: the booking holds the seats for HOLD_MINUTES while the user pays.
    // If it is not paid in time it expires and the seats are released for others.
    // Free tickets need no payment, so they are confirmed straight away.
    $pdo->prepare(
        "INSERT INTO registrations (booking_ref, user_id, event_id, ticket_type_id, quantity, unit_price, total_amount, status, decided_at, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    )->execute([$ref, $user['id'], $eventId, $ticketTypeId, $quantity, $type['price'], $total,
                $isFree ? 'confirmed' : 'pending_payment', $isFree ? $now : null, $now]);
    $registrationId = (int)$pdo->lastInsertId();

    $insertTicket = $pdo->prepare('INSERT INTO tickets (registration_id, ticket_code, attendee_name, status) VALUES (?, ?, ?, ?)');
    foreach ($attendees as $name) {
        $code = random_code('');
        $insertTicket->execute([$registrationId, 'TKT-' . substr($code, 0, 4) . '-' . substr($code, 4), $name, $isFree ? 'valid' : 'pending']);
    }

    if ($isFree) {
        $pdo->prepare("INSERT INTO payments (registration_id, amount, method, transaction_ref, status, created_at) VALUES (?, 0, 'free', ?, 'success', ?)")
            ->execute([$registrationId, 'FREE' . date('Ymd') . random_code('', 8), $now]);
    }

    $pdo->commit();
} catch (RuntimeException $ex) {
    $pdo->rollBack();
    $back([$ex->getMessage()]);
}

if ($isFree) {
    flash('success', 'Booking confirmed! Your free passes for ' . $event['title'] . ' are ready below.');
    redirect('user/booking.php?id=' . $registrationId);
}
flash('info', 'Seats held for ' . HOLD_MINUTES . ' minutes. Pay ' . money($total) . ' before '
    . date('g:i A', strtotime($now) + HOLD_MINUTES * 60) . ' or the booking expires and the seats are released.');
redirect('user/checkout.php?id=' . $registrationId);
