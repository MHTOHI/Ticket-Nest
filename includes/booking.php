<?php
// Booking rules: seat availability, 30-minute payment holds, status changes, refunds.
//
// Seats are never stored as a counter. "Available" is always
// quantity - seats held by active bookings, so when a booking is
// cancelled, rejected or expires its seats return automatically.

const ACTIVE_STATUSES = ['pending_payment', 'pending_approval', 'confirmed'];

/** Seats taken by active bookings for one ticket type. */
function seats_held(PDO $pdo, int $ticketTypeId): int
{
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(quantity), 0) FROM registrations
         WHERE ticket_type_id = ? AND status IN ('pending_payment','pending_approval','confirmed')"
    );
    $stmt->execute([$ticketTypeId]);
    return (int)$stmt->fetchColumn();
}

/** Ticket types of an event with held/available counts. */
function ticket_types_with_availability(PDO $pdo, int $eventId): array
{
    $stmt = $pdo->prepare(
        "SELECT tt.*,
                (SELECT COALESCE(SUM(r.quantity), 0) FROM registrations r
                 WHERE r.ticket_type_id = tt.id
                   AND r.status IN ('pending_payment','pending_approval','confirmed')) AS held
         FROM ticket_types tt
         WHERE tt.event_id = ?
         ORDER BY tt.price, tt.id"
    );
    $stmt->execute([$eventId]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['held'] = (int)$row['held'];
        $row['available'] = max(0, (int)$row['quantity'] - $row['held']);
    }
    return $rows;
}

