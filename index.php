<?php
require __DIR__ . '/includes/bootstrap.php';

// ---- Search & filters ----
$q        = trim((string)($_GET['q'] ?? ''));
$category = int_param('category');
$city     = trim((string)($_GET['city'] ?? ''));
$when     = (string)($_GET['when'] ?? 'upcoming');

$where  = ["e.status IN ('published','cancelled')"];
$params = [];
if ($q !== '') {
    $where[] = '(e.title LIKE ? OR e.description LIKE ? OR e.venue LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($category > 0) {
    $where[] = 'e.category_id = ?';
    $params[] = $category;
}
if ($city !== '') {
    $where[] = 'e.city = ?';
    $params[] = $city;
}
$now = date('Y-m-d H:i:s');
switch ($when) {
    case 'week':
        $where[] = 'e.end_at >= ? AND e.start_at < ?';
        $params[] = $now;
        $params[] = date('Y-m-d H:i:s', strtotime('+7 days'));
        break;
    case 'month':
        $where[] = 'e.end_at >= ? AND e.start_at < ?';
        $params[] = $now;
        $params[] = date('Y-m-d H:i:s', strtotime('+30 days'));
        break;
    case 'past':
        $where[] = 'e.end_at < ?';
        $params[] = $now;
        break;
    default:
        $when = 'upcoming';
        $where[] = 'e.end_at >= ?';
        $params[] = $now;
}
$whereSql = implode(' AND ', $where);

[$page, $offset, $perPage] = paginate(9);

$count = $pdo->prepare("SELECT COUNT(*) FROM events e WHERE $whereSql");
$count->execute($params);
$total = (int)$count->fetchColumn();

$sql = "SELECT e.*, c.name AS category_name,
               (SELECT MIN(price) FROM ticket_types WHERE event_id = e.id) AS min_price,
               (SELECT COALESCE(SUM(quantity), 0) FROM ticket_types WHERE event_id = e.id) AS capacity,
               (SELECT COALESCE(SUM(r.quantity), 0) FROM registrations r
                WHERE r.event_id = e.id AND r.status IN ('pending_payment','pending_approval','confirmed')) AS held
        FROM events e
        JOIN categories c ON c.id = e.category_id
        WHERE $whereSql
        ORDER BY " . ($when === 'past' ? 'e.start_at DESC' : 'e.start_at ASC') . "
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$cities = $pdo->query("SELECT DISTINCT city FROM events WHERE status = 'published' ORDER BY city")->fetchAll(PDO::FETCH_COLUMN);

