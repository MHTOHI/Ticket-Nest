<?php
require __DIR__ . '/includes/bootstrap.php';

$clientIp = client_ip();
$errors = [];
$success = false;

$name = '';
$email = '';
$subject = '';
$message = '';

if ($user = current_user()) {
    $name = $user['name'];
    $email = $user['email'];
}

if (is_post()) {
    verify_csrf();

    $name = post('name');
    $email = strtolower(post('email'));
    $subject = post('subject');
    $message = post('message');

    // Rate limit contact submissions: max 5 messages per 15 mins per IP
    if (is_login_rate_limited($pdo, $clientIp, 'contact_submit')) {
        $errors['rate'] = 'Too many messages sent from this network. Please wait a few minutes before trying again.';
    }

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['name'] = 'Full name must be between 2 and 100 characters.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if (empty($subject)) {
        $errors['subject'] = 'Please select an inquiry subject.';
    }

    if (mb_strlen($message) < 10 || mb_strlen($message) > 3000) {
        $errors['message'] = 'Message must be between 10 and 3,000 characters.';
    }

    if (empty($errors)) {
        record_login_failure($pdo, $clientIp, 'contact_submit');

        $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, subject, message, status) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $email, $subject, $message, 'unread']);

        $success = true;
        // Clear message fields on success
        $message = '';
        $subject = '';
        flash('success', 'Thank you! Your message has been safely received. Our support team will get back to you shortly.');
    }
}

$pageTitle = 'Contact Us';
$activeNav = 'contact';
require __DIR__ . '/includes/header.php';
?>

<!-- Header Banner -->
<section class="bg-slate-900 text-white py-14 sm:py-20 relative overflow-hidden">
    <div class="absolute inset-0 z-0 opacity-15">
        <img src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=1600&q=80" 
             alt="Support team" 
             class="h-full w-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-900/90 to-slate-900"></div>
    </div>

    <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 text-center">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-600/20 px-3.5 py-1 text-xs font-semibold text-blue-300 ring-1 ring-blue-500/30">
            Get In Touch
        </span>
        <h1 class="mt-4 text-3xl sm:text-5xl font-extrabold tracking-tight text-white">
            We're Here to Help
        </h1>
        <p class="mt-4 text-sm sm:text-base text-slate-300 max-w-xl mx-auto leading-relaxed">
            Have a question about your booking, ticket scanning, or organizing an event on TicketNest? Reach out to our dedicated support team.
        </p>
    </div>
</section>

