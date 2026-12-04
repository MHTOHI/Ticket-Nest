<?php
require __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Terms & Conditions';
$activeNav = 'terms';
require __DIR__ . '/includes/header.php';
?>

<!-- Terms Header -->
<div class="border-b border-slate-200 bg-white py-12 sm:py-16">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
            Terms of Service
        </span>
        <h1 class="mt-4 text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">Terms &amp; Conditions</h1>
        <p class="mt-2 text-xs sm:text-sm text-slate-500">
            Effective Date: November 18, 2026 &middot; Version 2.2
        </p>
    </div>
</div>

<!-- Main Terms Document Body -->
<div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
    <div class="prose prose-slate max-w-none space-y-10 text-slate-700 text-sm sm:text-base leading-relaxed">
        
        <!-- Callout Banner -->
        <div class="rounded-2xl bg-slate-100 p-6 border border-slate-200 text-xs sm:text-sm text-slate-800 not-prose space-y-2">
            <div class="font-bold flex items-center gap-2 text-slate-900 text-sm">
                <svg class="h-5 w-5 text-slate-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Important Agreement Notice</span>
            </div>
            <p>
                By creating an account, reserving seats, or purchasing tickets on <strong>TicketNest</strong>, you agree to be bound by these Terms and Conditions. Please review them thoroughly before completing any ticket booking.
            </p>
        </div>

        <!-- Section 1 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">1. User Accounts &amp; Eligibility</h2>
            <p>
                To purchase tickets or access member features, you must create a verified TicketNest account. You agree to:
            </p>
            <ul class="list-disc list-inside space-y-1.5 ml-2 text-slate-600">
                <li>Provide accurate, current, and complete personal registration information.</li>
                <li>Maintain the confidentiality of your account credentials and password.</li>
                <li>Notify TicketNest immediately if you detect unauthorized access or security breaches.</li>
                <li>Refrain from registering duplicate or automated bot accounts designed to bypass tier purchase limits.</li>
            </ul>
        </section>

        <!-- Section 2 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">2. Ticket Booking &amp; The 15-Minute Seat Hold</h2>
            <p>
                When selecting ticket tiers and beginning checkout:
            </p>
            <ul class="list-disc list-inside space-y-1.5 ml-2 text-slate-600">
                <li><strong>Temporary Seat Hold:</strong> Selected tickets are held exclusively for your session for a strict duration of fifteen (15) minutes. During this period, the inventory cannot be claimed by other buyers.</li>
                <li><strong>Hold Expiration:</strong> If payment is not finalized and confirmed before the hold timer reaches zero (00:00), the reservation automatically lapses and the tickets return to public sale.</li>
                <li><strong>Transparent Pricing:</strong> TicketNest charges the exact face value of selected ticket tiers. No drip pricing, undisclosed checkout fees, or hidden processing markups are added.</li>
            </ul>
        </section>

        <!-- Section 3 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">3. Digital Pass Presentation &amp; Venue Admission</h2>
            <p>
                Admission to any event requires presentation of a valid TicketNest cryptographic pass:
            </p>
            <ul class="list-disc list-inside space-y-1.5 ml-2 text-slate-600">
                <li><strong>Single Entry Token:</strong> Each ticket possesses an individual, unique cryptographic code and scannable QR matrix. The code grants exactly one (1) entry into the venue.</li>
                <li><strong>Turnstile Check-In:</strong> Upon scanning by authorized gate staff, the ticket status is marked as "Checked In". Subsequent attempts to present the same barcode will be flagged as duplicate and rejected.</li>
                <li><strong>Identification:</strong> Organizers and security personnel reserve the right to cross-reference the attendee name printed on the pass with a government-issued photo ID.</li>
            </ul>
        </section>

        <!-- Section 4 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">4. Anti-Scalping &amp; Unauthorized Resale</h2>
            <p>
                TicketNest strictly protects fans and artists from predatory ticket scalping:
            </p>
            <ul class="list-disc list-inside space-y-1.5 ml-2 text-slate-600">
                <li>Reselling, auctioning, or offering tickets for commercial profit above the original face value is strictly prohibited.</li>
                <li>Any ticket found to be advertised on predatory unauthorized secondary markets may be voided immediately without notice or refund.</li>
                <li>Users utilizing automated software, scrapers, or scripts to hoard tickets will have their accounts banned and transactions reversed.</li>
            </ul>
        </section>

        <!-- Section 5 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">5. Event Cancellations, Postponements &amp; Refunds</h2>
            <p>
                In the event of schedule changes:
            </p>
            <ul class="list-disc list-inside space-y-1.5 ml-2 text-slate-600">
                <li><strong>Official Cancellations:</strong> If an event is cancelled by the organizer, 100% full refunds will be automatically returned to the original payment method without penalty deductions.</li>
                <li><strong>Rescheduling:</strong> If an event date or venue is postponed, your pass remains valid for the newly announced date. Attendees unable to attend the rescheduled date may request a refund within fourteen (14) days of notice.</li>
                <li><strong>Attendee Voluntary Cancellations:</strong> You can cancel a paid booking from your account until the event starts. Cancelling 36 hours or more before the start gives a 100% refund; between 36 and 24 hours before gives a 50% refund; less than 24 hours before gives no refund.</li>
                <li><strong>Unpaid Bookings:</strong> A booking holds its seats for 30 minutes. If payment is not completed in that time the booking expires and the seats are released.</li>
            </ul>
        </section>

        <!-- Section 6 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">6. Attendee Conduct &amp; Venue Rules</h2>
            <p>
                Attendees must comply with all venue safety standards, age restrictions, and security screening protocols. Event organizers retain the legal authority to refuse admission or eject any attendee exhibiting disruptive, intoxicated, or unlawful behavior without refund.
            </p>
        </section>

        <!-- Section 7 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">7. Limitation of Liability</h2>
            <p>
                TicketNest provides ticketing facilitation software. While we ensure high-availability server operations and cryptographic gate verification, TicketNest is not liable for artist cancellations, venue physical safety incidents, personal property loss, or force majeure events beyond our reasonable control.
            </p>
        </section>

        <!-- Section 8 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">8. Contact &amp; Dispute Resolution</h2>
            <p>
                If you have disputes or questions concerning these Terms, please reach out to our legal compliance department through our <a href="<?= e(url('contact.php')) ?>" class="text-blue-600 font-semibold hover:underline">Contact Portal</a> or via email at <strong>legal@ticketnest.test</strong>.
            </p>
        </section>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
