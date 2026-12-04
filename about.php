<?php
require __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'About Us';
$activeNav = 'about';
require __DIR__ . '/includes/header.php';
?>

<!-- Hero Header Section -->
<section class="relative overflow-hidden bg-slate-900 text-white py-16 sm:py-24">
    <div class="absolute inset-0 z-0 opacity-20">
        <img src="https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=1600&q=80" 
             alt="Live audience at tech event" 
             class="h-full w-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-b from-slate-950 via-slate-900/90 to-slate-900"></div>
    </div>

    <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 text-center">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-600/20 px-3.5 py-1 text-xs font-semibold text-blue-300 ring-1 ring-blue-500/30">
            About TicketNest
        </span>
        <h1 class="mt-4 text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-white max-w-4xl mx-auto leading-tight">
            Connecting People Through Unforgettable Live Experiences
        </h1>
        <p class="mt-6 text-base sm:text-lg text-slate-300 max-w-2xl mx-auto leading-relaxed">
            TicketNest is a modern event management and digital ticketing platform engineered for seamless seat reservation, instant cryptographic e-passes, and friction-free gate check-ins.
        </p>

        <!-- Quick Stats Strip -->
        <div class="mt-12 grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6 max-w-4xl mx-auto text-left">
            <div class="rounded-2xl bg-white/5 p-5 border border-white/10 backdrop-blur">
                <div class="text-2xl sm:text-3xl font-extrabold text-white">50,000+</div>
                <div class="mt-1 text-xs font-medium text-slate-400">Verified Passes Issued</div>
            </div>
            <div class="rounded-2xl bg-white/5 p-5 border border-white/10 backdrop-blur">
                <div class="text-2xl sm:text-3xl font-extrabold text-blue-400">120+</div>
                <div class="mt-1 text-xs font-medium text-slate-400">Concerts &amp; Summits</div>
            </div>
            <div class="rounded-2xl bg-white/5 p-5 border border-white/10 backdrop-blur">
                <div class="text-2xl sm:text-3xl font-extrabold text-emerald-400">99.98%</div>
                <div class="mt-1 text-xs font-medium text-slate-400">Gate Scan Reliability</div>
            </div>
            <div class="rounded-2xl bg-white/5 p-5 border border-white/10 backdrop-blur">
                <div class="text-2xl sm:text-3xl font-extrabold text-sky-400">&lt; 0.5s</div>
                <div class="mt-1 text-xs font-medium text-slate-400">Turnstile Scan Speed</div>
            </div>
        </div>
    </div>
</section>

<!-- Mission & Vision Section -->
<section class="py-16 sm:py-20 bg-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            
            <div class="lg:col-span-6 space-y-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Our Purpose</span>
                    <h2 class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        Built to eliminate ticketing anxiety for attendees and organizers alike.
                    </h2>
                </div>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Ticketing should be exciting, not stressful. For years, attendees struggled with crash-prone checkout carts, hidden surprise fees, counterfeit paper stubs, and sluggish turnstiles.
                </p>
                <p class="text-sm text-slate-600 leading-relaxed">
                    We created <strong>TicketNest</strong> with a clear mission: provide transparent pricing, real-time seat hold protection during payment, and high-speed cryptographic gate scanning that lets fans enter venues without queues.
                </p>

                <div class="pt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex items-start gap-3 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600 text-white shrink-0">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-slate-900">Zero Hidden Surcharges</h4>
                            <p class="text-xs text-slate-500 mt-0.5">The price you see on tier selection is the price you pay at checkout.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-600 text-white shrink-0">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-slate-900">15-Min Guaranteed Hold</h4>
                            <p class="text-xs text-slate-500 mt-0.5">Your seats are locked to you while you enter payment details.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6 relative">
                <div class="overflow-hidden rounded-3xl bg-slate-100 border border-slate-200 shadow-xl">
                    <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1200&q=80" 
                         alt="Conference keynote speaker" 
                         class="h-full w-full object-cover">
                </div>
                <div class="absolute -bottom-6 -left-6 hidden sm:flex items-center gap-4 rounded-2xl bg-slate-900 p-5 text-white shadow-2xl border border-slate-800">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-600 font-bold text-white shrink-0">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-sm font-bold">Built for Real Scale</div>
                        <div class="text-xs text-slate-400">Handles sold-out drops without slowdowns</div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Core Platform Pillars -->