<!-- Content Grid -->
<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
        
        <!-- Left: Contact Information Cards (5 cols) -->
        <div class="lg:col-span-5 space-y-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Direct Channels</span>
                <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1">Connect Directly</h2>
                <p class="text-xs text-slate-500 mt-1">Our support staff operates across live event days to assist you.</p>
            </div>

            <div class="space-y-4">
                
                <!-- Email Card -->
                <div class="flex items-start gap-4 p-5 rounded-2xl bg-white border border-slate-200 shadow-xs">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-800 shrink-0">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Email Support</div>
                        <a href="mailto:support@ticketnest.test" class="text-sm font-bold text-slate-900 hover:text-blue-600 transition">
                            support@ticketnest.test
                        </a>
                        <p class="text-xs text-slate-500 mt-0.5">Average response under 4 hours</p>
                    </div>
                </div>

                <!-- Phone Card -->
                <div class="flex items-start gap-4 p-5 rounded-2xl bg-white border border-slate-200 shadow-xs">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-800 shrink-0">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Event Day Gate Hotline</div>
                        <div class="text-sm font-bold text-slate-900">+880 1700-000000</div>
                        <p class="text-xs text-slate-500 mt-0.5">Mon &ndash; Sun: 9:00 AM &ndash; 10:00 PM BST</p>
                    </div>
                </div>

                <!-- Office Card -->
                <div class="flex items-start gap-4 p-5 rounded-2xl bg-white border border-slate-200 shadow-xs">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-800 shrink-0">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Headquarters</div>
                        <div class="text-sm font-bold text-slate-900">Banani Commercial Area, Block C</div>
                        <p class="text-xs text-slate-500 mt-0.5">Dhaka 1213, Bangladesh</p>
                    </div>
                </div>

            </div>

            <!-- FAQ Helper Box -->
            <div class="rounded-2xl bg-blue-50/70 p-6 border border-blue-200/80">
                <div class="flex items-center gap-2.5 text-blue-900 font-bold text-sm">
                    <svg class="h-5 w-5 text-blue-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Looking for instant answers?</span>
                </div>
                <p class="mt-2 text-xs text-blue-800 leading-relaxed">
                    Check our Frequently Asked Questions covering seat holds, payment issues, refund policies, and gate check-in protocols.
                </p>
                <div class="mt-4">
                    <a href="<?= e(url('faq.php')) ?>" class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-700 hover:text-blue-900 transition">
                        <span>Browse Knowledge Base &amp; FAQ</span>
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                </div>
            </div>

        </div>

        <!-- Right: Inquiry Form (7 cols) -->
        <div class="lg:col-span-7">
            <div class="rounded-3xl bg-white p-7 sm:p-10 border border-slate-200 shadow-xl">
                
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Send an Inquiry</span>
                <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1">Leave Us a Message</h2>
                <p class="text-xs text-slate-500 mt-1">Fill out the form below and our customer success team will assist you.</p>

                <?php if ($success): ?>
                    <div class="mt-6 rounded-2xl bg-emerald-50 p-5 text-xs font-medium text-emerald-800 border border-emerald-200 flex items-start gap-3" role="alert">
                        <svg class="h-5 w-5 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div>
                            <strong class="font-bold block text-emerald-900 text-sm">Message Delivered Successfully!</strong>
                            <p class="mt-0.5">Thank you for getting in touch. We have logged your ticket and our team will reply to <strong><?= e($email) ?></strong> shortly.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="mt-6 rounded-2xl bg-rose-50 p-4 text-xs font-medium text-rose-800 border border-rose-200" role="alert">
                        <div class="font-bold flex items-center gap-2 text-rose-900 mb-1.5">
                            <svg class="h-4 w-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Please review the form:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-1 ml-1 text-rose-700">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" novalidate data-validate class="mt-6 space-y-5">
                    <?= csrf_field() ?>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Full Name -->
                        <div>
                            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Full Name <span class="text-rose-500">*</span>
                            </label>
                            <input id="name" name="name" value="<?= e($name) ?>" required minlength="2" maxlength="100" autocomplete="name"
                                   placeholder="e.g. Farhan Ahmed"
                                   class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['name']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                            <?php if (isset($errors['name'])): ?>
                                <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span><?= e($errors['name']) ?></span>
                                </p>
                            <?php endif; ?>
                        </div>

                        <!-- Email Address -->
                        <div>
                            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Email Address <span class="text-rose-500">*</span>
                            </label>
                            <input id="email" type="email" name="email" value="<?= e($email) ?>" required maxlength="150" autocomplete="email"
                                   placeholder="you@example.com"
                                   class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['email']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                            <?php if (isset($errors['email'])): ?>
                                <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span><?= e($errors['email']) ?></span>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Subject Dropdown -->
                    <div>
                        <label for="subject" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Inquiry Category <span class="text-rose-500">*</span>
                        </label>
                        <select id="subject" name="subject" required
                                class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['subject']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                            <option value="">-- Please Select Category --</option>
                            <option value="Ticket Booking & Passes" <?= $subject === 'Ticket Booking & Passes' ? 'selected' : '' ?>>Ticket Booking &amp; Passes</option>
                            <option value="Payment & Billing" <?= $subject === 'Payment & Billing' ? 'selected' : '' ?>>Payment &amp; Billing Inquiry</option>
                            <option value="Gate Turnstile & Scanning" <?= $subject === 'Gate Turnstile & Scanning' ? 'selected' : '' ?>>Gate Turnstile &amp; QR Scanning</option>
                            <option value="Event Organizer Partnership" <?= $subject === 'Event Organizer Partnership' ? 'selected' : '' ?>>Event Organizer Partnership</option>
                            <option value="General Question / Feedback" <?= $subject === 'General Question / Feedback' ? 'selected' : '' ?>>General Question / Feedback</option>
                        </select>
                        <?php if (isset($errors['subject'])): ?>
                            <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span><?= e($errors['subject']) ?></span>
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Message Body -->
                    <div>
                        <label for="message" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Detailed Message <span class="text-rose-500">*</span>
                        </label>
                        <textarea id="message" name="message" rows="5" required minlength="10" maxlength="3000"
                                  placeholder="Describe how we can help you with as much detail as possible..."
                                  class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['message']) ? 'border-rose-500 bg-rose-50/30' : '' ?>"><?= e($message) ?></textarea>
                        <?php if (isset($errors['message'])): ?>
                            <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span><?= e($errors['message']) ?></span>
                            </p>
                        <?php endif; ?>
                    </div>

                    <button type="submit" 
                            class="w-full rounded-xl bg-slate-900 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-slate-800 transition duration-150 active:scale-[0.98]">
                        Send Message
                    </button>
                </form>

            </div>
        </div>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
