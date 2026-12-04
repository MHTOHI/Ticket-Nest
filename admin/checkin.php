<?php
// Gate check-in: type the ticket code, scan with USB barcode scanner, or use device camera.
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_staff();

$code = strtoupper(trim((string)($_GET['code'] ?? $_POST['code'] ?? '')));
$ticket = null;
$result = null;

if ($code !== '') {
    $stmt = $pdo->prepare(
        'SELECT t.*, r.booking_ref, r.status AS booking_status, r.id AS registration_id,
                e.title AS event_title, e.start_at, e.end_at, e.status AS event_status,
                tt.name AS ticket_type_name, u.name AS checker_name
         FROM tickets t
         JOIN registrations r ON r.id = t.registration_id
         JOIN events e ON e.id = r.event_id
         JOIN ticket_types tt ON tt.id = r.ticket_type_id
         LEFT JOIN users u ON u.id = t.checked_in_by
         WHERE t.ticket_code = ?'
    );
    $stmt->execute([$code]);
    $ticket = $stmt->fetch();
}

if (is_post() && $ticket) {
    verify_csrf();
    $nowStr = date('Y-m-d H:i:s');
    // Only a valid ticket of a confirmed booking can be admitted, and only once (MySQL & SQLite compatible).
    $stmt = $pdo->prepare(
        "UPDATE tickets
         SET status = 'used', checked_in_at = ?, checked_in_by = ?
         WHERE id = ? AND status = 'valid'
           AND registration_id IN (SELECT id FROM registrations WHERE id = ? AND status = 'confirmed')"
    );
    $stmt->execute([$nowStr, $admin['id'], $ticket['id'], $ticket['registration_id']]);
    if ($stmt->rowCount()) {
        flash('success', 'Checked in: ' . $ticket['attendee_name'] . ' (' . $ticket['ticket_code'] . '). Pass is now USED.');
    } else {
        flash('error', 'Ticket could not be checked in - it is ' . $ticket['status'] . '.');
    }
    redirect('admin/checkin.php?code=' . urlencode($code));
}

