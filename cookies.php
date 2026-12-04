<?php
require __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Cookie Policy';
$activeNav = 'cookies';
require __DIR__ . '/includes/header.php';
?>

<!-- Cookie Policy Header -->
<div class="border-b border-slate-200 bg-white py-12 sm:py-16">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
            Transparency &amp; Cookies
        </span>
        <h1 class="mt-4 text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900">Cookie Policy</h1>
        <p class="mt-2 text-xs sm:text-sm text-slate-500">
            Effective Date: November 18, 2026 &middot; Version 1.8
        </p>
    </div>
</div>

<!-- Main Policy Content -->
<div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
    <div class="prose prose-slate max-w-none space-y-10 text-slate-700 text-sm sm:text-base leading-relaxed">
        
        <!-- Summary Callout -->
        <div class="rounded-2xl bg-slate-50 p-6 border border-slate-200 text-xs sm:text-sm text-slate-800 not-prose space-y-2">
            <div class="font-bold flex items-center gap-2 text-slate-900 text-sm">
                <svg class="h-5 w-5 text-blue-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Zero Intrusive Tracking Guarantee</span>
            </div>
            <p>
                TicketNest uses strictly minimal, functional cookies necessary to keep your account signed in, protect against fraud and CSRF forgery, and maintain your 30-minute seat reservation during checkout. We do not use third-party cross-site advertising trackers.
            </p>
        </div>

        <!-- Section 1 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">1. What Are Cookies?</h2>
            <p>
                Cookies are small text data files placed on your computer, tablet, or smartphone by websites you visit. They are universally employed by modern web applications to enable user sessions, preserve shopping carts, secure form transactions, and remember interface preferences.
            </p>
        </section>

        <!-- Section 2 -->
        <section class="space-y-4">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">2. Cookies Deployed by TicketNest</h2>
            <p>
                The table below details all cookies used across our platform:
            </p>

            <div class="overflow-x-auto not-prose">
                <table class="w-full text-left text-xs border border-slate-200 rounded-2xl overflow-hidden bg-white shadow-xs">
                    <thead class="bg-slate-100 text-slate-700 font-bold uppercase tracking-wider text-[11px] border-b border-slate-200">
                        <tr>
                            <th class="p-3.5">Cookie Identifier</th>
                            <th class="p-3.5">Classification</th>
                            <th class="p-3.5">Lifespan</th>
                            <th class="p-3.5">Specific Purpose</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600">
                        <tr>
                            <td class="p-3.5 font-mono font-semibold text-slate-900">ticketnest_session</td>
                            <td class="p-3.5"><span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Essential</span></td>
                            <td class="p-3.5">Session / 24 Hours</td>
                            <td class="p-3.5">Preserves secure authenticated member sessions and user role state. Stored with <code>HttpOnly</code> and <code>SameSite=Lax</code> flags.</td>
                        </tr>
                        <tr>
                            <td class="p-3.5 font-mono font-semibold text-slate-900">csrf</td>
                            <td class="p-3.5"><span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Essential</span></td>
                            <td class="p-3.5">Session</td>
                            <td class="p-3.5">Cryptographic token preventing Cross-Site Request Forgery on booking, checkout, and profile forms.</td>
                        </tr>
                        <tr>
                            <td class="p-3.5 font-mono font-semibold text-slate-900">seat_hold_timer</td>
                            <td class="p-3.5"><span class="inline-flex rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-bold text-blue-800">Functional</span></td>
                            <td class="p-3.5">15 Minutes</td>
                            <td class="p-3.5">Maintains the synchronized real-time countdown timer while reserving your tickets during payment.</td>
                        </tr>
                        <tr>
                            <td class="p-3.5 font-mono font-semibold text-slate-900">cookie_consent</td>
                            <td class="p-3.5"><span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700">Preference</span></td>
                            <td class="p-3.5">1 Year</td>
                            <td class="p-3.5">Remembers that you have reviewed and dismissed the cookie disclosure notice.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Section 3 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">3. Managing &amp; Disabling Cookies</h2>
            <p>
                You can configure or adjust your web browser settings to block, delete, or notify you about cookies at any time:
            </p>
            <ul class="list-disc list-inside space-y-1.5 ml-2 text-slate-600">
                <li><strong>Google Chrome:</strong> Settings &rarr; Privacy and security &rarr; Third-party cookies.</li>
                <li><strong>Mozilla Firefox:</strong> Settings &rarr; Privacy &amp; Security &rarr; Cookies and Site Data.</li>
                <li><strong>Apple Safari:</strong> Preferences &rarr; Privacy &rarr; Manage Website Data.</li>
                <li><strong>Microsoft Edge:</strong> Settings &rarr; Cookies and site permissions &rarr; Manage and delete cookies.</li>
            </ul>
            <p class="text-xs text-slate-500 mt-2">
                <em>Note: If you disable Strictly Necessary session cookies, you will not be able to log in to your account or complete checkout, as user authentication requires secure session tokens.</em>
            </p>
        </section>

        <!-- Section 4 -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">4. Inquiries &amp; Questions</h2>
            <p>
                For further information on our cookie practices and how your data is handled, please review our <a href="<?= e(url('privacy.php')) ?>" class="text-blue-600 font-semibold hover:underline">Privacy Policy</a> or reach out through our <a href="<?= e(url('contact.php')) ?>" class="text-blue-600 font-semibold hover:underline">Contact Form</a>.
            </p>
        </section>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