// Category photo mapping for visual category cards
$categoryImages = [
    1 => ['img' => 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?auto=format&fit=crop&w=600&q=80', 'label' => 'Music & Concerts'],
    2 => ['img' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=600&q=80', 'label' => 'Tech & Summits'],
    3 => ['img' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=600&q=80', 'label' => 'Workshops'],
    4 => ['img' => 'https://images.unsplash.com/photo-1461896836934-ffe607ba8211?auto=format&fit=crop&w=600&q=80', 'label' => 'Sports & Fitness'],
    5 => ['img' => 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=600&q=80', 'label' => 'Food & Festivals'],
];

function get_category_svg(int $id): string {
    return match($id) {
        1 => '<svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/></svg>',
        2 => '<svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>',
        3 => '<svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>',
        4 => '<svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>',
        5 => '<svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 15.546c-.523 0-1.046.151-1.5.454a2.704 2.704 0 01-3 0 2.704 2.704 0 00-3 0 2.704 2.704 0 01-3 0 2.704 2.704 0 00-3 0 2.701 2.701 0 00-1.5-.454M9 6v2m3-2v2m3-2v2M9 3h.01M12 3h.01M15 3h.01M21 21v-7a2 2 0 00-2-2H5a2 2 0 00-2 2v7h18z"/></svg>',
        default => '<svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>',
    };
}

$pageTitle = 'Discover & Book Live Experiences';
$activeNav = 'events';
require __DIR__ . '/includes/header.php';
?>

<!-- SECTION 1: High-Impact Hero Section -->
<section class="relative overflow-hidden bg-slate-900 text-white py-20 lg:py-28">
    <!-- Background event photography with subtle darkening -->
    <div class="absolute inset-0 z-0 opacity-25 mix-blend-luminosity">
        <img src="https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=2000&q=80" 
             alt="Live concert crowd" 
             class="h-full w-full object-cover">
    </div>
    <div class="absolute inset-0 z-0 bg-gradient-to-b from-slate-900/95 via-slate-900/98 to-slate-950"></div>
    
    <!-- Hero Content Container -->
    <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 text-center">
        <!-- Floating Announcement Pill -->
        <div class="inline-flex items-center gap-2 rounded-full border border-slate-700 bg-slate-800/80 px-4 py-1.5 text-xs font-medium text-slate-300 backdrop-blur mb-6 shadow-xs">
            <span class="flex h-2 w-2 rounded-full bg-emerald-400"></span>
            <span>Official Event Ticketing &amp; Passes Platform</span>
        </div>

        <h1 class="text-4xl font-extrabold tracking-tight sm:text-6xl lg:text-7xl text-white">
            Experience <span class="text-sky-400">Live Moments</span> That Matter
        </h1>
        <p class="mx-auto mt-6 max-w-2xl text-lg sm:text-xl text-slate-300 font-normal leading-relaxed">
            Discover concerts, technology summits, hands-on workshops, and community festivals. Reserve tickets with instant digital verification.
        </p>

        <!-- Dynamic Search & Filter Floating Card -->
        <div class="mt-10 mx-auto max-w-4xl rounded-2xl bg-white/10 p-3 sm:p-4 backdrop-blur-xl border border-white/15 shadow-2xl">
            <form method="get" action="<?= e(url('index.php')) ?>#events" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 text-left">
                <!-- Keyword Input -->
                <div class="lg:col-span-4 relative">
                    <label class="sr-only">Search</label>
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="search" name="q" value="<?= e($q) ?>" 
                           placeholder="Search concerts, summits, venues..." 
                           class="w-full rounded-xl border-0 bg-white/95 pl-11 pr-4 py-3 text-sm text-slate-900 placeholder:text-slate-500 focus:bg-white focus:ring-2 focus:ring-blue-500 transition">
                </div>

                <!-- Category Dropdown -->
                <div class="lg:col-span-3">
                    <select name="category" aria-label="Category"
                            class="w-full rounded-xl border-0 bg-white/95 px-4 py-3 text-sm text-slate-900 focus:bg-white focus:ring-2 focus:ring-blue-500 transition font-medium">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $category === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- City Dropdown -->
                <div class="lg:col-span-2">
                    <select name="city" aria-label="City"
                            class="w-full rounded-xl border-0 bg-white/95 px-4 py-3 text-sm text-slate-900 focus:bg-white focus:ring-2 focus:ring-blue-500 transition font-medium">
                        <option value="">All Cities</option>
                        <?php foreach ($cities as $c): ?>
                            <option <?= $city === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Time Filter -->
                <div class="lg:col-span-2">
                    <select name="when" aria-label="When"
                            class="w-full rounded-xl border-0 bg-white/95 px-4 py-3 text-sm text-slate-900 focus:bg-white focus:ring-2 focus:ring-blue-500 transition font-medium">
                        <option value="upcoming" <?= $when === 'upcoming' ? 'selected' : '' ?>>Upcoming</option>
                        <option value="week" <?= $when === 'week' ? 'selected' : '' ?>>Next 7 days</option>
                        <option value="month" <?= $when === 'month' ? 'selected' : '' ?>>Next 30 days</option>
                        <option value="past" <?= $when === 'past' ? 'selected' : '' ?>>Past events</option>
                    </select>
                </div>

                <!-- Submit Button -->
                <div class="lg:col-span-1 sm:col-span-2">
                    <button type="submit" 
                            class="w-full h-full min-h-[46px] rounded-xl bg-blue-600 px-5 font-semibold text-white shadow-md hover:bg-blue-700 transition flex items-center justify-center active:scale-[0.98]">
                        <span class="lg:hidden mr-2">Search Events</span>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                </div>
            </form>
        </div>

        <!-- Quick Category Filter Pills -->
        <div class="mt-8 flex flex-wrap items-center justify-center gap-2 sm:gap-3 text-xs">
            <span class="text-slate-400 font-medium">Popular:</span>
            <a href="<?= e(url('index.php#events')) ?>" 
               class="rounded-full px-3.5 py-1.5 <?= empty($category) ? 'bg-white text-slate-900 font-semibold shadow-sm' : 'bg-slate-800 text-slate-300 hover:bg-slate-700 hover:text-white' ?> transition">
               All Events
            </a>
            <?php foreach ($categories as $c): ?>
                <a href="<?= e(url('index.php?category=' . $c['id'] . '#events')) ?>" 
                   class="rounded-full px-3.5 py-1.5 <?= $category === (int)$c['id'] ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'bg-slate-800 text-slate-300 hover:bg-slate-700 hover:text-white' ?> transition flex items-center gap-1.5">
                   <?= get_category_svg((int)$c['id']) ?>
                   <span><?= e($c['name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

    </div>
</section>

<!-- SECTION 2: Platform Stats Counter Strip -->
<section class="border-y border-slate-200/80 bg-white py-8">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center divide-y md:divide-y-0 md:divide-x divide-slate-100">
            <div class="pt-4 md:pt-0">
                <div class="text-3xl font-extrabold text-slate-900 tracking-tight">50,000+</div>
                <div class="mt-1 text-xs font-medium uppercase tracking-wider text-slate-500">Tickets Issued</div>
            </div>
            <div class="pt-4 md:pt-0">
                <div class="text-3xl font-extrabold text-slate-900 tracking-tight">1,200+</div>
                <div class="mt-1 text-xs font-medium uppercase tracking-wider text-slate-500">Verified Events</div>
            </div>
            <div class="pt-4 md:pt-0">
                <div class="text-3xl font-extrabold text-slate-900 tracking-tight">99.8%</div>
                <div class="mt-1 text-xs font-medium uppercase tracking-wider text-slate-500">Gate Scan Success</div>
            </div>
            <div class="pt-4 md:pt-0">
                <div class="text-3xl font-extrabold text-emerald-600 tracking-tight">4.9 / 5</div>
                <div class="mt-1 text-xs font-medium uppercase tracking-wider text-slate-500">Attendee Rating</div>
            </div>
        </div>
    </div>
</section>

<!-- SECTION 3: Main Events Discovery Grid -->
<section id="events" class="py-14 sm:py-20 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    
    <!-- Section Header & Filter Status -->
    <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4 border-b border-slate-200/80 pb-6">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Discover Experiences</span>
            <h2 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Upcoming Events</h2>
            <p class="text-sm text-slate-500 mt-1">
                Showing <?= $total ?> event<?= $total === 1 ? '' : 's' ?>
                <?php if ($q !== ''): ?> matching &ldquo;<strong><?= e($q) ?></strong>&rdquo;<?php endif; ?>
                <?php if ($category > 0): ?> in selected category<?php endif; ?>
            </p>
        </div>
        
        <?php if ($q !== '' || $category > 0 || $city !== '' || $when !== 'upcoming'): ?>
            <a href="<?= e(url('index.php#events')) ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-600 hover:text-rose-700 bg-rose-50 px-3 py-1.5 rounded-lg border border-rose-200/60 transition self-start md:self-auto">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                Reset all filters
            </a>
        <?php endif; ?>
    </div>

    <!-- Category Filter Tabs / Quick Switcher -->
    <div class="mb-8 flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none">
        <a href="<?= e(url('index.php#events')) ?>" 
           class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-semibold whitespace-nowrap transition <?= empty($category) ? 'bg-slate-900 text-white shadow-sm' : 'bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200' ?>">
            <span>All Events</span>
            <span class="rounded-full px-1.5 py-0.5 <?= empty($category) ? 'bg-slate-800 text-slate-300' : 'bg-slate-100 text-slate-500' ?> text-[10px]"><?= $total ?></span>
        </a>
        <?php foreach ($categories as $cat): 
            $isActive = ($category === (int)$cat['id']);
        ?>
            <a href="<?= e(url('index.php?category=' . $cat['id'] . '#events')) ?>" 
               class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-semibold whitespace-nowrap transition <?= $isActive ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200' ?>">
                <?= get_category_svg((int)$cat['id']) ?>
                <span><?= e($cat['name']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Empty State -->
    <?php if (!$events): ?>
        <div class="rounded-3xl border-2 border-dashed border-slate-300 bg-white p-12 text-center max-w-2xl mx-auto my-12 shadow-sm">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-600 mb-4">
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </div>
            <h3 class="text-xl font-bold text-slate-900">No events matched your search</h3>
            <p class="mt-2 text-sm text-slate-500 max-w-md mx-auto">We couldn't find any events with the current filters. Try changing your search query or reset the filters.</p>
            <div class="mt-6">
                <a href="<?= e(url('index.php#events')) ?>" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 shadow-sm transition">
                    Browse All Events
                </a>
            </div>
        </div>
    <?php else: ?>

        <!-- Event Cards Responsive Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($events as $ev):
                $left = max(0, (int)$ev['capacity'] - (int)$ev['held']);
                $banner = banner_url($ev['banner'], (int)$ev['category_id']);
                $day = date('d', strtotime($ev['start_at']));
                $month = date('M', strtotime($ev['start_at']));
            ?>
                <article class="group relative flex flex-col overflow-hidden rounded-2xl bg-white border border-slate-200 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                    
                    <!-- Event Banner Image with Overlays -->
                    <a href="<?= e(url('event.php?id=' . $ev['id'])) ?>" class="relative block aspect-[16/10] overflow-hidden bg-slate-100">
                        <img src="<?= e($banner) ?>" 
                             alt="<?= e($ev['title']) ?>" 
                             class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                             loading="lazy">
                        
                        <!-- Floating Category Pill -->
                        <div class="absolute top-3.5 left-3.5 z-10">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-900/80 backdrop-blur px-3 py-1 text-xs font-semibold text-white shadow-md">
                                <?= get_category_svg((int)$ev['category_id']) ?>
                                <?= e($ev['category_name']) ?>
                            </span>
                        </div>

                        <!-- Date Badge -->
                        <div class="absolute bottom-3.5 right-3.5 z-10 flex flex-col items-center justify-center rounded-xl bg-white/95 backdrop-blur px-3 py-1.5 text-center shadow-lg">
                            <span class="text-base font-extrabold text-slate-900 leading-none"><?= e($day) ?></span>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 leading-tight"><?= e($month) ?></span>
                        </div>
                    </a>

                    <!-- Card Body -->
                    <div class="flex flex-1 flex-col p-6">
                        
                        <!-- Date & Location Meta -->
                        <div class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-2.5">
                            <span class="inline-flex items-center gap-1">
                                <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <?= e(fmt_time($ev['start_at'])) ?>
                            </span>
                            <span>&middot;</span>
                            <span class="inline-flex items-center gap-1 truncate" title="<?= e($ev['venue']) ?>, <?= e($ev['city']) ?>">
                                <svg class="h-3.5 w-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <?= e($ev['city']) ?>
                            </span>
                        </div>

                        <!-- Event Title -->
                        <h3 class="text-lg font-bold text-slate-900 group-hover:text-blue-600 transition leading-snug">
                            <a href="<?= e(url('event.php?id=' . $ev['id'])) ?>">
                                <?= e($ev['title']) ?>
                            </a>
                        </h3>

                        <!-- Venue -->
                        <p class="mt-1 text-xs text-slate-500 line-clamp-1">
                            <?= e($ev['venue']) ?>
                        </p>

                        <!-- Card Footer: Pricing & Action -->
                        <div class="mt-auto pt-5 border-t border-slate-100 flex items-center justify-between gap-2">
                            <div>
                                <span class="text-[11px] uppercase tracking-wider text-slate-400 font-semibold block">Price</span>
                                <span class="text-base font-extrabold text-slate-900">
                                    <?php if ($ev['min_price'] === null): ?>
                                        <span class="text-xs font-semibold text-slate-500">Coming soon</span>
                                    <?php elseif ((float)$ev['min_price'] == 0): ?>
                                        <span class="text-emerald-600">Free Entry</span>
                                    <?php else: ?>
                                        From <?= e(money($ev['min_price'])) ?>
                                    <?php endif; ?>
                                </span>
                            </div>

                            <div>
                                <?php if ($ev['status'] === 'cancelled'): ?>
                                    <span class="inline-flex rounded-lg bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-700">Cancelled</span>
                                <?php elseif ($ev['min_price'] !== null && $left === 0): ?>
                                    <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">Sold out</span>
                                <?php else: ?>
                                    <a href="<?= e(url('event.php?id=' . $ev['id'])) ?>" 
                                       class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white group-hover:bg-blue-600 transition shadow-sm">
                                        Book Tickets
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total > $perPage): ?>
            <div class="mt-12 flex justify-center">
                <?= pager_links($page, $total, $perPage) ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</section>

<!-- SECTION 4: Browse by Category Visual Showcase -->
<section id="browse-categories" class="py-16 bg-slate-100/70 border-t border-slate-200">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Categories</span>
            <h2 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Explore by Passion</h2>
            <p class="text-sm text-slate-500 mt-2">Whatever you love, find live experiences created by passionate organizers across the country.</p>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
            <?php foreach ($categories as $cat): 
                $meta = $categoryImages[$cat['id']] ?? [
                    'img' => 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=600&q=80',
                    'label' => $cat['name']
                ];
            ?>
                <a href="<?= e(url('index.php?category=' . $cat['id'] . '#events')) ?>" 
                   class="group relative overflow-hidden rounded-2xl aspect-[4/5] shadow-sm hover:shadow-lg transition-all duration-300 border border-slate-200/50">
                    <img src="<?= e($meta['img']) ?>" alt="<?= e($cat['name']) ?>" 
                         class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/40 to-transparent"></div>
                    <div class="absolute bottom-4 left-4 right-4 text-white">
                        <div class="flex items-center gap-2 mb-1 text-sky-400">
                            <?= get_category_svg((int)$cat['id']) ?>
                        </div>
                        <h4 class="text-base font-bold text-white group-hover:text-sky-300 transition"><?= e($cat['name']) ?></h4>
                        <span class="text-[11px] font-medium text-slate-300 group-hover:text-white transition flex items-center gap-1 mt-1">
                            Browse Events
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- SECTION 5: How It Works Visual Guide -->
<section id="how-it-works" class="py-20 bg-white border-t border-slate-200">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-16">
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Simplicity &amp; Speed</span>
            <h2 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">How TicketNest Works</h2>
            <p class="text-sm text-slate-500 mt-2">Get your official event pass in 3 seamless steps without long ticket booth lines.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-10">
            <!-- Step 1 -->
            <div class="relative rounded-2xl bg-slate-50 p-8 border border-slate-200/80">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-900 text-white font-extrabold text-lg shadow-sm mb-6">
                    1
                </div>
                <h3 class="text-lg font-bold text-slate-900">Discover &amp; Select Tiers</h3>
                <p class="mt-2 text-sm text-slate-500 leading-relaxed">
                    Filter by date, city, or event category. Choose between General Admission, VIP passes, student discounts, and early-bird bundles.
                </p>
            </div>

            <!-- Step 2 -->
            <div class="relative rounded-2xl bg-slate-50 p-8 border border-slate-200/80">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-600 text-white font-extrabold text-lg shadow-sm mb-6">
                    2
                </div>
                <h3 class="text-lg font-bold text-slate-900">Instant Seat Hold &amp; Checkout</h3>
                <p class="mt-2 text-sm text-slate-500 leading-relaxed">
                    Seats are held for 10 minutes while you review your order and complete payment securely.
                </p>
            </div>

            <!-- Step 3 -->
            <div class="relative rounded-2xl bg-slate-50 p-8 border border-slate-200/80">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-600 text-white font-extrabold text-lg shadow-sm mb-6">
                    3
                </div>
                <h3 class="text-lg font-bold text-slate-900">Instant QR Pass &amp; Fast Gate Entry</h3>
                <p class="mt-2 text-sm text-slate-500 leading-relaxed">
                    Download scannable PDF e-tickets right on your smartphone. Gate staff scan your pass in seconds with zero paper waste.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- SECTION 6: Organiser Call to Action -->
<section class="py-16 bg-slate-900 text-white border-t border-slate-800">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row items-center justify-between gap-8 rounded-3xl bg-slate-800/60 p-8 lg:p-12 border border-slate-700/80">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-800 px-3.5 py-1 text-xs font-semibold text-slate-300 border border-slate-700 mb-4">
                    For Organisers &amp; Creators
                </span>
                <h2 class="text-2xl sm:text-4xl font-extrabold tracking-tight">
                    Hosting a concert, summit or workshop?
                </h2>
                <p class="mt-3 text-slate-300 text-sm sm:text-base leading-relaxed">
                    Publish your event in minutes. Manage multi-tier tickets, track revenue in real-time, validate attendees with our high-speed mobile camera scanner, and prevent counterfeit passes.
                </p>
            </div>
            <div class="flex flex-col sm:flex-row gap-4 shrink-0 w-full sm:w-auto">
                <a href="<?= e(url('admin/event_form.php')) ?>" class="inline-flex items-center justify-center rounded-xl bg-white px-6 py-3.5 text-sm font-bold text-slate-900 shadow-sm hover:bg-slate-100 transition active:scale-[0.98]">
                    Create an Event
                </a>
                <a href="<?= e(url('admin/checkin.php')) ?>" class="inline-flex items-center justify-center rounded-xl bg-slate-800 border border-slate-700 px-6 py-3.5 text-sm font-semibold text-white hover:bg-slate-700 transition">
                    Launch Gate Scanner
                </a>
            </div>
        </div>
    </div>
</section>

<!-- SECTION 7: Verified Attendee Reviews -->
<section class="py-20 bg-slate-50 border-t border-slate-200">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-14">
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Testimonials</span>
            <h2 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Loved by Fans &amp; Attendees</h2>
            <p class="text-sm text-slate-500 mt-2">See why thousands of event lovers trust TicketNest for their live experiences.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="rounded-2xl bg-white p-7 border border-slate-200 shadow-sm">
                <div class="flex items-center gap-1 text-amber-400 mb-3">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <svg class="h-4 w-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    <?php endfor; ?>
                </div>
                <p class="text-sm text-slate-600 leading-relaxed italic">
                    &ldquo;Booking tickets for Dhaka Indie Night was unbelievably smooth. Got my e-ticket PDF instantly and the gate scanner let me in within 2 seconds!&rdquo;
                </p>
                <div class="mt-6 flex items-center gap-3">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=120&q=80" alt="Ayesha Khan" class="h-10 w-10 rounded-full object-cover">
                    <div>
                        <div class="text-sm font-bold text-slate-900">Ayesha Khan</div>
                        <div class="text-xs text-slate-500">Music Enthusiast, Dhaka</div>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-white p-7 border border-slate-200 shadow-sm">
                <div class="flex items-center gap-1 text-amber-400 mb-3">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <svg class="h-4 w-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    <?php endfor; ?>
                </div>
                <p class="text-sm text-slate-600 leading-relaxed italic">
                    &ldquo;The real-time seat hold and instant QR pass generation gave me complete peace of mind while coordinating tickets for my team.&rdquo;
                </p>
                <div class="mt-6 flex items-center gap-3">
                    <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=120&q=80" alt="Tanvir Hasan" class="h-10 w-10 rounded-full object-cover">
                    <div>
                        <div class="text-sm font-bold text-slate-900">Tanvir Hasan</div>
                        <div class="text-xs text-slate-500">Lead Engineer, Chaldal</div>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-white p-7 border border-slate-200 shadow-sm">
                <div class="flex items-center gap-1 text-amber-400 mb-3">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <svg class="h-4 w-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    <?php endfor; ?>
                </div>
                <p class="text-sm text-slate-600 leading-relaxed italic">
                    &ldquo;We used TicketNest scanner at our marathon finish line. Scanned over 800 participants with zero delays or server crashes. Highly recommended!&rdquo;
                </p>
                <div class="mt-6 flex items-center gap-3">
                    <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=120&q=80" alt="Farhan Ahmed" class="h-10 w-10 rounded-full object-cover">
                    <div>
                        <div class="text-sm font-bold text-slate-900">Farhan Ahmed</div>
                        <div class="text-xs text-slate-500">Sports Director, CTG Club</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