/** One booking joined with its event, ticket type and user, or null. */
function find_registration(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT r.*, e.title AS event_title, e.venue, e.city, e.start_at, e.end_at, e.status AS event_status,
                tt.name AS ticket_type_name, u.name AS user_name, u.email AS user_email, u.phone AS user_phone
         FROM registrations r
         JOIN events e ON e.id = r.event_id
         JOIN ticket_types tt ON tt.id = r.ticket_type_id
         JOIN users u ON u.id = r.user_id
         WHERE r.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function registration_tickets(PDO $pdo, int $registrationId): array
{
    $stmt = $pdo->prepare('SELECT * FROM tickets WHERE registration_id = ? ORDER BY id');
    $stmt->execute([$registrationId]);
    return $stmt->fetchAll();
}

function registration_payments(PDO $pdo, int $registrationId): array
{
    $stmt = $pdo->prepare('SELECT * FROM payments WHERE registration_id = ? ORDER BY id');
    $stmt->execute([$registrationId]);
    return $stmt->fetchAll();
}

/**
 * Expire unpaid bookings older than HOLD_MINUTES and void their tickets.
 * Because availability is "quantity - active bookings", an expired booking
 * immediately gives its seats back so anyone else can book them.
 * Returns the number of bookings that were expired.
 */
function release_expired_holds(PDO $pdo): int
{
    $cutoff = date('Y-m-d H:i:s', time() - HOLD_MINUTES * 60);
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("SELECT id FROM registrations WHERE status = 'pending_payment' AND created_at <= ?");
    $stmt->execute([$cutoff]);
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (empty($ids)) {
        return 0;
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $note = 'Payment not completed within ' . HOLD_MINUTES . ' minutes - seats released';
    // The status check keeps this safe if a payment lands at the same moment.
    $stmtReg = $pdo->prepare("UPDATE registrations SET status = 'expired', admin_note = ?, decided_at = ?
                              WHERE status = 'pending_payment' AND id IN ($placeholders)");
    $stmtReg->execute(array_merge([$note, $now], $ids));

    $stmtTkt = $pdo->prepare("UPDATE tickets SET status = 'void' WHERE status = 'pending' AND registration_id IN ($placeholders)");
    $stmtTkt->execute($ids);
    return $stmtReg->rowCount();
}

/** Seconds left to pay for a pending_payment booking (0 when the hold has run out). */
function hold_seconds_left(array $registration): int
{
    return max(0, strtotime($registration['created_at']) + HOLD_MINUTES * 60 - time());
}

/** Date-time at which an unpaid booking's seat hold runs out. */
function hold_expires_at(array $registration): string
{
    return date('Y-m-d H:i:s', strtotime($registration['created_at']) + HOLD_MINUTES * 60);
}

// ---- Cancellation refund policy ----

/**
 * Refund a customer gets when they cancel a paid booking, based on how long
 * before the event start they cancel:
 *   36 hours or more before the start -> 100% (full refund)
 *   24 to 36 hours before the start   -> 50%  (half refund)
 *   less than 24 hours before         -> 0%   (no refund)
 * Returns ['percent', 'tier', 'label', 'hours_left', 'full_until', 'half_until'].
 */
function refund_policy(string $eventStart, ?int $now = null): array
{
    $now ??= time();
    $startTs = strtotime($eventStart);
    $hoursLeft = ($startTs - $now) / 3600;

    if ($hoursLeft >= REFUND_FULL_HOURS) {
        $percent = 100;
        $tier = 'full';
        $label = 'Full refund (100%)';
    } elseif ($hoursLeft >= REFUND_HALF_HOURS) {
        $percent = REFUND_HALF_PERCENT;
        $tier = 'half';
        $label = 'Half refund (' . REFUND_HALF_PERCENT . '%)';
    } else {
        $percent = 0;
        $tier = 'none';
        $label = 'No refund (0%)';
    }

    return [
        'percent'    => $percent,
        'tier'       => $tier,
        'label'      => $label,
        'hours_left' => max(0.0, $hoursLeft),
        'full_until' => date('Y-m-d H:i:s', $startTs - REFUND_FULL_HOURS * 3600),
        'half_until' => date('Y-m-d H:i:s', $startTs - REFUND_HALF_HOURS * 3600),
    ];
}

/** Money returned for a paid amount at a refund percentage. */
function refund_amount_for(float $paid, int $percent): float
{
    $percent = max(0, min(100, $percent));
    return round($paid * $percent / 100, 2);
}

/** The successful card payment of a booking, or null (free / unpaid bookings). */
function successful_card_payment(PDO $pdo, int $registrationId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT * FROM payments
         WHERE registration_id = ? AND status = 'success' AND method = 'card'
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$registrationId]);
    return $stmt->fetch() ?: null;
}

/**
 * Refund the successful card payment of a booking at the given percentage and
 * record it on the payment transaction.
 *   100%  -> payment status 'refunded'
 *   1-99% -> payment status 'partially_refunded'
 *   0%    -> payment stays 'success'; refund_amount 0 is recorded (money kept)
 * Returns ['paid', 'percent', 'amount', 'ref'] or null when nothing was paid by card.
 */
function refund_payment(PDO $pdo, int $registrationId, int $percent = 100): ?array
{
    $payment = successful_card_payment($pdo, $registrationId);
    if (!$payment) {
        return null;
    }
    $percent = max(0, min(100, $percent));
    $paid = (float)$payment['amount'];
    $amount = refund_amount_for($paid, $percent);
    $now = date('Y-m-d H:i:s');

    if ($percent === 0) {
        $pdo->prepare('UPDATE payments SET refund_percent = 0, refund_amount = 0 WHERE id = ?')
            ->execute([$payment['id']]);
        return ['paid' => $paid, 'percent' => 0, 'amount' => 0.0, 'ref' => null];
    }

    $refundRef = 'RFD' . date('Ymd') . substr($payment['transaction_ref'], -8);
    $status = $percent >= 100 ? 'refunded' : 'partially_refunded';
    $pdo->prepare('UPDATE payments SET status = ?, refund_ref = ?, refund_percent = ?, refund_amount = ?, refunded_at = ? WHERE id = ?')
        ->execute([$status, $refundRef, $percent, $amount, $now, $payment['id']]);
    return ['paid' => $paid, 'percent' => $percent, 'amount' => $amount, 'ref' => $refundRef];
}

/** One-line description of a refund result, for messages and emails. */
function refund_summary(?array $refund): string
{
    if (!$refund) {
        return 'No payment was taken, so there is nothing to refund.';
    }
    if ($refund['percent'] === 0) {
        return 'No refund (cancelled less than ' . REFUND_HALF_HOURS . ' hours before the event). '
            . money($refund['paid']) . ' paid is not returned.';
    }
    return money($refund['amount']) . ' refunded (' . $refund['percent'] . '% of ' . money($refund['paid'])
        . ', ref ' . $refund['ref'] . ').';
}

/**
 * Move a booking to a new status, enforcing the allowed transitions.
 * Voids tickets and refunds payment when the booking is closed.
 *
 * $refundPercent: share of the payment to give back when the booking is closed.
 * Leave null for a full refund (organiser rejects/cancels); a customer's own
 * cancellation passes the percentage from refund_policy().
 *
 * Returns ['ok' => bool, 'message' => string, 'refund' => ?array].
 */
function change_registration_status(PDO $pdo, int $registrationId, string $newStatus, ?string $note = null, ?int $refundPercent = null): array
{
    $allowed = [
        'confirmed' => ['pending_approval'],
        'rejected'  => ['pending_approval'],
        'cancelled' => ['pending_payment', 'pending_approval', 'confirmed'],
    ];
    if (!isset($allowed[$newStatus])) {
        return ['ok' => false, 'message' => 'Unknown action.', 'refund' => null];
    }

    $refund = null;
    $ownTransaction = !$pdo->inTransaction();
    if ($ownTransaction) {
        $pdo->beginTransaction();
    }
    try {
        $lockSql = (defined('ACTIVE_DB_DRIVER') && ACTIVE_DB_DRIVER === 'sqlite') ? '' : ' FOR UPDATE';
        $stmt = $pdo->prepare("SELECT * FROM registrations WHERE id = ?$lockSql");
        $stmt->execute([$registrationId]);
        $reg = $stmt->fetch();
        if (!$reg) {
            throw new RuntimeException('Booking not found.');
        }
        if (!in_array($reg['status'], $allowed[$newStatus], true)) {
            throw new RuntimeException('A booking that is "' . status_label($reg['status'])
                . '" cannot be changed to "' . status_label($newStatus) . '".');
        }

        $pdo->prepare('UPDATE registrations SET status = ?, admin_note = ?, decided_at = ? WHERE id = ?')
            ->execute([$newStatus, $note, date('Y-m-d H:i:s'), $registrationId]);

        $message = 'Booking ' . $reg['booking_ref'] . ' is now ' . strtolower(status_label($newStatus)) . '.';
        if ($newStatus === 'confirmed') {
            $pdo->prepare("UPDATE tickets SET status = 'valid' WHERE registration_id = ? AND status = 'pending'")
                ->execute([$registrationId]);
            $message .= ' Tickets are ready to download.';
        } else {
            $pdo->prepare("UPDATE tickets SET status = 'void' WHERE registration_id = ? AND status IN ('pending','valid')")
                ->execute([$registrationId]);
            $refund = refund_payment($pdo, $registrationId, $refundPercent ?? 100);
            if ($refund) {
                $message .= ' ' . refund_summary($refund);
            }
            $message .= ' ' . (int)$reg['quantity'] . ' seat(s) released.';
        }

        if ($ownTransaction) {
            $pdo->commit();
        }

        // Trigger transactional customer email notification
        try {
            $fullReg = find_registration($pdo, $registrationId);
            if ($fullReg) {
                if ($newStatus === 'confirmed') {
                    mail_booking_confirmed($fullReg);
                } elseif ($newStatus === 'rejected') {
                    mail_booking_rejected($fullReg, $note ?? 'Order not approved');
                } elseif ($newStatus === 'cancelled') {
                    mail_booking_cancelled($fullReg, $note ?? 'Cancelled by user or organiser', $refund);
                }
            }
        } catch (Throwable $mailEx) {
            // Email failure should not disrupt the database transaction
            error_log('Failed to send status email: ' . $mailEx->getMessage());
        }

        return ['ok' => true, 'message' => $message, 'refund' => $refund];
    } catch (Throwable $ex) {
        if ($ownTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex instanceof RuntimeException) {
            return ['ok' => false, 'message' => $ex->getMessage(), 'refund' => null];
        }
        throw $ex;
    }
}

/**
 * Pay for a pending_payment booking with the (simulated) card gateway.
 * The payment must arrive within HOLD_MINUTES of booking; otherwise the booking
 * expires and its seats go back on sale. Every attempt is stored in `payments`.
 * $card is the clean data from validate_card().
 * Returns ['ok' => bool, 'message' => string, 'expired' => bool].
 */
function pay_registration(PDO $pdo, int $registrationId, array $card): array
{
    $now = date('Y-m-d H:i:s');
    $pdo->beginTransaction();
    try {
        $lockSql = (defined('ACTIVE_DB_DRIVER') && ACTIVE_DB_DRIVER === 'sqlite') ? '' : ' FOR UPDATE';
        $stmt = $pdo->prepare("SELECT * FROM registrations WHERE id = ?$lockSql");
        $stmt->execute([$registrationId]);
        $reg = $stmt->fetch();
        if (!$reg) {
            throw new RuntimeException('Booking not found.');
        }
        if ($reg['status'] !== 'pending_payment') {
            throw new RuntimeException('This booking is ' . strtolower(status_label($reg['status'])) . ' and cannot be paid.');
        }
        if (hold_seconds_left($reg) <= 0) {
            $pdo->commit();
            release_expired_holds($pdo);
            return ['ok' => false, 'expired' => true,
                    'message' => 'The ' . HOLD_MINUTES . '-minute payment window has closed. Your seats were released - please book again.'];
        }

        $txnRef = 'TXN' . date('Ymd') . random_code('', 8);
        $decline = simulated_gateway_decision($card['number']);
        $pdo->prepare(
            'INSERT INTO payments (registration_id, amount, method, card_brand, card_last4, cardholder, transaction_ref, status, failure_reason, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $registrationId, $reg['total_amount'], 'card', $card['brand'], $card['last4'], $card['cardholder'],
            $txnRef, $decline ? 'failed' : 'success', $decline, $now,
        ]);

        if ($decline) {
            $pdo->commit(); // keep the failed attempt on record; the hold keeps running
            return ['ok' => false, 'expired' => false,
                    'message' => 'Payment failed: ' . $decline . '. You can try another card before the hold expires.'];
        }

        $pdo->prepare("UPDATE registrations SET status = 'confirmed', admin_note = NULL, decided_at = ? WHERE id = ?")
            ->execute([$now, $registrationId]);
        $pdo->prepare("UPDATE tickets SET status = 'valid' WHERE registration_id = ? AND status = 'pending'")
            ->execute([$registrationId]);
        $pdo->commit();
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'expired' => false, 'message' => $ex->getMessage()];
    }

    try {
        $fullReg = find_registration($pdo, $registrationId);
        if ($fullReg) {
            mail_booking_confirmed($fullReg);
        }
    } catch (Throwable $mailEx) {
        error_log('Failed to send confirmation email: ' . $mailEx->getMessage());
    }

    return ['ok' => true, 'expired' => false,
            'message' => 'Payment successful (ref ' . $txnRef . '). Your booking is confirmed and your tickets are ready.'];
}

