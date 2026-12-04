<?php
// ---------------------------------------------------------------
// TicketNest Transactional Mailer
// Supports native mail() and 'log' mode (for offline/local dev).
// ---------------------------------------------------------------

/**
 * Send an email or log it to disk if in development/log mode.
 */
function send_app_mail(string $toEmail, string $toName, string $subject, string $htmlContent): bool
{
    $fromAddress = MAIL_FROM_ADDRESS;
    $fromName    = MAIL_FROM_NAME;
    $driver      = strtolower((string)MAIL_DRIVER);

    // Build standard branded email layout
    $brandedHtml = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; margin:0; padding:20px; background:#f6f7fb; color:#111827; }
    .wrapper { max-width:580px; margin:0 auto; background:#ffffff; border-radius:12px; border:1px solid #e5e7eb; overflow:hidden; }
    .header { background:#4338ca; color:#ffffff; padding:24px 30px; }
    .header h1 { margin:0; font-size:20px; font-weight:700; }
    .body { padding:30px; font-size:15px; line-height:1.6; }
    .footer { padding:20px 30px; background:#f9fafb; border-top:1px solid #e5e7eb; font-size:12px; color:#6b7280; text-align:center; }
    .btn { display:inline-block; padding:10px 20px; background:#4338ca; color:#ffffff !important; text-decoration:none; border-radius:6px; font-weight:600; margin:15px 0; }
    .meta-box { background:#f3f4f6; border-radius:8px; padding:16px; margin:18px 0; }
</style>
</head>
<body>
<div class="wrapper">
    <div class="header"><h1>{$fromName}</h1></div>
    <div class="body">{$htmlContent}</div>
    <div class="footer">&copy; 2026 {$fromName}. All rights reserved.</div>
</div>
</body>
</html>
HTML;

    if ($driver === 'log') {
        $logDir = defined('LOG_DIR') ? LOG_DIR : (__DIR__ . '/../logs');
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $entry = sprintf(
            "==================================================\nDATE: %s\nTO: %s <%s>\nFROM: %s <%s>\nSUBJECT: %s\nBODY:\n%s\n\n",
            date('Y-m-d H:i:s'),
            $toName,
            $toEmail,
            $fromName,
            $fromAddress,
            $subject,
            strip_tags($htmlContent)
        );
        @file_put_contents($logDir . '/mail.log', $entry, FILE_APPEND);
        return true;
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . sprintf('=?UTF-8?B?%s?= <%s>', base64_encode($fromName), $fromAddress),
        'Reply-To: ' . $fromAddress,
        'X-Mailer: TicketNest/2.0 PHP/' . phpversion(),
    ];

    $encodedSubject = sprintf('=?UTF-8?B?%s?=', base64_encode($subject));
    $to = sprintf('=?UTF-8?B?%s?= <%s>', base64_encode($toName), $toEmail);

    return @mail($to, $encodedSubject, $brandedHtml, implode("\r\n", $headers));
}

// ---- Mail Triggers ----

function mail_welcome_user(array $user): void
{
    $subject = 'Welcome to ' . APP_NAME . '!';
    $browseUrl = url('index.php');
    $html = <<<HTML
<p>Hello <strong>{$user['name']}</strong>,</p>
<p>Welcome to <strong>TicketNest</strong>! Your account has been created successfully.</p>
<p>You can now browse upcoming concerts, conferences, and workshops, reserve tickets, and access your event passes anytime from your dashboard.</p>
<p><a class="btn" href="{$browseUrl}">Browse Upcoming Events</a></p>
<p>Best regards,<br>The TicketNest Team</p>
HTML;
    send_app_mail($user['email'], $user['name'], $subject, $html);
}

function mail_password_reset(string $email, string $name, string $resetUrl): void
{
    $subject = 'Password Reset Request - ' . APP_NAME;
    $html = <<<HTML
<p>Hello <strong>{$name}</strong>,</p>
<p>We received a request to reset the password for your TicketNest account.</p>
<p>Click the button below to set a new password. This link is valid for <strong>1 hour</strong>.</p>
<p><a class="btn" href="{$resetUrl}">Reset My Password</a></p>
<p>If you did not request a password reset, you can safely ignore this email.</p>
HTML;
    send_app_mail($email, $name, $subject, $html);
}

function mail_booking_confirmed(array $reg): void
{
    $subject = 'Booking Confirmed! #' . $reg['booking_ref'] . ' - ' . $reg['event_title'];
    $ticketUrl = url('user/ticket_pdf.php?id=' . $reg['id']);
    $policy    = refund_policy($reg['start_at']);
    $fullUntil = fmt_datetime($policy['full_until']);
    $halfUntil = fmt_datetime($policy['half_until']);
    $halfPct   = REFUND_HALF_PERCENT;
    $halfHours = REFUND_HALF_HOURS;
    $html = <<<HTML
<p>Hello <strong>{$reg['user_name']}</strong>,</p>
<p>Great news! Your booking <code>{$reg['booking_ref']}</code> is paid and confirmed.</p>
<div class="meta-box">
    <strong>Event:</strong> {$reg['event_title']}<br>
    <strong>Venue:</strong> {$reg['venue']}, {$reg['city']}<br>
    <strong>Tickets:</strong> {$reg['quantity']} &times; {$reg['ticket_type_name']}<br>
    <strong>Total Paid:</strong> {$reg['total_amount']}
</div>
<p>Your electronic tickets are now active and ready for check-in at the gate.</p>
<p><a class="btn" href="{$ticketUrl}">Download E-Tickets (PDF)</a></p>
<p>Please carry a printed copy or present the barcode on your mobile device at the entrance.</p>
<p><strong>Refund policy if you cancel:</strong> 100% refund until {$fullUntil}; {$halfPct}% refund until {$halfUntil}; no refund after that (less than {$halfHours} hours before the event).</p>
HTML;
    send_app_mail($reg['user_email'], $reg['user_name'], $subject, $html);
}

function mail_booking_rejected(array $reg, string $reason): void
{
    $subject = 'Booking Update: #' . $reg['booking_ref'];
    $html = <<<HTML
<p>Hello <strong>{$reg['user_name']}</strong>,</p>
<p>Your booking <code>{$reg['booking_ref']}</code> for <strong>{$reg['event_title']}</strong> could not be approved.</p>
<div class="meta-box">
    <strong>Reason:</strong> {$reason}<br>
    <strong>Status:</strong> Rejected &amp; Refunded
</div>
<p>If you made a card payment, the total amount has been refunded to your card.</p>
<p>If you have any questions, please contact our support team.</p>
HTML;
    send_app_mail($reg['user_email'], $reg['user_name'], $subject, $html);
}

function mail_booking_cancelled(array $reg, string $reason, ?array $refund = null): void
{
    $subject = 'Booking Cancelled: #' . $reg['booking_ref'];
    $refundLine = e(refund_summary($refund));
    $html = <<<HTML
<p>Hello <strong>{$reg['user_name']}</strong>,</p>
<p>Your booking <code>{$reg['booking_ref']}</code> for <strong>{$reg['event_title']}</strong> has been cancelled.</p>
<div class="meta-box">
    <strong>Note:</strong> {$reason}<br>
    <strong>Status:</strong> Cancelled<br>
    <strong>Refund:</strong> {$refundLine}
</div>
<p>All held seats have been released back to the event capacity.</p>
HTML;
    send_app_mail($reg['user_email'], $reg['user_name'], $subject, $html);
}
