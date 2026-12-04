<?php
// Page header. Set $pageTitle (and optionally $activeNav) before including.
$navUser = current_user();
$activeNav = $activeNav ?? '';
$navLink = function (string $key, string $href, string $label) use ($activeNav): string {
    $isActive = ($key === $activeNav);
    $cls = $isActive
        ? 'inline-flex items-center h-10 px-3.5 rounded-xl text-sm font-semibold bg-slate-100 text-slate-900 shadow-xs ring-1 ring-slate-200'
        : 'inline-flex items-center h-10 px-3.5 rounded-xl text-sm font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100/80 transition duration-150';
    return '<li><a href="' . e(url($href)) . '" class="' . $cls . '">' . e($label) . '</a></li>';
};
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50 antialiased scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? 'Events') . ' | ' . APP_NAME) ?></title>
    <meta name="description" content="Discover concerts, conferences, and workshops. Book tickets online and get instant e-passes.">
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/favicon.svg')) ?>">
    
    <!-- OpenGraph Metadata -->
    <meta property="og:title" content="<?= e(($pageTitle ?? 'Events') . ' | ' . APP_NAME) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= e(url()) ?>">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Main Compiled Tailwind + Design Stylesheet -->
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>">

    <!-- Tailwind CSS CDN Fallback & Runtime Config -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eef2ff',
                            100: '#e0e7ff',
                            200: '#c7d2fe',
                            300: '#a5b4fc',
                            400: '#818cf8',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                            800: '#3730a3',
                            900: '#312e81',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'],
                    }
                }
            }
        }
    </script>
</head>
<body class="flex min-h-screen flex-col font-sans text-slate-800 bg-slate-50 selection:bg-slate-900 selection:text-white">

