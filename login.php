<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    $cur = current_user();
    if ($cur['role'] === 'admin') {
        redirect('admin/index.php');
    } elseif ($cur['role'] === 'scanner') {
        redirect('admin/checkin.php');
    } else {
        redirect('index.php');
    }
}

// Only allow redirects back into this site (no open redirects).
$next = (string)($_GET['next'] ?? $_POST['next'] ?? '');
if (!preg_match('#^[a-z0-9_/]+\.php(\?[\w=&%-]*)?$#i', $next)) {
    $next = '';
}

$error = '';
$email = '';
$clientIp = client_ip();

if (is_post()) {
    verify_csrf();
    $email = strtolower(post('email'));
    $password = (string)($_POST['password'] ?? '');

    // Check persistent IP / Email rate limit (5 attempts per 15 minutes)
    if (is_login_rate_limited($pdo, $clientIp, $email)) {
        http_response_code(429);
        $error = 'Too many failed login attempts. Please wait 15 minutes before trying again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter your email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, password_hash, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Constant-time mitigation against user enumeration
        $dummyHash = '$2y$10$6dqIsFk2TDKAPHcpxLPjFOvVN.7XSfCA9abKFuoW2K3BhJzE/Nxxy';
        $hashToVerify = $user ? $user['password_hash'] : $dummyHash;
        $valid = password_verify($password, $hashToVerify);

        if ($user && $valid) {
            clear_login_failures($pdo, $clientIp, $email);

            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            $afterLogin = $_SESSION['after_login'] ?? '';
            login_user($user);
            unset($_SESSION['after_login']);
            flash('success', 'Welcome back, ' . $user['name'] . '!');

            if ($next !== '') {
                redirect($next);
            }
            if ($afterLogin !== '' && str_starts_with($afterLogin, base_url() . '/')) {
                header('Location: ' . $afterLogin);
                exit;
            }
            if ($user['role'] === 'admin') {
                redirect('admin/index.php');
            } elseif ($user['role'] === 'scanner') {
                redirect('admin/checkin.php');
            } else {
                redirect('user/index.php');
            }
        } else {
            record_login_failure($pdo, $clientIp, $email);
            $error = 'Incorrect email or password.';
        }
    }
}

$pageTitle = 'Sign In';
$activeNav = 'login';
require __DIR__ . '/includes/header.php';
?>

<div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
    <div class="overflow-hidden rounded-3xl bg-white border border-slate-200 shadow-xl grid grid-cols-1 lg:grid-cols-12">
        
        <!-- Left Side: Visual Experience Showcase (5 cols) -->
        <div class="lg:col-span-5 relative hidden lg:flex flex-col justify-between p-10 bg-slate-900 text-white overflow-hidden">
            <div class="absolute inset-0 z-0">
                <img src="https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=1000&q=80" 
                     alt="Concert stage lights" 
                     class="h-full w-full object-cover opacity-35">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-900/80 to-slate-950/90"></div>
            </div>

            <div class="relative z-10">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-white backdrop-blur">
                    TicketNest Member Portal
                </span>
                <h3 class="mt-6 text-2xl font-black text-white leading-snug">
                    Instant access to your verified event passes.
                </h3>
            </div>

            <div class="relative z-10 pt-10">
                <blockquote class="text-xs text-slate-300 italic leading-relaxed">
                    &ldquo;Everything is synced to my phone. From holding seats to scanning through the turnstile, TicketNest is flawless.&rdquo;
                </blockquote>
                <div class="mt-3 flex items-center gap-2.5">
                    <div class="h-7 w-7 rounded-full bg-slate-700 font-bold text-white text-[10px] flex items-center justify-center">
                        A
                    </div>
                    <div class="text-[11px] font-semibold text-white">Ayesha Khan &middot; <span class="text-slate-400">Verified Attendee</span></div>
                </div>
            </div>
        </div>

        <!-- Right Side: Sign In Form (7 cols) -->
        <div class="lg:col-span-7 p-8 sm:p-12 flex flex-col justify-center">
            
            <div class="max-w-md w-full mx-auto">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Welcome Back</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Sign In to Your Account</h1>
                <p class="text-xs text-slate-500 mt-1">Enter your credentials below to access your bookings and passes.</p>

                <?php if ($error): ?>
                    <div class="mt-5 rounded-xl bg-rose-50 p-4 text-xs font-medium text-rose-800 border border-rose-200 flex items-center gap-2.5" role="alert">
                        <svg class="h-4 w-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span><?= e($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" novalidate data-validate class="mt-6 space-y-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="next" value="<?= e($next) ?>">

                    <div>
                        <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Email Address
                        </label>
                        <input id="email" type="email" name="email" value="<?= e($email) ?>" required autocomplete="email" autofocus
                               placeholder="you@example.com"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="text-xs font-bold uppercase tracking-wider text-slate-700">
                                Password
                            </label>
                            <a href="<?= e(url('forgot_password.php')) ?>" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                                Forgot password?
                            </a>
                        </div>
                        <input id="password" type="password" name="password" required maxlength="72" autocomplete="current-password"
                               placeholder="••••••••"
                               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-blue-500 focus:ring-blue-500 transition">
                    </div>

                    <button type="submit" 
                            class="w-full rounded-xl bg-slate-900 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-slate-800 transition duration-150 active:scale-[0.98]">
                        Sign In
                    </button>
                </form>

                <p class="mt-6 text-center text-xs text-slate-500">
                    Don't have an account? 
                    <a href="<?= e(url('register.php')) ?>" class="font-bold text-blue-600 hover:text-blue-700">
                        Create free account
                    </a>
                </p>

            </div>

        </div>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
