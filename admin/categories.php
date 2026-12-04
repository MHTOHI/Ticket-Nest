<?php
// CRUD for event categories.
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$errors = [];
$editId = int_param('edit');
$form = ['name' => '', 'description' => ''];
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$editId]);
    $form = $stmt->fetch() ?: $form;
    if (empty($form['id'])) {
        $editId = 0;
    }
}

if (is_post()) {
    verify_csrf();
    if (post('action') === 'delete') {
        try {
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([int_param('id')]);
            flash('success', 'Category deleted.');
        } catch (PDOException $ex) {
            if (!is_constraint_error($ex)) {
                throw $ex;
            }
            flash('error', 'This category still has events. Move or delete those events first.');
        }
        redirect('admin/categories.php');
    }

    $form = ['name' => post('name'), 'description' => post('description')];
    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 60) {
        $errors['name'] = 'Name must be 2-60 characters.';
    }
    if (mb_strlen($form['description']) > 255) {
        $errors['description'] = 'Keep the description under 255 characters.';
    }
    if (!$errors) {
        try {
            if ($editId) {
                $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?')
                    ->execute([$form['name'], $form['description'] ?: null, $editId]);
                flash('success', 'Category updated.');
            } else {
                $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)')
                    ->execute([$form['name'], $form['description'] ?: null]);
                flash('success', 'Category added.');
            }
            redirect('admin/categories.php');
        } catch (PDOException $ex) {
            if (!is_constraint_error($ex)) {
                throw $ex;
            }
            $errors['name'] = 'A category with this name already exists.';
        }
    }
}

$categories = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = c.id) AS event_count
     FROM categories c ORDER BY c.name'
)->fetchAll();

$pageTitle = 'Event Categories';
$activeNav = 'admin-events';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Breadcrumbs & Header -->
    <div class="mb-6">
        <a href="<?= e(url('admin/events.php')) ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Events Directory
        </a>
    </div>

    <div class="border-b border-slate-200 pb-8 mb-8">
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Taxonomy</span>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Event Categories</h1>
        <p class="text-sm text-slate-500 mt-1">Organize experiences into discoverable themes like Concerts, Conferences, and Festivals.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Left: Categories List (7 cols) -->
        <div class="lg:col-span-7">
            <div class="overflow-hidden rounded-3xl bg-white border border-slate-200 shadow-sm">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900">Current Categories</h2>
                    <span class="text-xs font-mono text-slate-400"><?= count($categories) ?> categories</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-4">Name</th>
                                <th class="px-6 py-4">Description</th>
                                <th class="px-6 py-4">Events</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($categories as $c): ?>
                                <tr class="hover:bg-slate-50/80 transition <?= $editId === (int)$c['id'] ? 'bg-indigo-50/50' : '' ?>">
                                    <td class="px-6 py-4 font-bold text-slate-900">
                                        <?= e($c['name']) ?>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 max-w-xs truncate">
                                        <?= e($c['description'] ?: '—') ?>
                                    </td>
                                    <td class="px-6 py-4 font-mono font-semibold">
                                        <a href="<?= e(url('index.php?category=' . $c['id'])) ?>" class="text-indigo-600 hover:underline">
                                            <?= (int)$c['event_count'] ?> live
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-right space-x-1 whitespace-nowrap">
                                        <a href="?edit=<?= (int)$c['id'] ?>" class="rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                            Edit
                                        </a>
                                        <form method="post" class="inline" data-confirm="Delete category &quot;<?= e($c['name']) ?>&quot;?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                            <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Category Form (5 cols) -->
        <div class="lg:col-span-5">
            <div class="rounded-3xl bg-white p-7 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-6">
                    <h3 class="text-base font-bold text-slate-900"><?= $editId ? 'Edit Category' : 'Create Category' ?></h3>
                    <?php if ($editId): ?>
                        <a href="admin/categories.php" class="text-xs font-semibold text-indigo-600 hover:underline">+ New</a>
                    <?php endif; ?>
                </div>

                <form method="post" class="space-y-4">
                    <?= csrf_field() ?>

                    <div>
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Category Name</label>
                        <input id="name" name="name" value="<?= e($form['name']) ?>" required minlength="2" maxlength="60" placeholder="e.g. Comedy, Film, Sports"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
                        <?php if (isset($errors['name'])): ?>
                            <p class="mt-1 text-xs text-rose-600"><?= e($errors['name']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Description (Optional)</label>
                        <textarea id="description" name="description" rows="3" maxlength="255" placeholder="Short description of events under this topic..."
                                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500"><?= e($form['description']) ?></textarea>
                        <?php if (isset($errors['description'])): ?>
                            <p class="mt-1 text-xs text-rose-600"><?= e($errors['description']) ?></p>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-indigo-600 py-3 text-xs font-bold text-white shadow-md hover:bg-indigo-700 transition">
                        <?= $editId ? 'Save Category' : 'Create Category' ?>
                    </button>
                </form>
            </div>
        </div>

    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