<!-- Site Navigation -->
<header class="sticky top-0 z-40 w-full border-b border-slate-200/80 bg-white/95 backdrop-blur transition-all shadow-xs">
    <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        
        <!-- Left: Brand Logo -->
        <div class="flex items-center gap-8 shrink-0">
            <a href="<?= e(url('index.php')) ?>" class="group flex items-center gap-3 transition-transform hover:scale-[1.01]" aria-label="TicketNest Home">
                <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="TicketNest Logo" class="h-9 w-auto" width="180" height="36" style="height: 36px; width: auto; max-height: 36px;">
            </a>
        </div>

        <!-- Center: Desktop Navigation Links (Aligned & Uniform) -->
        <nav class="hidden lg:flex items-center">
            <ul class="flex items-center gap-1.5 text-sm">
                <?= $navLink('events', 'index.php', 'Explore Events') ?>
                
                <?php if ($navUser && $navUser['role'] === 'admin'): ?>
                    <?= $navLink('admin', 'admin/index.php', 'Dashboard') ?>
                    <?= $navLink('admin-events', 'admin/events.php', 'Events') ?>
                    <?= $navLink('admin-bookings', 'admin/bookings.php', 'Bookings') ?>
                    <?= $navLink('admin-messages', 'admin/messages.php', 'Inquiries') ?>
                    <?= $navLink('admin-checkin', 'admin/checkin.php', 'Scanner') ?>
                    <?= $navLink('admin-users', 'admin/users.php', 'Users') ?>
                <?php elseif ($navUser && $navUser['role'] === 'scanner'): ?>
                    <?= $navLink('admin-checkin', 'admin/checkin.php', 'Ticket Scanner') ?>
                <?php elseif ($navUser): ?>
                    <?= $navLink('my-bookings', 'user/index.php', 'My Bookings') ?>
                    <?= $navLink('about', 'about.php', 'About') ?>
                    <?= $navLink('faq', 'faq.php', 'FAQ') ?>
                    <?= $navLink('contact', 'contact.php', 'Contact') ?>
                <?php else: ?>
                    <?= $navLink('about', 'about.php', 'About') ?>
                    <?= $navLink('faq', 'faq.php', 'FAQ') ?>
                    <?= $navLink('contact', 'contact.php', 'Contact') ?>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- Right Side: 3-Dot (Kebab) Menu & Profile Dropdown / Auth CTAs -->
        <div class="hidden md:flex items-center gap-3 shrink-0">
            
            <!-- 3-Dot (Kebab) Quick Actions Menu -->
            <div class="relative">
                <button type="button" id="kebabMenuBtn" aria-haspopup="true" aria-expanded="false" 
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-500 hover:text-slate-900 hover:bg-slate-100 hover:border-slate-300 transition" 
                        title="Quick Tools &amp; Options" aria-label="Quick options">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                        <circle cx="12" cy="5" r="1.75"/>
                        <circle cx="12" cy="12" r="1.75"/>
                        <circle cx="12" cy="19" r="1.75"/>
                    </svg>
                </button>
                
                <!-- 3-Dot Dropdown Panel -->
                <div id="kebabMenu" data-dropdown-menu class="hidden absolute right-0 mt-2 w-56 rounded-2xl bg-white p-2 shadow-xl ring-1 ring-slate-900/10 border border-slate-100 z-50 transition-all">
                    <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pages &amp; Tools</div>
                    <a href="<?= e(url('about.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition">
                        <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>About TicketNest</span>
                    </a>
                    <a href="<?= e(url('faq.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition">
                        <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Frequently Asked Questions</span>
                    </a>
                    <a href="<?= e(url('contact.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition">
                        <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span>Contact Support</span>
                    </a>
                    <div class="my-1 border-t border-slate-100"></div>
                    <a href="<?= e(url('admin/checkin.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition">
                        <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                        </svg>
                        <span>Gate Scanner Portal</span>
                    </a>
                    <a href="<?= e(url('index.php#browse-categories')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition">
                        <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                        <span>Browse Categories</span>
                    </a>
                </div>
            </div>

            <?php if ($navUser): ?>
                <!-- User Profile Dropdown Button -->
                <div class="relative">
                    <button type="button" id="userProfileBtn" aria-haspopup="true" aria-expanded="false" 
                            class="group flex h-10 items-center gap-2.5 rounded-full border border-slate-200 bg-white py-1 pl-1.5 pr-3 shadow-xs hover:border-slate-300 hover:bg-slate-50 transition"
                            aria-label="User Profile Menu">
                        <div class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-900 font-bold text-white shadow-xs text-xs">
                            <?= e(strtoupper(substr($navUser['name'], 0, 1))) ?>
                        </div>
                        <div class="text-left text-xs leading-none">
                            <span class="block font-semibold text-slate-800 max-w-[120px] truncate"><?= e($navUser['name']) ?></span>
                        </div>
                        <?php if ($navUser['role'] === 'admin'): ?>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-800">Admin</span>
                        <?php elseif ($navUser['role'] === 'scanner'): ?>
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Staff</span>
                        <?php else: ?>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600">Member</span>
                        <?php endif; ?>
                        <svg class="h-4 w-4 text-slate-400 group-hover:text-slate-600 transition" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <!-- User Profile Dropdown Menu -->
                    <div id="userProfileMenu" data-dropdown-menu class="hidden absolute right-0 mt-2 w-64 rounded-2xl bg-white p-2 shadow-xl ring-1 ring-slate-900/10 border border-slate-100 z-50 transition-all">
                        <!-- Profile Card Header -->
                        <div class="flex items-center gap-3 p-3 border-b border-slate-100 mb-1">
                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-900 font-bold text-white text-sm shadow-xs shrink-0">
                                <?= e(strtoupper(substr($navUser['name'], 0, 1))) ?>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-slate-900 truncate"><?= e($navUser['name']) ?></div>
                                <div class="text-xs text-slate-400 truncate"><?= e($navUser['email']) ?></div>
                            </div>
                        </div>

                        <!-- Menu Links -->
                        <div class="space-y-0.5 text-xs font-semibold text-slate-700">
                            <a href="<?= e(url('user/profile.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-slate-100 hover:text-slate-900 transition">
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span>Account Profile</span>
                            </a>
                            <a href="<?= e(url('user/index.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-slate-100 hover:text-slate-900 transition">
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                                </svg>
                                <span>My Bookings &amp; Passes</span>
                            </a>

                            <?php if ($navUser['role'] === 'admin'): ?>
                                <div class="my-1 border-t border-slate-100"></div>
                                <div class="px-3 pt-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Admin Controls</div>
                                <a href="<?= e(url('admin/index.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-slate-100 hover:text-slate-900 transition">
                                    <svg class="h-4 w-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                    </svg>
                                    <span>Dashboard</span>
                                </a>
                                <a href="<?= e(url('admin/events.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-slate-100 hover:text-slate-900 transition">
                                    <svg class="h-4 w-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span>Events Manager</span>
                                </a>
                                <a href="<?= e(url('admin/bookings.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-slate-100 hover:text-slate-900 transition">
                                    <svg class="h-4 w-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>All Bookings</span>
                                </a>
                                <a href="<?= e(url('admin/messages.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-slate-100 hover:text-slate-900 transition">
                                    <svg class="h-4 w-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                    <span>Support Inquiries</span>
                                </a>
                                <a href="<?= e(url('admin/checkin.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-slate-100 hover:text-slate-900 transition">
                                    <svg class="h-4 w-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                    </svg>
                                    <span>Ticket Scanner</span>
                                </a>
                                <a href="<?= e(url('admin/users.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-slate-100 hover:text-slate-900 transition">
                                    <svg class="h-4 w-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <span>User Accounts</span>
                                </a>
                            <?php elseif ($navUser['role'] === 'scanner'): ?>
                                <div class="my-1 border-t border-slate-100"></div>
                                <a href="<?= e(url('admin/checkin.php')) ?>" class="flex items-center gap-2.5 rounded-xl px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 transition">
                                    <span>Gate Scanner Portal</span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Sign Out -->
                        <div class="mt-2 pt-2 border-t border-slate-100">
                            <a href="<?= e(url('logout.php?csrf=' . csrf_token())) ?>" 
                               class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:text-rose-700 transition">
                                <svg class="h-4 w-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span>Sign Out</span>
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>" class="inline-flex h-10 items-center justify-center rounded-xl px-4 text-sm font-semibold text-slate-700 hover:text-slate-900 hover:bg-slate-100 transition">
                    Sign In
                </a>
                <a href="<?= e(url('register.php')) ?>" class="inline-flex h-10 items-center justify-center rounded-xl bg-slate-900 px-5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 transition duration-150 active:scale-[0.98]">
                    Get Started
                </a>
            <?php endif; ?>
        </div>

        <!-- Mobile Menu Toggle Button -->
        <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-600 md:hidden hover:bg-slate-100 hover:text-slate-900 transition" 
                id="mobileMenuToggle" aria-label="Toggle Navigation">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </div>

    <!-- Mobile Drawer Menu -->
    <div id="mobileMenu" class="hidden md:hidden border-b border-slate-200 bg-white px-4 pt-3 pb-6 space-y-4">
        <?php if ($navUser): ?>
            <div class="flex items-center gap-3 p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-900 font-bold text-white text-sm shadow-xs shrink-0">
                    <?= e(strtoupper(substr($navUser['name'], 0, 1))) ?>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-bold text-slate-900 text-sm truncate"><?= e($navUser['name']) ?></div>
                    <div class="text-xs text-slate-500 truncate"><?= e($navUser['email']) ?></div>
                </div>
                <?php if ($navUser['role'] === 'admin'): ?>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-800">Admin</span>
                <?php elseif ($navUser['role'] === 'scanner'): ?>
                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">Staff</span>
                <?php else: ?>
                    <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-[10px] font-medium text-slate-700">Member</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <ul class="space-y-1 text-sm font-medium text-slate-700">
            <li><a href="<?= e(url('index.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-slate-900 font-semibold bg-slate-100">Explore Events</a></li>
            
            <?php if ($navUser && $navUser['role'] === 'admin'): ?>
                <li><a href="<?= e(url('admin/index.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">Admin Dashboard</a></li>
                <li><a href="<?= e(url('admin/events.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">Events Management</a></li>
                <li><a href="<?= e(url('admin/bookings.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">All Bookings</a></li>
                <li><a href="<?= e(url('admin/messages.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">Support Inquiries</a></li>
                <li><a href="<?= e(url('admin/checkin.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">Ticket Scanner</a></li>
                <li><a href="<?= e(url('admin/users.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">User Accounts</a></li>
            <?php elseif ($navUser && $navUser['role'] === 'scanner'): ?>
                <li><a href="<?= e(url('admin/checkin.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">Gate Ticket Scanner</a></li>
            <?php elseif ($navUser): ?>
                <li><a href="<?= e(url('user/index.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">My Bookings</a></li>
                <li><a href="<?= e(url('user/profile.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">Account Profile</a></li>
                <li><a href="<?= e(url('about.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">About Us</a></li>
                <li><a href="<?= e(url('faq.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">FAQ</a></li>
                <li><a href="<?= e(url('contact.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">Contact Support</a></li>
            <?php else: ?>
                <li><a href="<?= e(url('about.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">About Us</a></li>
                <li><a href="<?= e(url('faq.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">Frequently Asked Questions</a></li>
                <li><a href="<?= e(url('contact.php')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">Contact Support</a></li>
                <li><a href="<?= e(url('index.php#how-it-works')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">How It Works</a></li>
                <li><a href="<?= e(url('index.php#browse-categories')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100">Event Categories</a></li>
            <?php endif; ?>
        </ul>

        <!-- Quick Tools section in Mobile -->
        <div class="pt-3 border-t border-slate-100">
            <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Quick Access</div>
            <div class="grid grid-cols-2 gap-2 text-xs font-semibold">
                <a href="<?= e(url('admin/checkin.php')) ?>" class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-700 hover:bg-slate-100">
                    <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                    </svg>
                    <span>Scanner</span>
                </a>
                <a href="<?= e(url('index.php#browse-categories')) ?>" class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-700 hover:bg-slate-100">
                    <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    </svg>
                    <span>Categories</span>
                </a>
            </div>
        </div>

        <!-- Mobile Auth Actions -->
        <div class="pt-2 border-t border-slate-100 flex flex-col gap-2">
            <?php if ($navUser): ?>
                <a href="<?= e(url('logout.php?csrf=' . csrf_token())) ?>" class="inline-flex justify-center rounded-xl bg-rose-50 py-2.5 text-sm font-semibold text-rose-700 border border-rose-200 hover:bg-rose-100 transition">
                    Sign Out
                </a>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>" class="inline-flex justify-center rounded-xl border border-slate-300 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Sign In
                </a>
                <a href="<?= e(url('register.php')) ?>" class="inline-flex justify-center rounded-xl bg-slate-900 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 transition">
                    Get Started Free
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>

<!-- Main Page Shell -->
<main class="flex-1 w-full">
    <!-- Flash Messages Container -->
    <?php $flashes = take_flashes(); if (!empty($flashes)): ?>
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-6">
            <?php foreach ($flashes as $f): 
                $bgClass = match($f['type']) {
                    'success' => 'bg-emerald-50 border-emerald-300 text-emerald-800',
                    'error'   => 'bg-rose-50 border-rose-300 text-rose-800',
                    'warning' => 'bg-amber-50 border-amber-300 text-amber-800',
                    default   => 'bg-blue-50 border-blue-300 text-blue-800',
                };
                $iconSvg = match($f['type']) {
                    'success' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />',
                    'error'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />',
                    'warning' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />',
                    default   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />',
                };
            ?>
                <div class="mb-4 flex items-center justify-between rounded-xl border p-4 text-sm font-medium shadow-sm transition-all <?= $bgClass ?>" role="alert">
                    <div class="flex items-center gap-3">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <?= $iconSvg ?>
                        </svg>
                        <span><?= e($f['message']) ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600 transition" aria-label="Dismiss">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
