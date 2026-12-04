<?php
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();

// Handle status updates and deletes
if (is_post()) {
    verify_csrf();
    $action = post('action');
    $id = int_param('id');

    if ($action === 'mark_read') {
        $stmt = $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?");
        $stmt->execute([$id]);
        flash('success', 'Inquiry marked as read.');
    } elseif ($action === 'mark_replied') {
        $stmt = $pdo->prepare("UPDATE contact_messages SET status = 'replied' WHERE id = ?");
        $stmt->execute([$id]);
        flash('success', 'Inquiry marked as replied.');
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
        $stmt->execute([$id]);
        flash('success', 'Inquiry deleted successfully.');
    }
    redirect('admin/messages.php');
}

$status = (string)($_GET['status'] ?? '');
$q = trim((string)($_GET['q'] ?? ''));

$where = ['1 = 1'];
$params = [];

if (in_array($status, ['unread', 'read', 'replied'], true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}

if ($q !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}

$stmt = $pdo->prepare('SELECT * FROM contact_messages WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC');
$stmt->execute($params);
$messages = $stmt->fetchAll();

// Counts for filter pills
$totalCount = (int)$pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
$unreadCount = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'")->fetchColumn();
$repliedCount = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'replied'")->fetchColumn();

$pageTitle = 'Contact Inquiries Inbox';
$activeNav = 'admin-messages';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-8 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Support Center</span>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Contact Messages &amp; Inquiries</h1>
            <p class="text-sm text-slate-500 mt-1">Review feedback, booking questions, and support tickets submitted via the public contact form.</p>
        </div>

        <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-2 rounded-2xl bg-white px-4 py-2 border border-slate-200 text-xs font-bold text-slate-700 shadow-xs">
                <span class="h-2 w-2 rounded-full <?= $unreadCount > 0 ? 'bg-rose-500 animate-pulse' : 'bg-emerald-500' ?>"></span>
                <span><?= $unreadCount ?> Unread <?= $unreadCount === 1 ? 'Inquiry' : 'Inquiries' ?></span>
            </span>
        </div>
    </div>

    <!-- Filter Pills & Search Bar -->
    <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <!-- Status Tabs -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="admin/messages.php" 
               class="rounded-full px-4 py-2 text-xs font-semibold transition <?= $status === '' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
                All Messages (<?= $totalCount ?>)
            </a>
            <a href="admin/messages.php?status=unread" 
               class="rounded-full px-4 py-2 text-xs font-semibold transition flex items-center gap-1.5 <?= $status === 'unread' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
                <?php if ($unreadCount > 0): ?>
                    <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                <?php endif; ?>
                <span>Unread (<?= $unreadCount ?>)</span>
            </a>
            <a href="admin/messages.php?status=replied" 
               class="rounded-full px-4 py-2 text-xs font-semibold transition <?= $status === 'replied' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
                Replied (<?= $repliedCount ?>)
            </a>
        </div>

        <!-- Search Input -->
        <form method="get" class="flex items-center gap-2 max-w-sm w-full">
            <?php if ($status): ?>
                <input type="hidden" name="status" value="<?= e($status) ?>">
            <?php endif; ?>
            <div class="relative w-full">
                <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search name, email, subject..."
                       class="w-full rounded-xl border border-slate-300 py-2.5 pl-10 pr-4 text-xs text-slate-900 focus:border-blue-500 focus:ring-blue-500">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white hover:bg-slate-800 transition">
                Search
            </button>
            <?php if ($q !== ''): ?>
                <a href="admin/messages.php<?= $status ? '?status=' . urlencode($status) : '' ?>" class="text-xs text-slate-500 hover:text-slate-900">
                    Reset
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Messages List -->
    <?php if (empty($messages)): ?>
        <div class="rounded-3xl bg-white p-12 text-center border border-slate-200 shadow-xs">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-4">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-slate-900">No Messages Found</h3>
            <p class="mt-1 text-xs text-slate-500">There are no inquiries matching your current filter criteria.</p>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($messages as $m): 
                $isUnread = ($m['status'] === 'unread');
            ?>
                <div class="rounded-3xl bg-white p-6 sm:p-7 border border-slate-200 shadow-xs hover:border-slate-300 transition <?= $isUnread ? 'ring-2 ring-blue-500/20 bg-blue-50/10' : '' ?>">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                        
                        <div class="space-y-1.5 flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <?php if ($m['status'] === 'unread'): ?>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-0.5 text-[10px] font-bold text-rose-800">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-600"></span> Unread
                                    </span>
                                <?php elseif ($m['status'] === 'replied'): ?>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800">
                                        Replied
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-medium text-slate-600">
                                        Read
                                    </span>
                                <?php endif; ?>

                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold text-slate-700">
                                    <?= e($m['subject']) ?>
                                </span>

                                <span class="text-xs text-slate-400">
                                    &middot; <?= e(fmt_date($m['created_at'])) ?> at <?= e(fmt_time($m['created_at'])) ?>
                                </span>
                            </div>

                            <h3 class="text-base font-bold text-slate-900 pt-1">
                                <?= e($m['name']) ?> 
                                <a href="mailto:<?= e($m['email']) ?>" class="font-normal text-xs text-blue-600 hover:underline">
                                    &lt;<?= e($m['email']) ?>&gt;
                                </a>
                            </h3>

                            <div class="mt-3 text-xs sm:text-sm text-slate-700 bg-slate-50/80 rounded-2xl p-4 border border-slate-100 whitespace-pre-wrap leading-relaxed">
                                <?= e($m['message']) ?>
                            </div>
                        </div>

                        <!-- Action Controls -->
                        <div class="flex flex-wrap sm:flex-col items-center gap-2 shrink-0 pt-2 sm:pt-0">
                            <a href="mailto:<?= e($m['email']) ?>?subject=<?= urlencode('Re: ' . $m['subject'] . ' - TicketNest Support') ?>" 
                               class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white shadow-xs hover:bg-slate-800 transition w-full">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                <span>Reply via Email</span>
                            </a>

                            <?php if ($m['status'] === 'unread'): ?>
                                <form method="post" class="w-full">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="mark_read">
                                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                    <button type="submit" class="w-full rounded-xl bg-white border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                        Mark as Read
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if ($m['status'] !== 'replied'): ?>
                                <form method="post" class="w-full">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="mark_replied">
                                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                    <button type="submit" class="w-full rounded-xl bg-white border border-emerald-300 text-emerald-800 px-3.5 py-2 text-xs font-semibold hover:bg-emerald-50 transition">
                                        Mark as Replied
                                    </button>
                                </form>
                            <?php endif; ?>

                            <form method="post" data-confirm="Are you sure you want to permanently delete this inquiry?" class="w-full">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                <button type="submit" class="w-full rounded-xl border border-transparent px-3.5 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                                    Delete
                                </button>
                            </form>
                        </div>

                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
