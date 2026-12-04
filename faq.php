<?php
require __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Frequently Asked Questions (FAQ)';
$activeNav = 'faq';
require __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner -->
<section class="bg-slate-900 text-white py-14 sm:py-20 relative overflow-hidden">
    <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 text-center">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-600/20 px-3.5 py-1 text-xs font-semibold text-blue-300 ring-1 ring-blue-500/30">
            Help Center &amp; Knowledge Base
        </span>
        <h1 class="mt-4 text-3xl sm:text-5xl font-extrabold tracking-tight text-white">
            Frequently Asked Questions
        </h1>
        <p class="mt-4 text-sm sm:text-base text-slate-300 max-w-xl mx-auto leading-relaxed">
            Everything you need to know about booking passes, the 30-minute seat hold, payment processing, and digital gate check-ins.
        </p>

        <!-- Search Bar -->
        <div class="mt-8 max-w-md mx-auto">
            <div class="relative">
                <input type="text" id="faqSearch" placeholder="Search questions (e.g., refund, seat hold, QR code)..."
                       class="w-full rounded-2xl border border-slate-700 bg-slate-800/90 py-3.5 pl-11 pr-4 text-sm text-white placeholder-slate-400 focus:border-blue-500 focus:bg-slate-800 focus:outline-none focus:ring-1 focus:ring-blue-500">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Main FAQ Container -->