$pageTitle = 'Gate Ticket Scanner';
$activeNav = 'admin-checkin';
require __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-8 mb-8">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                    Gate Access Control
                </span>
                <span class="text-xs text-slate-500">Staff: <?= e($admin['name']) ?></span>
            </div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Ticket Scanner &amp; Check-In</h1>
            <p class="text-sm text-slate-500 mt-1">Validate attendee passes via device camera or USB barcode scanner.</p>
        </div>

        <div>
            <button type="button" id="toggle-camera-btn" 
                    class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-md hover:bg-slate-800 transition">
                <span>📷 Open Live Camera</span>
            </button>
        </div>
    </div>

    <!-- Live Camera Scanner Box -->
    <div id="camera-box" class="hidden mb-8 rounded-3xl bg-slate-900 p-6 text-white text-center shadow-xl border border-slate-800">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-400">Live Camera Stream</h3>
            <button type="button" id="stop-camera-btn" class="text-xs text-slate-400 hover:text-white bg-slate-800 px-3 py-1 rounded-lg">
                Close Camera &times;
            </button>
        </div>
        <div class="relative mx-auto max-w-md overflow-hidden rounded-2xl bg-black border-2 border-indigo-500/50 shadow-inner">
            <video id="camera-feed" class="w-full max-h-72 object-cover" playsinline></video>
            <div class="absolute inset-0 border-2 border-indigo-400/40 rounded-2xl pointer-events-none flex items-center justify-center">
                <div class="h-44 w-44 border-2 border-dashed border-white/60 rounded-xl animate-pulse"></div>
            </div>
        </div>
        <p id="camera-status" class="mt-3 text-xs text-slate-400 font-mono">Initializing camera sensor...</p>
    </div>

    <!-- Manual Code Lookup Form -->
    <section class="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-sm mb-8">
        <form method="get" class="space-y-3">
            <label for="code" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                Ticket Code or Scan Input
            </label>
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 font-mono">
                        #
                    </div>
                    <input id="code" name="code" value="<?= e($code) ?>" placeholder="e.g. TKT-7KQ2-M9XA" required autofocus autocomplete="off"
                           class="w-full rounded-xl border border-slate-300 pl-9 pr-4 py-3 font-mono text-base font-bold tracking-wider text-slate-900 uppercase focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <button type="submit" 
                        class="rounded-xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white shadow-md hover:bg-indigo-700 transition shrink-0">
                    Verify Code
                </button>
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1">
                <span>Tip: Works seamlessly with USB hardware barcode scanners or handheld terminals.</span>
            </div>
        </form>

        <!-- Quick Demo Ticket Codes for 1-Click Testing -->
        <div class="mt-6 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-2 text-xs">
            <span class="text-slate-400 font-medium">Sample Passes:</span>
            <a href="?code=TKT-7KQ2-M9XA" class="rounded-lg bg-emerald-50 px-2.5 py-1 font-mono font-bold text-emerald-800 border border-emerald-200 hover:bg-emerald-100">
                TKT-7KQ2-M9XA (Valid)
            </a>
            <a href="?code=TKT-7KQ2-M9XB" class="rounded-lg bg-emerald-50 px-2.5 py-1 font-mono font-bold text-emerald-800 border border-emerald-200 hover:bg-emerald-100">
                TKT-7KQ2-M9XB (Valid)
            </a>
            <a href="?code=TKT-3HTW-8RNP" class="rounded-lg bg-amber-50 px-2.5 py-1 font-mono font-bold text-amber-800 border border-amber-200 hover:bg-amber-100">
                TKT-3HTW-8RNP (Pending)
            </a>
            <a href="?code=TKT-9VDC-4LEZ" class="rounded-lg bg-rose-50 px-2.5 py-1 font-mono font-bold text-rose-800 border border-rose-200 hover:bg-rose-100">
                TKT-9VDC-4LEZ (Void)
            </a>
        </div>
    </section>

    <!-- Scan Result Verdict Card -->
    <?php if ($code !== '' && !$ticket): ?>
        <div class="rounded-3xl bg-rose-50 p-8 border border-rose-200 text-center shadow-sm">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-600 text-white font-extrabold text-2xl mb-3 shadow-md shadow-rose-600/30">
                ✕
            </div>
            <h2 class="text-xl font-black text-rose-900">Invalid / Unrecognized Pass</h2>
            <p class="mt-1 text-sm text-rose-700">No ticket exists in the database with the code <code class="font-bold"><?= e($code) ?></code>.</p>
        </div>
    <?php elseif ($ticket):
        $ok = ($ticket['status'] === 'valid' && $ticket['booking_status'] === 'confirmed');
        $cardBg = $ok ? 'bg-emerald-50 border-emerald-200' : ($ticket['status'] === 'used' ? 'bg-amber-50 border-amber-200' : 'bg-rose-50 border-rose-200');
        $textColor = $ok ? 'text-emerald-950' : ($ticket['status'] === 'used' ? 'text-amber-950' : 'text-rose-950');
    ?>
        <div class="rounded-3xl p-8 border shadow-md <?= $cardBg ?> <?= $textColor ?>">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-black/10 pb-6">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl font-black text-2xl text-white shadow-md <?= $ok ? 'bg-emerald-600' : ($ticket['status'] === 'used' ? 'bg-amber-600' : 'bg-rose-600') ?>">
                        <?= $ok ? '✓' : ($ticket['status'] === 'used' ? '⚠' : '✕') ?>
                    </div>
                    <div>
                        <h2 class="text-2xl font-black">
                            <?php if ($ok): ?>Valid Pass &ndash; Clear for Entry
                            <?php elseif ($ticket['status'] === 'used'): ?>Warning &ndash; Already Used Pass
                            <?php else: ?>Entry Denied (<?= e(status_label($ticket['status'])) ?>)<?php endif; ?>
                        </h2>
                        <span class="font-mono text-xs font-bold opacity-75">Ticket Code: <?= e($ticket['ticket_code']) ?></span>
                    </div>
                </div>

                <div>
                    <?= status_badge($ticket['status']) ?>
                </div>
            </div>

            <!-- Details List -->
            <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div class="rounded-xl bg-white/70 p-4 border border-black/5">
                    <dt class="font-bold uppercase tracking-wider text-slate-500">Attendee Name</dt>
                    <dd class="mt-1 text-base font-extrabold text-slate-900"><?= e($ticket['attendee_name']) ?></dd>
                </div>
                <div class="rounded-xl bg-white/70 p-4 border border-black/5">
                    <dt class="font-bold uppercase tracking-wider text-slate-500">Event</dt>
                    <dd class="mt-1 font-bold text-slate-900"><?= e($ticket['event_title']) ?></dd>
                </div>
                <div class="rounded-xl bg-white/70 p-4 border border-black/5">
                    <dt class="font-bold uppercase tracking-wider text-slate-500">Tier / Section</dt>
                    <dd class="mt-1 font-bold text-slate-900"><?= e($ticket['ticket_type_name']) ?></dd>
                </div>
                <div class="rounded-xl bg-white/70 p-4 border border-black/5">
                    <dt class="font-bold uppercase tracking-wider text-slate-500">Order Reference</dt>
                    <dd class="mt-1 font-mono font-bold text-slate-900"><?= e($ticket['booking_ref']) ?> (<?= status_label($ticket['booking_status']) ?>)</dd>
                </div>
                <?php if ($ticket['checked_in_at']): ?>
                    <div class="sm:col-span-2 rounded-xl bg-amber-100/70 p-4 border border-amber-300">
                        <dt class="font-bold uppercase tracking-wider text-amber-800">Checked In At Gate</dt>
                        <dd class="mt-0.5 text-xs text-amber-900 font-bold"><?= e(fmt_datetime($ticket['checked_in_at'])) ?> by <?= e($ticket['checker_name'] ?? 'Staff') ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <!-- Admit Button -->
            <?php if ($ok): ?>
                <form method="post" class="mt-6">
                    <?= csrf_field() ?>
                    <input type="hidden" name="code" value="<?= e($code) ?>">
                    <button class="w-full rounded-2xl bg-emerald-600 py-4 text-base font-extrabold text-white shadow-lg shadow-emerald-600/30 hover:bg-emerald-700 transition flex items-center justify-center gap-2" type="submit">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Admit Attendee &amp; Mark As Used</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</div>