/** Cancel every active booking of an event (used when an admin cancels the event). Returns count. */
function cancel_event_bookings(PDO $pdo, int $eventId): int
{
    $stmt = $pdo->prepare(
        "SELECT id FROM registrations
         WHERE event_id = ? AND status IN ('pending_payment','pending_approval','confirmed')"
    );
    $stmt->execute([$eventId]);
    $count = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
        if (change_registration_status($pdo, (int)$id, 'cancelled', 'Event cancelled by organiser')['ok']) {
            $count++;
        }
    }
    return $count;
}

// ---- Simulated card payment ----

function luhn_valid(string $number): bool
{
    $sum = 0;
    $double = false;
    for ($i = strlen($number) - 1; $i >= 0; $i--) {
        $digit = (int)$number[$i];
        if ($double) {
            $digit *= 2;
            if ($digit > 9) {
                $digit -= 9;
            }
        }
        $sum += $digit;
        $double = !$double;
    }
    return $sum % 10 === 0;
}

function card_brand(string $number): string
{
    if (preg_match('/^4/', $number)) return 'Visa';
    if (preg_match('/^(5[1-5]|2[2-7])/', $number)) return 'Mastercard';
    if (preg_match('/^3[47]/', $number)) return 'American Express';
    if (preg_match('/^(6011|65)/', $number)) return 'Discover';
    return 'Card';
}

