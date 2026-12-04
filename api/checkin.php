<?php
// Secure JSON API endpoint for Gate Scanner and Ticket Verification.
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

// 1. Rate Limiting Check (60 requests/minute per client IP)
if (!check_rate_limit('api_checkin', 60, 60)) {
    http_response_code(429);
    echo json_encode([
        'ok'     => false,
        'status' => 'rate_limited',
        'error'  => 'API rate limit exceeded. Please wait 60 seconds before retrying.'
    ]);
    exit;
}

// 2. Authentication & Authorization Check
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$bearerToken = '';
if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
    $bearerToken = $matches[1];
}

$currentUser = current_user();
$isStaffUser = $currentUser && in_array($currentUser['role'] ?? '', ['admin', 'scanner'], true);
$hasValidBearer = defined('APP_KEY') && APP_KEY !== '' && $bearerToken !== '' && hash_equals(APP_KEY, $bearerToken);

if (!$isStaffUser && !$hasValidBearer) {
    http_response_code(401);
    echo json_encode([
        'ok'     => false,
        'status' => 'unauthorized',
        'error'  => 'Valid gate staff session or Bearer API token required.'
    ]);
    exit;
}

// Staff user identity for audit trail
$checkerId = $currentUser ? (int)$currentUser['id'] : 1;
$checkerName = $currentUser ? $currentUser['name'] : 'API Scanner System';

// 3. Request Payload & Input Validation
$rawCode = '';
if (is_post()) {
    $rawInput = file_get_contents('php://input');
    $jsonData = json_decode($rawInput, true);
    $rawCode = (string)($jsonData['ticket_code'] ?? $_POST['ticket_code'] ?? '');
} else {
    $rawCode = (string)($_GET['ticket_code'] ?? '');
}

$code = strtoupper(trim($rawCode));

if ($code === '' || strlen($code) > 50 || !preg_match('/^[A-Z0-9-]+$/', $code)) {
    http_response_code(400);
    echo json_encode([
        'ok'     => false,
        'status' => 'invalid_input',
        'error'  => 'Please provide a valid ticket code (alphanumeric and hyphens only).'
    ]);
    exit;
}

// 4. Ticket Lookup (Parameterized SQL)
$stmt = $pdo->prepare(
    'SELECT t.id, t.ticket_code, t.attendee_name, t.status, t.checked_in_at, t.registration_id,
            r.booking_ref, r.status AS booking_status,
            e.title AS event_title, e.start_at, e.end_at, e.venue, e.city,
            tt.name AS ticket_type_name
     FROM tickets t
     JOIN registrations r ON r.id = t.registration_id
     JOIN events e ON e.id = r.event_id
     JOIN ticket_types tt ON tt.id = r.ticket_type_id
     WHERE t.ticket_code = ?'
);
$stmt->execute([$code]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    echo json_encode([
        'ok'     => false,
        'status' => 'not_found',
        'error'  => 'No ticket found matching the specified code.'
    ]);
    exit;
}

// Check booking confirmation status
if ($ticket['booking_status'] !== 'confirmed') {
    http_response_code(422);
    echo json_encode([
        'ok'          => false,
        'status'      => 'unconfirmed_booking',
        'error'       => 'Associated booking is ' . $ticket['booking_status'] . ', not confirmed.',
        'booking_ref' => $ticket['booking_ref']
    ]);
    exit;
}

// If already used
if ($ticket['status'] === 'used') {
    http_response_code(409);
    echo json_encode([
        'ok'            => false,
        'status'        => 'already_used',
        'error'         => 'Ticket has already been used for gate entry.',
        'attendee_name' => $ticket['attendee_name'],
        'ticket_code'   => $ticket['ticket_code'],
        'checked_in_at' => $ticket['checked_in_at']
    ]);
    exit;
}

// If action is verification only (GET request)
if (!is_post()) {
    echo json_encode([
        'ok'          => true,
        'status'      => 'valid',
        'ticket'      => [
            'ticket_code'      => $ticket['ticket_code'],
            'attendee_name'    => $ticket['attendee_name'],
            'ticket_type_name' => $ticket['ticket_type_name'],
            'event_title'      => $ticket['event_title'],
            'venue'            => $ticket['venue'] . ', ' . $ticket['city'],
            'start_at'         => $ticket['start_at'],
            'booking_ref'      => $ticket['booking_ref']
        ]
    ]);
    exit;
}

// 5. Atomic Check-in Update
$nowStr = date('Y-m-d H:i:s');
$update = $pdo->prepare(
    "UPDATE tickets
     SET status = 'used', checked_in_at = ?, checked_in_by = ?
     WHERE id = ? AND status = 'valid'"
);
$update->execute([$nowStr, $checkerId, $ticket['id']]);

if ($update->rowCount() > 0) {
    echo json_encode([
        'ok'            => true,
        'status'        => 'admitted',
        'message'       => 'Attendee successfully admitted.',
        'attendee_name' => $ticket['attendee_name'],
        'ticket_code'   => $ticket['ticket_code'],
        'checked_in_at' => $nowStr,
        'checker_name'  => $checkerName
    ]);
} else {
    http_response_code(409);
    echo json_encode([
        'ok'     => false,
        'status' => 'conflict',
        'error'  => 'Ticket could not be updated. It may have already been used concurrently.'
    ]);
}
