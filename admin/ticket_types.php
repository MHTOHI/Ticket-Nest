<?php
// CRUD for the ticket types of one event.
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$eventId = int_param('event_id');
$stmt = $pdo->prepare('SELECT * FROM events WHERE id = ?');
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) {
    http_response_code(404);
    exit('Event not found.');
}

$errors = [];
$editId = int_param('edit');
$form = ['name' => '', 'description' => '', 'price' => '', 'quantity' => '', 'max_per_order' => 10];

if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM ticket_types WHERE id = ? AND event_id = ?');
    $stmt->execute([$editId, $eventId]);
    $form = $stmt->fetch() ?: $form;
    if (empty($form['id'])) {
        $editId = 0;
    }
}

if (is_post()) {
    verify_csrf();
    $action = post('action');

    if ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM ticket_types WHERE id = ? AND event_id = ?')->execute([int_param('id'), $eventId]);
            flash('success', 'Ticket type deleted.');
        } catch (PDOException $ex) {
            if (!is_constraint_error($ex)) {
                throw $ex;
            }
            flash('error', 'This ticket type already has bookings and cannot be deleted. Reduce its quantity to stop sales instead.');
        }
        redirect('admin/ticket_types.php?event_id=' . $eventId);
    }

    // add or update
    $form = [
        'id'            => $editId,
        'name'          => post('name'),
        'description'   => post('description'),
        'price'         => post('price'),
        'quantity'      => post('quantity'),
        'max_per_order' => post('max_per_order'),
    ];
    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 60) {
        $errors['name'] = 'Name must be 2-60 characters.';
    }
    if (mb_strlen($form['description']) > 255) {
        $errors['description'] = 'Keep the description under 255 characters.';
    }
    if (!is_numeric($form['price']) || $form['price'] < 0 || $form['price'] > 1000000) {
        $errors['price'] = 'Enter a price of 0 or more (0 = free).';
    }
    if (filter_var($form['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]) === false) {
        $errors['quantity'] = 'Quantity must be a whole number from 1 to 100000.';
    } elseif ($editId && (int)$form['quantity'] < ($held = seats_held($pdo, $editId))) {
        $errors['quantity'] = "$held seats are already booked - quantity cannot be lower than that.";
    }
    if (filter_var($form['max_per_order'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]) === false) {
        $errors['max_per_order'] = 'Max per order must be 1-10.';
    }

    if (!$errors) {
        $values = [$form['name'], $form['description'] ?: null, round((float)$form['price'], 2), (int)$form['quantity'], (int)$form['max_per_order']];
        try {
            if ($editId) {
                $pdo->prepare('UPDATE ticket_types SET name = ?, description = ?, price = ?, quantity = ?, max_per_order = ? WHERE id = ? AND event_id = ?')
                    ->execute([...$values, $editId, $eventId]);
                flash('success', 'Ticket tier updated. Existing bookings keep their agreed price.');
            } else {
                $pdo->prepare('INSERT INTO ticket_types (name, description, price, quantity, max_per_order, event_id) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([...$values, $eventId]);
                flash('success', 'Ticket tier added.');
            }
            redirect('admin/ticket_types.php?event_id=' . $eventId);
        } catch (PDOException $ex) {
            if (!is_constraint_error($ex)) {
                throw $ex;
            }
            $errors['name'] = 'This event already has a ticket tier with that name.';
        }
    }
}

$types = ticket_types_with_availability($pdo, $eventId);

$pageTitle = 'Ticket Tiers - ' . $event['title'];
$activeNav = 'admin-events';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Breadcrumbs -->
    <div class="mb-6">
        <a href="<?= e(url('admin/events.php')) ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Events
        </a>
    </div>

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-8 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Ticket Inventory</span>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1"><?= e($event['title']) ?></h1>
            <p class="text-xs text-slate-500 mt-1"><?= e(fmt_datetime($event['start_at'])) ?> &middot; <?= status_badge($event['status']) ?></p>
        </div>

        <div class="flex items-center gap-2">
            <a href="<?= e(url('admin/event_form.php?id=' . $eventId)) ?>" class="rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition">
                Edit Event
            </a>
            <a href="<?= e(url('event.php?id=' . $eventId)) ?>" class="rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white hover:bg-slate-800 transition">
                View Public Page
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Left: Current Tiers Table (7 cols) -->
        <div class="lg:col-span-7">
            <div class="overflow-hidden rounded-3xl bg-white border border-slate-200 shadow-sm">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900">Configured Tiers</h2>
                    <span class="text-xs font-mono text-slate-400"><?= count($types) ?> tiers</span>
                </div>

                <?php if (!$types): ?>
                    <div class="p-12 text-center text-slate-500 text-xs">
                        No ticket tiers released yet. Add your first tier (e.g. Early Bird, General Admission, VIP) using the form.
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-600">
                            <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-5 py-3.5">Tier</th>
                                    <th class="px-5 py-3.5">Price</th>
                                    <th class="px-5 py-3.5">Reserved</th>
                                    <th class="px-5 py-3.5">Remaining</th>
                                    <th class="px-5 py-3.5">Max/Order</th>
                                    <th class="px-5 py-3.5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($types as $t): ?>
                                    <tr class="hover:bg-slate-50/80 transition <?= $editId === (int)$t['id'] ? 'bg-indigo-50/50' : '' ?>">
                                        <td class="px-5 py-4">
                                            <span class="font-bold text-slate-900 block"><?= e($t['name']) ?></span>
                                            <?php if ($t['description']): ?>
                                                <span class="text-slate-400 text-[11px]"><?= e($t['description']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-5 py-4 font-extrabold text-slate-900 whitespace-nowrap">
                                            <?= (float)$t['price'] == 0 ? '<span class="text-emerald-600">Free</span>' : e(money($t['price'])) ?>
                                        </td>
                                        <td class="px-5 py-4 font-mono font-bold text-indigo-600">
                                            <?= (int)$t['held'] ?>
                                        </td>
                                        <td class="px-5 py-4 font-mono">
                                            <?= (int)$t['available'] ?> / <?= (int)$t['quantity'] ?>
                                        </td>
                                        <td class="px-5 py-4 font-mono">
                                            <?= (int)$t['max_per_order'] ?>
                                        </td>
                                        <td class="px-5 py-4 text-right space-x-1 whitespace-nowrap">
                                            <a href="?event_id=<?= $eventId ?>&edit=<?= (int)$t['id'] ?>" class="rounded-lg bg-indigo-50 px-2 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                                Edit
                                            </a>
                                            <form method="post" class="inline" data-confirm="Delete tier &quot;<?= e($t['name']) ?>&quot;?">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                                <button type="submit" class="rounded-lg bg-rose-50 px-2 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                                    Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Create / Edit Tier Form (5 cols) -->
        <div class="lg:col-span-5">
            <div class="rounded-3xl bg-white p-7 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-6">
                    <h3 class="text-base font-bold text-slate-900"><?= $editId ? 'Edit Ticket Tier' : 'Add Ticket Tier' ?></h3>
                    <?php if ($editId): ?>
                        <a href="admin/ticket_types.php?event_id=<?= $eventId ?>" class="text-xs font-semibold text-indigo-600 hover:underline">+ New</a>
                    <?php endif; ?>
                </div>

                <form method="post" class="space-y-4">
                    <?= csrf_field() ?>

                    <div>
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Tier Name</label>
                        <input id="name" name="name" value="<?= e($form['name']) ?>" required minlength="2" maxlength="60" placeholder="e.g. VIP Front Zone, Early Bird"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
                        <?php if (isset($errors['name'])): ?>
                            <p class="mt-1 text-xs text-rose-600"><?= e($errors['name']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Perks &amp; Inclusions (Optional)</label>
                        <input id="description" name="description" value="<?= e($form['description']) ?>" maxlength="255" placeholder="e.g. Includes welcome drinks &amp; lanyard pass"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="price" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Price (0 = Free)</label>
                            <input id="price" name="price" type="number" step="0.01" min="0" value="<?= e($form['price']) ?>" required placeholder="0.00"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-900 focus:border-indigo-500">
                            <?php if (isset($errors['price'])): ?>
                                <p class="mt-1 text-xs text-rose-600"><?= e($errors['price']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="quantity" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Total Capacity</label>
                            <input id="quantity" name="quantity" type="number" min="1" max="100000" value="<?= e($form['quantity']) ?>" required placeholder="e.g. 200"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-900 focus:border-indigo-500">
                            <?php if (isset($errors['quantity'])): ?>
                                <p class="mt-1 text-xs text-rose-600"><?= e($errors['quantity']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div>
                        <label for="max_per_order" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Max Tickets Per Order (1 - 10)</label>
                        <input id="max_per_order" name="max_per_order" type="number" min="1" max="10" value="<?= e($form['max_per_order']) ?>" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-indigo-500">
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-indigo-600 py-3 text-xs font-bold text-white shadow-md hover:bg-indigo-700 transition">
                        <?= $editId ? 'Save Tier Changes' : 'Create Ticket Tier' ?>
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
