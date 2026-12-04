<?php
require __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Privacy Policy';
$activeNav = 'privacy';
require __DIR__ . '/includes/header.php';
?>

<!-- Policy Header -->
<div class="border-b border-slate-200 bg-white py-12 sm:py-16">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
            Legal &amp; Compliance
        </span>
        <h1 class="mt-4 text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">Privacy Policy</h1>
        <p class="mt-2 text-xs sm:text-sm text-slate-500">
            Effective Date: November 18, 2026 &middot; Version 2.4
        </p>
    </div>
</div>

<!-- Main Policy Document Body -->
<div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
    <div class="prose prose-slate max-w-none space-y-10 text-slate-700 text-sm sm:text-base leading-relaxed">
        
        <!-- Summary Callout -->
        <div class="rounded-2xl bg-blue-50/70 p-6 border border-blue-200/80 text-xs sm:text-sm text-blue-900 not-prose space-y-2">
            <div class="font-bold flex items-center gap-2 text-blue-950 text-sm">
                <svg class="h-5 w-5 text-blue-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                <span>Privacy At A Glance</span>
            </div>
            <p>
                At <strong>TicketNest</strong>, we respect your right to privacy. We only collect the data necessary to securely issue your event tickets and verify your admission at the gate. We never store raw payment card credentials, and we never sell your personal contact information to third-party ad networks.
            </p>
        </div>

        <!-- Section 1 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">1. Information We Collect</h2>
            <p>
                When you create an account, purchase event passes, or browse TicketNest, we collect the following categories of information:
            </p>
            <ul class="list-disc list-inside space-y-1.5 ml-2 text-slate-600">
                <li><strong>Account Information:</strong> Your full name, email address, optional contact telephone number, and Bcrypt-hashed password.</li>
                <li><strong>Booking &amp; Attendee Manifests:</strong> Selected ticket tiers, order quantities, attendee names for each seat, and assigned cryptographic ticket codes.</li>
                <li><strong>Payment Transaction Metadata:</strong> Gateway transaction references, card brand (e.g. Visa, Mastercard), and the last 4 digits of the card used. <em>(Note: Full 16-digit card numbers and CVV codes are tokenized and processed over secure TLS and are never stored on our database servers).</em></li>
                <li><strong>Operational &amp; Security Logs:</strong> IP address, browser user-agent, login timestamps, and rate-limiting attempt counters used exclusively for intrusion detection and account lockout defense.</li>
            </ul>
        </section>

        <!-- Section 2 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">2. How We Use Your Information</h2>
            <p>
                We use the information we collect strictly for legitimate operational purposes:
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 not-prose mt-4">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <h3 class="font-bold text-slate-900 text-sm">Ticket Delivery</h3>
                    <p class="text-xs text-slate-500 mt-1">Generating your printable PDF passes and high-contrast digital QR codes accessible in your attendee portal.</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <h3 class="font-bold text-slate-900 text-sm">Gate Admission</h3>
                    <p class="text-xs text-slate-500 mt-1">Enabling venue staff to scan and verify attendee validity at turnstiles in under half a second.</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <h3 class="font-bold text-slate-900 text-sm">Critical Notifications</h3>
                    <p class="text-xs text-slate-500 mt-1">Dispatching order confirmations, 1-hour password reset tokens, and event rescheduling alerts.</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <h3 class="font-bold text-slate-900 text-sm">Fraud &amp; Abuse Defense</h3>
                    <p class="text-xs text-slate-500 mt-1">Thwarting automated ticket scalper bots, brute-force credential stuffing, and duplicate entry attempts.</p>
                </div>
            </div>
        </section>

        <!-- Section 3 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">3. Data Sharing &amp; Third Parties</h2>
            <p>
                TicketNest does not trade, rent, or sell your personal data to data brokers or advertising platforms. Information is disclosed solely in the following limited contexts:
            </p>
            <ul class="list-disc list-inside space-y-1.5 ml-2 text-slate-600">
                <li><strong>Verified Event Organizers:</strong> Organizers of the specific event you booked receive attendee names and ticket statuses on their gate roster to admit you to the venue.</li>
                <li><strong>Payment Processors:</strong> Transaction parameters are communicated over encrypted channels to authorized payment gateways to settle charges.</li>
                <li><strong>Legal Requirements:</strong> If mandated by applicable law, subpoena, or lawful government order to protect the safety of event attendees and prevent fraud.</li>
            </ul>
        </section>

        <!-- Section 4 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">4. Security &amp; Cryptography Safeguards</h2>
            <p>
                We implement industry-standard technical measures to safeguard your information:
            </p>
            <ul class="list-disc list-inside space-y-1.5 ml-2 text-slate-600">
                <li><strong>Cryptographic Password Hashing:</strong> Passwords are encrypted using Bcrypt with salt generation and resistant work factors.</li>
                <li><strong>XSS &amp; Injection Defense:</strong> All user inputs and CSV exports undergo sanitization (including formula neutralizing against spreadsheet injection).</li>
                <li><strong>CSRF Protection:</strong> All state-changing forms require a 64-character anti-forgery cryptographic token.</li>
                <li><strong>Rate Limiting:</strong> Automatic exponential throttling on authentication and inquiry submission routes.</li>
            </ul>
        </section>

        <!-- Section 5 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">5. Data Retention &amp; Your Rights</h2>
            <p>
                You retain complete control over your personal data:
            </p>
            <ul class="list-disc list-inside space-y-1.5 ml-2 text-slate-600">
                <li><strong>Access &amp; Review:</strong> You can view and edit your profile details at any time in your <a href="<?= e(url('user/profile.php')) ?>" class="text-blue-600 font-semibold hover:underline">Account Profile</a>.</li>
                <li><strong>Order History:</strong> Your past bookings, tickets, and payment receipts are retained so you can access them whenever needed.</li>
                <li><strong>Erasure &amp; Rectification:</strong> You may request the deletion of your account and personal identifiers by contacting our data protection team, subject to mandatory accounting record retention laws.</li>
            </ul>
        </section>

        <!-- Section 6 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">6. Contacting Us About Privacy</h2>
            <p>
                If you have questions regarding this Privacy Policy or wish to exercise your data protection rights, please contact our Data Protection Officer at:
            </p>
            <div class="rounded-2xl bg-slate-50 p-5 border border-slate-200 not-prose text-xs text-slate-700 space-y-1">
                <div><strong>TicketNest Data Privacy Office</strong></div>
                <div>Email: <a href="mailto:privacy@ticketnest.test" class="text-blue-600 font-semibold hover:underline">privacy@ticketnest.test</a></div>
                <div>Inquiry Form: <a href="<?= e(url('contact.php')) ?>" class="text-blue-600 font-semibold hover:underline">Contact Support</a></div>
                <div>Headquarters: Banani C/A, Block C, Dhaka 1213, Bangladesh</div>
            </div>
        </section>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
