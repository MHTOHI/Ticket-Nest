</main>

<!-- Modern Comprehensive Footer -->
<footer class="mt-20 border-t border-slate-200 bg-white text-slate-600">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-16 pb-12">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10">
            
            <!-- Brand & Mission Column (Col 1) -->
            <div class="space-y-4">
                <a href="<?= e(url('index.php')) ?>" class="inline-flex items-center gap-3">
                    <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="TicketNest Logo" class="h-9 w-auto" width="180" height="36" style="height: 36px; width: auto; max-height: 36px;">
                </a>
                <p class="text-xs text-slate-500 leading-relaxed">
                    The modern event management and digital ticketing platform. Discover concerts, tech conferences, educational workshops, and festivals with instant verified digital passes.
                </p>
                <div class="pt-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-700 border border-slate-200">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        256-bit SSL Encrypted Ticketing
                    </span>
                </div>
            </div>

            <!-- Explore Links (Col 2) -->
            <div class="space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">Explore Events</h4>
                <ul class="space-y-2.5 text-xs text-slate-600">
                    <li><a href="<?= e(url('index.php?category=1#events')) ?>" class="hover:text-slate-900 transition">Live Concerts &amp; Music</a></li>
                    <li><a href="<?= e(url('index.php?category=2#events')) ?>" class="hover:text-slate-900 transition">Tech Conferences &amp; Summits</a></li>
                    <li><a href="<?= e(url('index.php?category=3#events')) ?>" class="hover:text-slate-900 transition">Hands-on Workshops</a></li>
                    <li><a href="<?= e(url('index.php?category=4#events')) ?>" class="hover:text-slate-900 transition">Sports &amp; Marathons</a></li>
                    <li><a href="<?= e(url('index.php?category=5#events')) ?>" class="hover:text-slate-900 transition">Food &amp; Cultural Festivals</a></li>
                </ul>
            </div>

            <!-- Company & Help (Col 3) -->
            <div class="space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">Company &amp; Help</h4>
                <ul class="space-y-2.5 text-xs text-slate-600">
                    <li><a href="<?= e(url('about.php')) ?>" class="hover:text-slate-900 transition">About TicketNest</a></li>
                    <li><a href="<?= e(url('faq.php')) ?>" class="hover:text-slate-900 transition">Frequently Asked Questions</a></li>
                    <li><a href="<?= e(url('contact.php')) ?>" class="hover:text-slate-900 transition">Contact Support Team</a></li>
                    <li><a href="<?= e(url('index.php#how-it-works')) ?>" class="hover:text-slate-900 transition">How Ticketing Works</a></li>
                    <li><a href="<?= e(url('admin/checkin.php')) ?>" class="hover:text-slate-900 transition">Gate Scanner Portal</a></li>
                </ul>
            </div>

            <!-- Account & Portal (Col 4) -->
            <div class="space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">Account &amp; Passes</h4>
                <ul class="space-y-2.5 text-xs text-slate-600">
                    <?php if (current_user()): ?>
                        <li><a href="<?= e(url('user/index.php')) ?>" class="hover:text-slate-900 transition">My Bookings &amp; Passes</a></li>
                        <li><a href="<?= e(url('user/profile.php')) ?>" class="hover:text-slate-900 transition">Account Profile</a></li>
                    <?php else: ?>
                        <li><a href="<?= e(url('login.php')) ?>" class="hover:text-slate-900 transition">Sign In to Account</a></li>
                        <li><a href="<?= e(url('register.php')) ?>" class="hover:text-slate-900 transition">Create Free Account</a></li>
                    <?php endif; ?>
                    <li><a href="<?= e(url('admin/index.php')) ?>" class="hover:text-slate-900 transition">Organizer Dashboard</a></li>
                    <li><a href="<?= e(url('forgot_password.php')) ?>" class="hover:text-slate-900 transition">Forgot Password?</a></li>
                </ul>
            </div>

            <!-- Legal & Trust (Col 5) -->
            <div class="space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">Legal &amp; Privacy</h4>
                <ul class="space-y-2.5 text-xs text-slate-600">
                    <li><a href="<?= e(url('privacy.php')) ?>" class="hover:text-slate-900 transition">Privacy Policy</a></li>
                    <li><a href="<?= e(url('terms.php')) ?>" class="hover:text-slate-900 transition">Terms &amp; Conditions</a></li>
                    <li><a href="<?= e(url('cookies.php')) ?>" class="hover:text-slate-900 transition">Cookie Policy</a></li>
                </ul>
                <div class="pt-2 text-[11px] text-slate-500 space-y-1">
                    <div class="font-bold text-slate-700">100% Guaranteed Admissions</div>
                    <div>Tamper-proof cryptographic pass verification at turnstiles.</div>
                </div>
            </div>

        </div>

        <!-- Bottom Bar -->
        <div class="mt-12 pt-8 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
            <div>
                &copy; <?= date('Y') ?> <strong class="text-slate-800"><?= e(APP_NAME) ?></strong>. All rights reserved.
            </div>
            
            <div class="flex flex-wrap items-center justify-center gap-4 text-slate-500">
                <a href="<?= e(url('privacy.php')) ?>" class="hover:text-slate-900 transition">Privacy</a>
                <span>&middot;</span>
                <a href="<?= e(url('terms.php')) ?>" class="hover:text-slate-900 transition">Terms</a>
                <span>&middot;</span>
                <a href="<?= e(url('cookies.php')) ?>" class="hover:text-slate-900 transition">Cookies</a>
                <span>&middot;</span>
                <span class="inline-flex items-center gap-1.5 text-emerald-700 font-medium">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span> System Operational
                </span>
            </div>
        </div>
    </div>
</footer>

<!-- Subtle Cookie Consent Notice Banner -->
<div id="cookieConsentBanner" class="hidden fixed bottom-4 right-4 max-w-sm rounded-2xl bg-slate-900 p-4 text-white shadow-2xl border border-slate-800 z-50 transition-all">
    <div class="flex items-start gap-3">
        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-600/30 text-blue-400 shrink-0 mt-0.5">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <div class="flex-1 text-xs">
            <p class="text-slate-300 leading-relaxed">
                We use strictly essential cookies for secure authentication, seat holds, and CSRF defense.
            </p>
            <div class="mt-3 flex items-center gap-3">
                <button type="button" id="acceptCookieBtn" class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-blue-500 transition">
                    Accept All
                </button>
                <a href="<?= e(url('cookies.php')) ?>" class="text-xs text-slate-400 hover:text-white underline">
                    Read Policy
                </a>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    try {
        if (!localStorage.getItem('ticketnest_cookie_ack')) {
            var banner = document.getElementById('cookieConsentBanner');
            if (banner) {
                banner.classList.remove('hidden');
                var btn = document.getElementById('acceptCookieBtn');
                if (btn) {
                    btn.addEventListener('click', function () {
                        localStorage.setItem('ticketnest_cookie_ack', '1');
                        banner.classList.add('hidden');
                    });
                }
            }
        }
    } catch (e) {}
})();
</script>

<!-- App Core Vanilla JavaScript -->
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