<section class="py-16 sm:py-20 bg-slate-50 border-t border-slate-200">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        
        <div class="text-center max-w-2xl mx-auto">
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">The Technology</span>
            <h2 class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Architected with Enterprise Security &amp; Speed
            </h2>
            <p class="mt-3 text-xs sm:text-sm text-slate-500">
                Four engineering principles underpin every booking and scan on TicketNest.
            </p>
        </div>

        <div class="mt-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            
            <div class="rounded-3xl bg-white p-7 border border-slate-200 shadow-sm hover:shadow-md transition">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-900 mb-5">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Cryptographic QR Passes</h3>
                <p class="mt-2 text-xs text-slate-500 leading-relaxed">
                    Every ticket is minted with a high-entropy, tamper-proof 8-character token and verifiable QR barcode preventing duplication and resale fraud.
                </p>
            </div>

            <div class="rounded-3xl bg-white p-7 border border-slate-200 shadow-sm hover:shadow-md transition">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-900 mb-5">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Live Turnstile Verification</h3>
                <p class="mt-2 text-xs text-slate-500 leading-relaxed">
                    Organizers and gate stewards use the built-in scanner camera to validate attendee passes in real time with instant duplicate-scan alerts.
                </p>
            </div>

            <div class="rounded-3xl bg-white p-7 border border-slate-200 shadow-sm hover:shadow-md transition">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-900 mb-5">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Zero-Storage Payment Vault</h3>
                <p class="mt-2 text-xs text-slate-500 leading-relaxed">
                    Full payment card numbers never touch our database servers. Verification uses Luhn validation and bank-grade TLS encryption.
                </p>
            </div>

            <div class="rounded-3xl bg-white p-7 border border-slate-200 shadow-sm hover:shadow-md transition">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-900 mb-5">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Instant PDF &amp; Wallet Passes</h3>
                <p class="mt-2 text-xs text-slate-500 leading-relaxed">
                    Attendees can download high-resolution printable PDF passes or display the live digital pass directly on any smartphone screen.
                </p>
            </div>

        </div>
    </div>
</section>

<!-- Values Section -->
<section class="py-16 sm:py-20 bg-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="rounded-3xl bg-slate-50 p-8 border border-slate-200">
                <div class="text-xs font-bold uppercase tracking-wider text-blue-600 mb-2">Pillar 01</div>
                <h3 class="text-lg font-bold text-slate-900">For Attendees</h3>
                <p class="mt-3 text-xs text-slate-600 leading-relaxed">
                    Discover hand-curated concerts, tech conferences, and workshops. Enjoy instant seat holds, transparent pricing with zero surprise checkout fees, and digital passes always available in your account.
                </p>
            </div>

            <div class="rounded-3xl bg-slate-50 p-8 border border-slate-200">
                <div class="text-xs font-bold uppercase tracking-wider text-blue-600 mb-2">Pillar 02</div>
                <h3 class="text-lg font-bold text-slate-900">For Organizers</h3>
                <p class="mt-3 text-xs text-slate-600 leading-relaxed">
                    Manage multi-tier ticket sales, inspect order revenues, download CSV attendee rosters, and equip your door stewards with camera-based turnstile check-in tools that work on any smartphone browser.
                </p>
            </div>

            <div class="rounded-3xl bg-slate-50 p-8 border border-slate-200">
                <div class="text-xs font-bold uppercase tracking-wider text-blue-600 mb-2">Pillar 03</div>
                <h3 class="text-lg font-bold text-slate-900">For Communities</h3>
                <p class="mt-3 text-xs text-slate-600 leading-relaxed">
                    Connecting artists, thought leaders, students, and enthusiasts. We provide the operational backbone that turns shared passions into vibrant, smoothly managed gatherings.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action Banner -->
<section class="py-16 bg-slate-900 text-white">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 text-center space-y-6">
        <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white">
            Ready to experience your next live event?
        </h2>
        <p class="text-sm sm:text-base text-slate-300 max-w-xl mx-auto leading-relaxed">
            Browse upcoming concerts, technology conferences, and masterclasses happening near you.
        </p>
        <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="<?= e(url('index.php')) ?>" 
               class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl bg-blue-600 px-6 py-3.5 text-sm font-bold text-white shadow hover:bg-blue-500 transition duration-150 active:scale-[0.98]">
                Explore All Events
            </a>
            <a href="<?= e(url('contact.php')) ?>" 
               class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl bg-slate-800 border border-slate-700 px-6 py-3.5 text-sm font-semibold text-slate-200 hover:bg-slate-700 transition">
                Contact Our Team
            </a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