<div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-12 lg:py-16 space-y-12">
    
    <!-- Section 1: Ticket Booking & Seat Holds -->
    <div class="faq-category space-y-4">
        <div class="flex items-center gap-3 border-b border-slate-200 pb-3">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 font-bold text-xs">
                01
            </div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Ticket Booking &amp; Seat Holds</h2>
        </div>

        <div class="space-y-3">
            <!-- FAQ Item -->
            <details class="faq-item group rounded-2xl bg-white p-5 border border-slate-200 shadow-xs open:ring-1 open:ring-slate-300 transition">
                <summary class="flex cursor-pointer items-center justify-between font-bold text-slate-900 text-sm list-none">
                    <span>How does the 30-minute payment window work?</span>
                    <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 group-open:rotate-180 transition-transform">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>
                <div class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                    The moment you select ticket quantities and click "Hold Seats &amp; Continue", those tickets are immediately removed from general inventory and reserved exclusively for you for 30 minutes. A live countdown timer shows how much time remains. If you complete payment before the timer reaches zero, the booking is confirmed and the tickets are yours. If the timer expires, the booking expires and the seats are released automatically so other attendees can book them.
                </div>
            </details>

            <!-- FAQ Item -->
            <details class="faq-item group rounded-2xl bg-white p-5 border border-slate-200 shadow-xs open:ring-1 open:ring-slate-300 transition">
                <summary class="flex cursor-pointer items-center justify-between font-bold text-slate-900 text-sm list-none">
                    <span>Can I purchase multiple tickets and assign names to each guest?</span>
                    <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 group-open:rotate-180 transition-transform">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>
                <div class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                    Yes! When you select multiple tickets (e.g. 3 or 4 passes), TicketNest automatically prompts you for each attendee's full name. Each attendee receives their own unique cryptographic QR ticket code under your primary order so every guest can enter the gate independently.
                </div>
            </details>

            <!-- FAQ Item -->
            <details class="faq-item group rounded-2xl bg-white p-5 border border-slate-200 shadow-xs open:ring-1 open:ring-slate-300 transition">
                <summary class="flex cursor-pointer items-center justify-between font-bold text-slate-900 text-sm list-none">
                    <span>Are there any hidden service fees or convenience charges added at checkout?</span>
                    <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 group-open:rotate-180 transition-transform">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>
                <div class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                    No. TicketNest operates with 100% price transparency. The price displayed on the tier breakdown is the exact total charged to your card. No surprise convenience fees, processing charges, or drip pricing.
                </div>
            </details>
        </div>
    </div>

    <!-- Section 2: Digital Passes & Gate Entry -->
    <div class="faq-category space-y-4">
        <div class="flex items-center gap-3 border-b border-slate-200 pb-3">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 font-bold text-xs">
                02
            </div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Gate Entry &amp; Turnstile QR Passes</h2>
        </div>

        <div class="space-y-3">
            <!-- FAQ Item -->
            <details class="faq-item group rounded-2xl bg-white p-5 border border-slate-200 shadow-xs open:ring-1 open:ring-slate-300 transition">
                <summary class="flex cursor-pointer items-center justify-between font-bold text-slate-900 text-sm list-none">
                    <span>Do I need to print my tickets on paper?</span>
                    <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 group-open:rotate-180 transition-transform">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>
                <div class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                    No physical printout is necessary! You can simply open your booking in your TicketNest account on your phone and present the high-contrast QR code directly at the venue gate turnstile. However, if you prefer paper, a crisp downloadable PDF pass is provided in your account with full print layout.
                </div>
            </details>

            <!-- FAQ Item -->
            <details class="faq-item group rounded-2xl bg-white p-5 border border-slate-200 shadow-xs open:ring-1 open:ring-slate-300 transition">
                <summary class="flex cursor-pointer items-center justify-between font-bold text-slate-900 text-sm list-none">
                    <span>How does gate turnstile check-in work?</span>
                    <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 group-open:rotate-180 transition-transform">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>
                <div class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                    Event staff use TicketNest's integrated gate scanner tool (<a href="<?= e(url('admin/checkin.php')) ?>" class="text-blue-600 font-semibold hover:underline">admin/checkin.php</a>) via camera stream or barcode reader. When your QR code is scanned, the server instantly verifies validity in &lt; 0.4 seconds, checks off the attendee, and marks the pass as used to prevent duplicate entry attempts.
                </div>
            </details>

            <!-- FAQ Item -->
            <details class="faq-item group rounded-2xl bg-white p-5 border border-slate-200 shadow-xs open:ring-1 open:ring-slate-300 transition">
                <summary class="flex cursor-pointer items-center justify-between font-bold text-slate-900 text-sm list-none">
                    <span>What happens if someone screenshots or photocopies my ticket?</span>
                    <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 group-open:rotate-180 transition-transform">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>
                <div class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                    Every ticket has a single-use cryptographic token. As soon as the first scan is recorded at the venue gate, the ticket status changes to "Checked-In" with an exact timestamp. Any subsequent scan of the same barcode triggers an immediate red alert on the gate scanner: <em>"ALREADY USED: Checked in at HH:MM"</em>. Never share your pass with strangers.
                </div>
            </details>
        </div>
    </div>

    <!-- Section 3: Payments & Refunds -->
    <div class="faq-category space-y-4">
        <div class="flex items-center gap-3 border-b border-slate-200 pb-3">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-600 font-bold text-xs">
                03
            </div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Payments, Security &amp; Refunds</h2>
        </div>

        <div class="space-y-3">
            <!-- FAQ Item -->
            <details class="faq-item group rounded-2xl bg-white p-5 border border-slate-200 shadow-xs open:ring-1 open:ring-slate-300 transition">
                <summary class="flex cursor-pointer items-center justify-between font-bold text-slate-900 text-sm list-none">
                    <span>What payment cards are supported and how are they processed?</span>
                    <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 group-open:rotate-180 transition-transform">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>
                <div class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                    We accept Visa, Mastercard, American Express, and Discover. Payment transactions are verified with Luhn checksum validation and bank-standard 256-bit TLS encryption. Full card numbers are never stored in our application database; only masked tokens (card brand and last 4 digits) are retained for receipt generation.
                </div>
            </details>

            <!-- FAQ Item -->
            <details class="faq-item group rounded-2xl bg-white p-5 border border-slate-200 shadow-xs open:ring-1 open:ring-slate-300 transition">
                <summary class="flex cursor-pointer items-center justify-between font-bold text-slate-900 text-sm list-none">
                    <span>What happens if an event is cancelled or postponed?</span>
                    <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 group-open:rotate-180 transition-transform">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>
                <div class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                    If an organizer officially cancels an event, all confirmed bookings are automatically voided and 100% full refunds are issued to the original payment method without any penalty deductions. Attendees receive an email notification detailing the cancellation and refund transaction reference.
                </div>
            </details>

            <!-- FAQ Item -->
            <details class="faq-item group rounded-2xl bg-white p-5 border border-slate-200 shadow-xs open:ring-1 open:ring-slate-300 transition">
                <summary class="flex cursor-pointer items-center justify-between font-bold text-slate-900 text-sm list-none">
                    <span>How much do I get back if I cancel my own booking?</span>
                    <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 group-open:rotate-180 transition-transform">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>
                <div class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                    It depends on how long before the event start you cancel a paid booking: 36 hours or more before the start you get a 100% refund; between 36 and 24 hours before you get 50% back; less than 24 hours before the start there is no refund. The exact deadlines for your event, and the refund amount and reference, are shown on your booking page under "Payment &amp; Refund Transactions".
                </div>
            </details>

            <!-- FAQ Item -->
            <details class="faq-item group rounded-2xl bg-white p-5 border border-slate-200 shadow-xs open:ring-1 open:ring-slate-300 transition">
                <summary class="flex cursor-pointer items-center justify-between font-bold text-slate-900 text-sm list-none">
                    <span>Can I cancel or transfer my booking if I can no longer attend?</span>
                    <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 group-open:rotate-180 transition-transform">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>
                <div class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                    Refund eligibility depends on the organizer's event policy. In general, cancellations requested at least 48 hours prior to event start may be submitted to support. Attendee names can also be reassigned by contacting support or your event administrator.
                </div>
            </details>
        </div>
    </div>

    <!-- Section 4: Account & Security -->
    <div class="faq-category space-y-4">
        <div class="flex items-center gap-3 border-b border-slate-200 pb-3">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-800 font-bold text-xs">
                04
            </div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Account, Privacy &amp; Security</h2>
        </div>

        <div class="space-y-3">
            <!-- FAQ Item -->
            <details class="faq-item group rounded-2xl bg-white p-5 border border-slate-200 shadow-xs open:ring-1 open:ring-slate-300 transition">
                <summary class="flex cursor-pointer items-center justify-between font-bold text-slate-900 text-sm list-none">
                    <span>How do I reset my password if I forget it?</span>
                    <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 group-open:rotate-180 transition-transform">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>
                <div class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                    Visit the <a href="<?= e(url('forgot_password.php')) ?>" class="text-blue-600 font-semibold hover:underline">Forgot Password</a> page, enter your registered email address, and an automated cryptographic reset link valid for 1 hour will be generated. Follow the instructions to choose a new password.
                </div>
            </details>

            <!-- FAQ Item -->
            <details class="faq-item group rounded-2xl bg-white p-5 border border-slate-200 shadow-xs open:ring-1 open:ring-slate-300 transition">
                <summary class="flex cursor-pointer items-center justify-between font-bold text-slate-900 text-sm list-none">
                    <span>How does TicketNest protect my personal data?</span>
                    <span class="ml-4 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 group-open:rotate-180 transition-transform">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>
                <div class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                    We adhere to rigorous data privacy principles. User passwords use Bcrypt hashing with high work factors. Sensitive inputs are sanitized to prevent XSS and SQL injection. Personal information is only shared with organizers strictly for the event attendee manifest and is never sold to third-party ad networks. Read our full <a href="<?= e(url('privacy.php')) ?>" class="text-blue-600 font-semibold hover:underline">Privacy Policy</a>.
                </div>
            </details>
        </div>
    </div>

    <!-- Bottom Contact Callout -->
    <div class="rounded-3xl bg-slate-900 p-8 sm:p-10 text-white text-center space-y-4">
        <h3 class="text-xl sm:text-2xl font-extrabold text-white">Still have questions?</h3>
        <p class="text-xs sm:text-sm text-slate-300 max-w-md mx-auto leading-relaxed">
            Our support team is available to assist you with booking inquiries, payment troubleshooting, or organizer questions.
        </p>
        <div class="pt-2">
            <a href="<?= e(url('contact.php')) ?>" 
               class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-6 py-3 text-xs sm:text-sm font-bold text-white shadow hover:bg-blue-500 transition duration-150 active:scale-[0.98]">
                Contact Support Team
            </a>
        </div>
    </div>

</div>

<!-- Client-Side Real-Time FAQ Search Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    var search = document.getElementById('faqSearch');
    if (!search) return;

    var items = document.querySelectorAll('.faq-item');
    var categories = document.querySelectorAll('.faq-category');

    search.addEventListener('input', function () {
        var q = search.value.trim().toLowerCase();
        
        items.forEach(function (item) {
            var text = item.textContent.toLowerCase();
            if (q === '' || text.indexOf(q) !== -1) {
                item.style.display = '';
                if (q !== '') item.open = true;
            } else {
                item.style.display = 'none';
            }
        });

        categories.forEach(function (cat) {
            var visibleInCat = cat.querySelectorAll('.faq-item:not([style*="display: none"])');
            cat.style.display = (visibleInCat.length === 0 && q !== '') ? 'none' : '';
        });
    });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
