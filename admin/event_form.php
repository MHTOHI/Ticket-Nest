<?php
// Create or edit an event (?id= for edit).
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();

$id = int_param('id');
$event = null;
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM events WHERE id = ?');
    $stmt->execute([$id]);
    $event = $stmt->fetch();
    if (!$event) {
        http_response_code(404);
        exit('Event not found.');
    }
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$data = $event ?? ['category_id' => '', 'title' => '', 'description' => '', 'venue' => '', 'city' => '',
                   'start_at' => '', 'end_at' => '', 'status' => 'draft', 'banner' => null];
$errors = [];

if (is_post()) {
    verify_csrf();
    $data = array_merge($data, [
        'category_id' => int_param('category_id'),
        'title'       => post('title'),
        'description' => post('description'),
        'venue'       => post('venue'),
        'city'        => post('city'),
        'start_at'    => post('start_at'),
        'end_at'      => post('end_at'),
        'status'      => post('status'),
    ]);

    if (!in_array($data['category_id'], array_map('intval', array_column($categories, 'id')), true)) {
        $errors['category_id'] = 'Choose a category.';
    }
    if (mb_strlen($data['title']) < 3 || mb_strlen($data['title']) > 150) {
        $errors['title'] = 'Title must be 3-150 characters.';
    }
    if (mb_strlen($data['description']) < 20) {
        $errors['description'] = 'Write at least 20 characters describing the event.';
    }
    if ($data['venue'] === '' || mb_strlen($data['venue']) > 150) {
        $errors['venue'] = 'Venue is required (max 150 characters).';
    }
    if ($data['city'] === '' || mb_strlen($data['city']) > 80) {
        $errors['city'] = 'City is required.';
    }
    $start = DateTime::createFromFormat('Y-m-d\TH:i', $data['start_at']);
    $end   = DateTime::createFromFormat('Y-m-d\TH:i', $data['end_at']);
    if (!$start) {
        $errors['start_at'] = 'Enter a valid start date and time.';
    } elseif (!$event && $start < new DateTime()) {
        $errors['start_at'] = 'A new event must start in the future.';
    }
    if (!$end) {
        $errors['end_at'] = 'Enter a valid end date and time.';
    } elseif ($start && $end <= $start) {
        $errors['end_at'] = 'End must be after the start.';
    }
    if (!in_array($data['status'], ['draft', 'published', 'cancelled'], true)) {
        $errors['status'] = 'Choose a status.';
    }

    $newBanner = null;
    $bannerUrlInput = trim((string)($_POST['banner_url'] ?? ''));

    if (!$errors) {
        try {
            $newBanner = save_banner_upload($_FILES['banner'] ?? []);
        } catch (RuntimeException $ex) {
            $errors['banner'] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $banner = $data['banner'];
        if ($newBanner) {
            delete_banner_file($banner);
            $banner = $newBanner;
        } elseif ($bannerUrlInput !== '') {
            $banner = $bannerUrlInput;
        } elseif (!empty($_POST['remove_banner'])) {
            delete_banner_file($banner);
            $banner = null;
        }

        $values = [$data['category_id'], $data['title'], $data['description'], $data['venue'], $data['city'],
                   $start->format('Y-m-d H:i:00'), $end->format('Y-m-d H:i:00'), $banner, $data['status']];

        $pdo->beginTransaction();
        if ($event) {
            $pdo->prepare(
                'UPDATE events SET category_id = ?, title = ?, description = ?, venue = ?, city = ?,
                        start_at = ?, end_at = ?, banner = ?, status = ? WHERE id = ?'
            )->execute([...$values, $id]);
            $message = 'Event updated.';
            if ($data['status'] === 'cancelled' && $event['status'] !== 'cancelled') {
                $n = cancel_event_bookings($pdo, $id);
                $message .= " Event cancelled: $n booking(s) cancelled and refunded.";
            }
        } else {
            $pdo->prepare(
                'INSERT INTO events (category_id, title, description, venue, city, start_at, end_at, banner, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([...$values, $admin['id']]);
            $id = (int)$pdo->lastInsertId();
            $message = 'Event created. Now add ticket types.';
        }
        $pdo->commit();

        flash('success', $message);
        redirect($event ? 'admin/events.php' : 'admin/ticket_types.php?event_id=' . $id);
    }
}

$pageTitle = $event ? 'Edit Event' : 'Create Event';
$activeNav = 'admin-events';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Breadcrumbs -->
    <div class="mb-6">
        <a href="<?= e(url('admin/events.php')) ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Event Management
        </a>
    </div>

    <div class="rounded-3xl bg-white p-7 sm:p-10 border border-slate-200 shadow-sm">
        <div class="border-b border-slate-100 pb-6 mb-8">
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Event Configuration</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1"><?= $event ? 'Edit Event Details' : 'Create New Event' ?></h1>
            <p class="text-xs text-slate-500 mt-1">Configure event metadata, dates, venue, and high-resolution cover artwork.</p>
        </div>

        <?php if ($errors): ?>
            <div class="mb-6 rounded-xl bg-rose-50 p-4 text-xs font-semibold text-rose-800 border border-rose-200">
                Please correct the highlighted fields before saving.
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" novalidate data-validate class="space-y-6">
            <?= csrf_field() ?>

            <!-- Title -->
            <div>
                <label for="title" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Event Title
                </label>
                <input id="title" name="title" value="<?= e($data['title']) ?>" required minlength="3" maxlength="150"
                       placeholder="e.g. Grand Rock Concert 2026"
                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500 <?= isset($errors['title']) ? 'border-rose-400 bg-rose-50/30' : '' ?>">
                <?php if (isset($errors['title'])): ?>
                    <p class="mt-1 text-xs text-rose-600 font-medium"><?= e($errors['title']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Category & Status -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="category_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Event Category
                    </label>
                    <select id="category_id" name="category_id" required
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500 <?= isset($errors['category_id']) ? 'border-rose-400 bg-rose-50/30' : '' ?>">
                        <option value="">Select Category...</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= (int)$data['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['category_id'])): ?>
                        <p class="mt-1 text-xs text-rose-600 font-medium"><?= e($errors['category_id']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="status" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Publication Status
                    </label>
                    <select id="status" name="status" required
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500 <?= isset($errors['status']) ? 'border-rose-400 bg-rose-50/30' : '' ?>">
                        <?php foreach (['draft' => 'Draft (Hidden from public)', 'published' => 'Published (Live for bookings)', 'cancelled' => 'Cancelled (Auto-refunds all orders)'] as $v => $label): ?>
                            <option value="<?= $v ?>" <?= $data['status'] === $v ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['status'])): ?>
                        <p class="mt-1 text-xs text-rose-600 font-medium"><?= e($errors['status']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Description -->
            <div>
                <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Full Description &amp; Itinerary
                </label>
                <textarea id="description" name="description" rows="5" required minlength="20"
                          placeholder="Describe the event, featured artists, agenda, highlights, and entry requirements..."
                          class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500 <?= isset($errors['description']) ? 'border-rose-400 bg-rose-50/30' : '' ?>"><?= e($data['description']) ?></textarea>
                <?php if (isset($errors['description'])): ?>
                    <p class="mt-1 text-xs text-rose-600 font-medium"><?= e($errors['description']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Venue & City -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="venue" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Venue / Hall / Stadium
                    </label>
                    <input id="venue" name="venue" value="<?= e($data['venue']) ?>" required maxlength="150"
                           placeholder="e.g. Radisson Blu Grand Ballroom"
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500 <?= isset($errors['venue']) ? 'border-rose-400 bg-rose-50/30' : '' ?>">
                    <?php if (isset($errors['venue'])): ?>
                        <p class="mt-1 text-xs text-rose-600 font-medium"><?= e($errors['venue']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="city" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        City
                    </label>
                    <input id="city" name="city" value="<?= e($data['city']) ?>" required maxlength="80"
                           placeholder="e.g. Dhaka"
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500 <?= isset($errors['city']) ? 'border-rose-400 bg-rose-50/30' : '' ?>">
                    <?php if (isset($errors['city'])): ?>
                        <p class="mt-1 text-xs text-rose-600 font-medium"><?= e($errors['city']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Start Time & End Time -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label for="start_at" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Start Date &amp; Time
                    </label>
                    <input id="start_at" type="datetime-local" name="start_at" 
                           value="<?= e(strlen($data['start_at']) > 16 ? dt_local($data['start_at']) : $data['start_at']) ?>" required
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500 <?= isset($errors['start_at']) ? 'border-rose-400 bg-rose-50/30' : '' ?>">
                    <?php if (isset($errors['start_at'])): ?>
                        <p class="mt-1 text-xs text-rose-600 font-medium"><?= e($errors['start_at']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="end_at" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        End Date &amp; Time
                    </label>
                    <input id="end_at" type="datetime-local" name="end_at" 
                           value="<?= e(strlen($data['end_at']) > 16 ? dt_local($data['end_at']) : $data['end_at']) ?>" required
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500 <?= isset($errors['end_at']) ? 'border-rose-400 bg-rose-50/30' : '' ?>">
                    <?php if (isset($errors['end_at'])): ?>
                        <p class="mt-1 text-xs text-rose-600 font-medium"><?= e($errors['end_at']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Banner Cover Artwork (File upload or Image URL) -->
            <div class="rounded-2xl bg-slate-50 p-6 border border-slate-200/80 space-y-4">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Event Banner Artwork (File Upload or Image URL)
                </label>

                <?php if ($data['banner']): ?>
                    <div class="flex items-center gap-4">
                        <img src="<?= e(banner_url($data['banner'])) ?>" alt="Current Banner" class="h-20 w-36 rounded-xl object-cover border border-slate-300 shadow-sm">
                        <label class="flex items-center gap-2 text-xs font-semibold text-rose-600 cursor-pointer">
                            <input type="checkbox" name="remove_banner" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                            Remove current cover image
                        </label>
                    </div>
                <?php endif; ?>

                <div class="space-y-3">
                    <div>
                        <label for="banner_url" class="block text-[11px] font-semibold text-slate-600 mb-1">
                            Option A: Direct Image URL (Unsplash or CDN link)
                        </label>
                        <input id="banner_url" name="banner_url" type="url" 
                               value="<?= (str_starts_with($data['banner'] ?? '', 'http') ? e($data['banner']) : '') ?>"
                               placeholder="https://images.unsplash.com/photo-..."
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="banner" class="block text-[11px] font-semibold text-slate-600 mb-1">
                            Option B: Upload Image File (JPG, PNG, WEBP, max 2 MB)
                        </label>
                        <input id="banner" type="file" name="banner" accept="image/jpeg,image/png,image/webp,image/gif"
                               class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    </div>
                </div>
            </div>

            <!-- Submit Button Row -->
            <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-100">
                <a href="<?= e(url('admin/events.php')) ?>" class="rounded-xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-200 transition">
                    Cancel
                </a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white shadow-md hover:bg-indigo-700 transition">
                    <?= $event ? 'Save Changes' : 'Create &amp; Release Event' ?>
                </button>
            </div>
        </form>
    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