/**
 * Validate the card form. Returns [errors, cleanData].
 * Test cards ending in 0002 are declined and 9995 has insufficient funds (see README).
 */
function validate_card(array $input): array
{
    $errors = [];
    $holder = trim((string)($input['cardholder'] ?? ''));
    $number = preg_replace('/\D/', '', (string)($input['card_number'] ?? ''));
    $expiry = trim((string)($input['expiry'] ?? ''));
    $cvv    = trim((string)($input['cvv'] ?? ''));

    if (!preg_match("/^[A-Za-z][A-Za-z .'-]{1,99}$/", $holder)) {
        $errors['cardholder'] = 'Enter the name exactly as printed on the card.';
    }
    if (strlen($number) < 13 || strlen($number) > 19 || !luhn_valid($number)) {
        $errors['card_number'] = 'Card number is not valid.';
    }
    if (!preg_match('/^(0[1-9]|1[0-2])\s*\/\s*(\d{2})$/', $expiry, $m)) {
        $errors['expiry'] = 'Use the format MM/YY.';
    } else {
        $lastDay = mktime(23, 59, 59, (int)$m[1] + 1, 0, 2000 + (int)$m[2]);
        if ($lastDay < time()) {
            $errors['expiry'] = 'This card has expired.';
        }
    }
    $brand = card_brand($number);
    $cvvLength = $brand === 'American Express' ? 4 : 3;
    if (!preg_match('/^\d{' . $cvvLength . '}$/', $cvv)) {
        $errors['cvv'] = 'CVV must be ' . $cvvLength . ' digits.';
    }

    return [$errors, [
        'cardholder' => strtoupper($holder),
        'number'     => $number,
        'brand'      => $brand,
        'last4'      => substr($number, -4),
    ]];
}