<!-- Camera Javascript -->
<script>
(function() {
    var toggleBtn = document.getElementById('toggle-camera-btn');
    var stopBtn = document.getElementById('stop-camera-btn');
    var cameraBox = document.getElementById('camera-box');
    var video = document.getElementById('camera-feed');
    var status = document.getElementById('camera-status');
    var stream = null;
    var detector = null;
    var scanTimer = null;

    if ('BarcodeDetector' in window) {
        try {
            detector = new BarcodeDetector({ formats: ['code_39', 'qr_code', 'code_128'] });
        } catch(e) { detector = null; }
    }

    function startCamera() {
        cameraBox.classList.remove('hidden');
        status.textContent = 'Requesting camera permissions...';
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
            .then(function(s) {
                stream = s;
                video.srcObject = s;
                video.play();
                status.textContent = 'Camera active. Point towards QR code or barcode.';
                if (detector) {
                    scanTimer = setInterval(detectBarcode, 400);
                } else {
                    status.textContent = 'Camera feed active (Hardware BarcodeDetector API not available in this browser; you can type the code above).';
                }
            })
            .catch(function(err) {
                status.textContent = 'Camera error: ' + err.message;
            });
    }

    function stopCamera() {
        if (scanTimer) clearInterval(scanTimer);
        if (stream) {
            stream.getTracks().forEach(function(track) { track.stop(); });
            stream = null;
        }
        cameraBox.classList.add('hidden');
    }

    function detectBarcode() {
        if (!detector || !video.readyState || video.readyState < 2) return;
        detector.detect(video).then(function(barcodes) {
            if (barcodes.length > 0) {
                var code = barcodes[0].rawValue;
                if (code) {
                    stopCamera();
                    window.location.href = '?code=' + encodeURIComponent(code.trim());
                }
            }
        }).catch(function() {});
    }

    if (toggleBtn) toggleBtn.addEventListener('click', startCamera);
    if (stopBtn) stopBtn.addEventListener('click', stopCamera);
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
