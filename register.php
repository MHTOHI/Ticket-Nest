<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$name = $email = $phone = '';

if (is_post()) {
    verify_csrf();
    if (!check_rate_limit('register_attempt', 5, 600)) {
        flash('error', 'Too many registration attempts from your network. Please wait 10 minutes.');
        redirect('register.php');
    }
    $name     = post('name');
    $email    = strtolower(post('email'));
    $phone    = post('phone');
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || !preg_match("/^[\p{L} .'-]+$/u", $name)) {
        $errors['name'] = 'Enter your full name (letters only, 2-100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if ($phone !== '' && !preg_match('/^\+?[0-9 -]{7,20}$/', $phone)) {
        $errors['phone'] = 'Enter a valid phone number or leave it empty.';
    }
    if ($problem = password_problem($password)) {
        $errors['password'] = $problem;
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn()) {
            $errors['email'] = 'An account with this email already exists.';
        }
    }

    if (!$errors) {
        try {
            // Public sign-up always creates a normal user. Admins are promoted by another admin.
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'user')");
            $stmt->execute([$name, $email, $phone ?: null, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int)$pdo->lastInsertId();
            login_user(['id' => $userId]);

            // Send transactional welcome email
            mail_welcome_user(['name' => $name, 'email' => $email]);

            flash('success', 'Welcome to ' . APP_NAME . ', ' . $name . '! Your account is ready.');
            redirect('index.php');
        } catch (PDOException $ex) {
            if (is_constraint_error($ex)) {
                $errors['email'] = 'An account with this email already exists.';
            } else {
                throw $ex;
            }
        }
    }
}

$pageTitle = 'Create Your Free Account';
$activeNav = 'register';
require __DIR__ . '/includes/header.php';
?>

<div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
    <div class="overflow-hidden rounded-3xl bg-white border border-slate-200 shadow-xl grid grid-cols-1 lg:grid-cols-12">
        
        <!-- Left Side: Visual Banner (5 cols) -->
        <div class="lg:col-span-5 relative hidden lg:flex flex-col justify-between p-10 bg-slate-900 text-white overflow-hidden">
            <div class="absolute inset-0 z-0">
                <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1000&q=80" 
                     alt="Tech Conference Keynote" 
                     class="h-full w-full object-cover opacity-35">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-900/80 to-slate-950/90"></div>
            </div>

            <div class="relative z-10">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-white backdrop-blur">
                    Join Over 50,000 Attendees
                </span>
                <h3 class="mt-6 text-2xl font-black text-white leading-snug">
                    Book tickets in seconds. Get instant e-passes.
                </h3>
            </div>

            <div class="relative z-10 pt-10 space-y-3">
                <div class="flex items-center gap-2.5 text-xs text-slate-300">
                    <svg class="h-4 w-4 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Instant digital ticket delivery to your device</span>
                </div>
                <div class="flex items-center gap-2.5 text-xs text-slate-300">
                    <svg class="h-4 w-4 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Real-time seat hold protection during checkout</span>
                </div>
                <div class="flex items-center gap-2.5 text-xs text-slate-300">
                    <svg class="h-4 w-4 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Exclusive early-bird announcements &amp; passes</span>
                </div>
            </div>
        </div>

        <!-- Right Side: Registration Form (7 cols) -->
        <div class="lg:col-span-7 p-8 sm:p-12 flex flex-col justify-center">
            
            <div class="max-w-md w-full mx-auto">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Get Started</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Create Free Account</h1>
                <p class="text-xs text-slate-500 mt-1">Join TicketNest today to discover and book live experiences.</p>

                <?php if (!empty($errors)): ?>
                    <div class="mt-5 rounded-2xl bg-rose-50 p-4 text-xs font-medium text-rose-800 border border-rose-200" role="alert">
                        <div class="font-bold flex items-center gap-2 text-rose-900 mb-1.5">
                            <svg class="h-4 w-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Please resolve the following:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-1 ml-1 text-rose-700">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" novalidate data-validate class="mt-6 space-y-4">
                    <?= csrf_field() ?>

                    <!-- Full Name -->
                    <div>
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Full Name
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

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Email Address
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

                    <!-- Phone Number -->
                    <div>
                        <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Phone Number <span class="text-slate-400 normal-case font-normal">(optional)</span>
                        </label>
                        <input id="phone" type="tel" name="phone" value="<?= e($phone) ?>" pattern="\+?[0-9 \-]{7,20}" autocomplete="tel"
                               placeholder="01700000000"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['phone']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                        <?php if (isset($errors['phone'])): ?>
                            <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span><?= e($errors['phone']) ?></span>
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Password
                        </label>
                        <input id="password" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"
                               placeholder="At least 8 characters with letter &amp; number"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['password']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                        <?php if (isset($errors['password'])): ?>
                            <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span><?= e($errors['password']) ?></span>
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="password_confirm" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Confirm Password
                        </label>
                        <input id="password_confirm" type="password" name="password_confirm" required minlength="8" maxlength="72" data-match="password" autocomplete="new-password"
                               placeholder="Re-enter password"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition <?= isset($errors['password_confirm']) ? 'border-rose-500 bg-rose-50/30' : '' ?>">
                        <?php if (isset($errors['password_confirm'])): ?>
                            <p class="field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span><?= e($errors['password_confirm']) ?></span>
                            </p>
                        <?php endif; ?>
                    </div>

                    <button type="submit" 
                            class="w-full rounded-xl bg-slate-900 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-slate-800 transition duration-150 active:scale-[0.98]">
                        Create Account
                    </button>
                </form>

                <p class="mt-6 text-center text-xs text-slate-500">
                    Already registered? 
                    <a href="<?= e(url('login.php')) ?>" class="font-bold text-blue-600 hover:text-blue-700">
                        Sign In here
                    </a>
                </p>

            </div>

        </div>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