/** Simulated bank response: null = approved, otherwise the decline reason. */
function simulated_gateway_decision(string $cardNumber): ?string
{
    if (str_ends_with($cardNumber, '0002')) {
        return 'Card declined by issuer';
    }
    if (str_ends_with($cardNumber, '9995')) {
        return 'Insufficient funds';
    }
    return null;
}

/**
 * Validate a promotional coupon code for an order.
 * Returns ['ok' => bool, 'coupon' => ?array, 'discount' => float, 'final_total' => float, 'message' => string].
 */
function validate_coupon(PDO $pdo, string $code, float $orderAmount): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['ok' => false, 'message' => 'Please enter a coupon code.'];
    }

    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND status = 'active'");
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        return ['ok' => false, 'message' => 'Invalid or inactive coupon code.'];
    }

    if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time()) {
        return ['ok' => false, 'message' => 'This coupon has expired.'];
    }

    if ((int)$coupon['times_used'] >= (int)$coupon['max_uses']) {
        return ['ok' => false, 'message' => 'This coupon has reached its maximum usage limit.'];
    }

    if ($orderAmount < (float)$coupon['min_order_amount']) {
        return ['ok' => false, 'message' => 'Minimum order amount for this coupon is ' . money($coupon['min_order_amount']) . '.'];
    }

    $discount = 0.00;
    if ($coupon['discount_type'] === 'percent') {
        $discount = round(($orderAmount * (float)$coupon['discount_value']) / 100, 2);
    } else {
        $discount = min($orderAmount, (float)$coupon['discount_value']);
    }

    return [
        'ok' => true,
        'coupon' => $coupon,
        'discount' => $discount,
        'final_total' => max(0.00, round($orderAmount - $discount, 2)),
        'message' => 'Coupon ' . $coupon['code'] . ' applied: -' . money($discount) . ' off!',
    ];
}

/** Record usage of an applied coupon. */
function apply_coupon_use(PDO $pdo, int $couponId): void
{
    $pdo->prepare('UPDATE coupons SET times_used = times_used + 1 WHERE id = ?')->execute([$couponId]);
}
