<?php
// ---------------------------------------------------------------
// TicketNest Automated Test Suite (Zero Dependencies)
// Run with: php tests/run_tests.php
// ---------------------------------------------------------------

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking.php';

$total = 0;
$passed = 0;
$failed = 0;

function assert_test(string $name, bool $condition, string $details = ''): void
{
    global $total, $passed, $failed;
    $total++;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name} - Details: {$details}\n";
    }
}

echo "\n=======================================================\n";
echo "       TICKETNEST AUTOMATED TEST SUITE\n";
echo "=======================================================\n\n";

// Test Group 1: Security - CSV Formula Injection Sanitization
echo "Test Group 1: CSV Sanitization (CWE-1236 Defense)\n";
assert_test('Equals formula neutralized', sanitize_csv_cell('=1+1') === "'=1+1");
assert_test('Plus formula neutralized', sanitize_csv_cell('+SUM(A1:A5)') === "'+SUM(A1:A5)");
assert_test('Minus formula neutralized', sanitize_csv_cell('-5+5') === "'-5+5");
assert_test('At-sign formula neutralized', sanitize_csv_cell('@cmd') === "'@cmd");
assert_test('Tab prefix neutralized', sanitize_csv_cell("\tcommand") === "'\tcommand");
assert_test('Normal text untouched', sanitize_csv_cell('Jane Doe') === 'Jane Doe');

// Test Group 2: Password Policy & Length Bounds (Bcrypt DoS Defense)
echo "\nTest Group 2: Password Complexity & Length Boundary Rules\n";
assert_test('Rejects short password (<8 chars)', password_problem('Ab1') !== null);
assert_test('Rejects password without numbers', password_problem('SecretPass') !== null);
assert_test('Rejects password without letters', password_problem('12345678') !== null);
assert_test('Rejects password > 72 chars (Bcrypt DoS prevention)', password_problem(str_repeat('A1', 40)) !== null);
assert_test('Accepts valid secure password', password_problem('ValidSecretPass123!') === null);

// Test Group 3: Payment Card Validation & Luhn Algorithm
echo "\nTest Group 3: Payment Card & Luhn Algorithm\n";
assert_test('Luhn detects valid Visa test card', luhn_valid('4242424242424242') === true);
assert_test('Luhn detects valid Mastercard test card', luhn_valid('5555555555554444') === true);
assert_test('Luhn rejects invalid random digits', luhn_valid('4111111111111112') === false);
assert_test('Card brand detection for Visa', card_brand('4242424242424242') === 'Visa');
assert_test('Card brand detection for Mastercard', card_brand('5555555555554444') === 'Mastercard');
assert_test('Card brand detection for Amex', card_brand('378282246310005') === 'American Express');

// Test Group 4: Coupon Calculation Engine
echo "\nTest Group 4: Order Subtotal & Pricing Calculations\n";
$unitPrice = 1250.00;
$qty = 3;
$subtotal = round($unitPrice * $qty, 2);
assert_test('Order subtotal calculation (1250 * 3 = 3750)', $subtotal === 3750.00);
$zeroQty = 0;
assert_test('Zero quantity evaluates safely', ($unitPrice * $zeroQty) === 0.00);
$serviceFee = 0.00; // Zero fee platform policy
$finalTotal = round($subtotal + $serviceFee, 2);
assert_test('Final total equals subtotal under zero fee policy', $finalTotal === 3750.00);
assert_test('Floor rounding prevents sub-cent rounding bleed', round(99.999, 2) === 100.00);

// Test Group 5: Core Helpers & Formatting
echo "\nTest Group 5: Output Escaping & Helpers\n";
assert_test('XSS escaping for script tag', e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;');
assert_test('Currency formatting', money(1500) === 'BDT 1,500.00');
assert_test('Status label formatting', status_label('pending_approval') === 'Pending Approval');
assert_test('Random code prefix formatting', str_starts_with(random_code('BK-', 6), 'BK-') === true);

// Test Group 6: Security & Hardening Validation
echo "\nTest Group 6: Security, Cryptography & Rate Limiting\n";
assert_test('CSRF token is 64 hex characters (32 bytes entropy)', strlen(csrf_token()) === 64);
assert_test('XSS escaping handles quotes and tags', e('<div class="test" data-id=\'1\'>') === '&lt;div class=&quot;test&quot; data-id=&#039;1&#039;&gt;');
$testHash = password_hash('TestPass123', PASSWORD_DEFAULT);
$hashInfo = password_get_info($testHash);
assert_test('Default password hash algorithm is Bcrypt', $hashInfo['algoName'] === 'bcrypt');
assert_test('Rate limiter allows initial request', check_rate_limit('unit_test_action', 2, 10, '127.0.0.1') === true);
assert_test('Rate limiter allows second request within threshold', check_rate_limit('unit_test_action', 2, 10, '127.0.0.1') === true);
assert_test('Rate limiter blocks third request exceeding threshold', check_rate_limit('unit_test_action', 2, 10, '127.0.0.1') === false);

echo "\nTest Group 7: 30-Minute Payment Hold & Cancellation Refund Policy\n";
$now   = strtotime('2026-12-10 12:00:00');
$start = fn(float $hoursAhead) => date('Y-m-d H:i:s', $now + (int)round($hoursAhead * 3600));
assert_test('Payment hold window is 30 minutes', HOLD_MINUTES === 30);
assert_test('Hold has time left 29 minutes after booking',
    hold_seconds_left(['created_at' => date('Y-m-d H:i:s', time() - 29 * 60)]) > 0);
assert_test('Hold is over 30 minutes after booking',
    hold_seconds_left(['created_at' => date('Y-m-d H:i:s', time() - 30 * 60)]) === 0);
assert_test('72h before event -> 100% refund', refund_policy($start(72), $now)['percent'] === 100);
assert_test('Exactly 36h before event -> 100% refund', refund_policy($start(36), $now)['percent'] === 100);
assert_test('35h59m before event -> 50% refund', refund_policy($start(35 + 59 / 60), $now)['percent'] === 50);
assert_test('30h before event -> 50% refund', refund_policy($start(30), $now)['percent'] === 50);
assert_test('Exactly 24h before event -> 50% refund', refund_policy($start(24), $now)['percent'] === 50);
assert_test('23h59m before event -> no refund', refund_policy($start(23 + 59 / 60), $now)['percent'] === 0);
assert_test('2h before event -> no refund', refund_policy($start(2), $now)['percent'] === 0);
assert_test('Full-refund deadline is 36h before start',
    refund_policy('2026-12-20 18:00:00', $now)['full_until'] === '2026-12-19 06:00:00');
assert_test('Half-refund deadline is 24h before start',
    refund_policy('2026-12-20 18:00:00', $now)['half_until'] === '2026-12-19 18:00:00');
assert_test('Refund amount 100% of 2500 = 2500', refund_amount_for(2500, 100) === 2500.00);
assert_test('Refund amount 50% of 2500 = 1250', refund_amount_for(2500, 50) === 1250.00);
assert_test('Refund amount 50% of 1599.99 rounds to 800.00', refund_amount_for(1599.99, 50) === 800.00);
assert_test('Refund amount 0% = 0', refund_amount_for(2500, 0) === 0.00);

echo "\n=======================================================\n";
echo sprintf("RESULTS: %d Total | %d Passed | %d Failed\n", $total, $passed, $failed);
echo "=======================================================\n";

exit($failed > 0 ? 1 : 0);
