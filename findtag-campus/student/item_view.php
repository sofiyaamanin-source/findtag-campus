<?php
require_once __DIR__ . '/../includes/init.php';
$user = require_role('student');
$uid  = (int)$user['id'];
$id   = (int)($_GET['id'] ?? 0);

// Owners can only open their own items
$stmt = db()->prepare('SELECT * FROM items WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $uid]);
$item = $stmt->fetch();
if (!$item) {
    flash('warning', 'Item not found.');
    redirect('student/items.php');
}

$stmt = db()->prepare("SELECT COUNT(*) FROM found_reports WHERE item_id = ? AND status IN ('pending','deposited')");
$stmt->execute([$id]);
$hasOpenReport = (int)$stmt->fetchColumn() > 0;

/* ---------------- Owner actions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post('action');

    if ($action === 'mark_lost' && $item['status'] === 'active') {
        db()->prepare("UPDATE items SET status = 'lost' WHERE id = ?")->execute([$id]);
        log_status($id, 'lost', 'Owner marked the item as lost.', $uid);
        flash('info', 'Marked as lost. Anyone who scans the tag will see that you are looking for it.');
    } elseif ($action === 'mark_safe' && $item['status'] === 'lost') {
        db()->prepare("UPDATE items SET status = 'active' WHERE id = ?")->execute([$id]);
        log_status($id, 'active', 'Owner found the item themselves.', $uid);
        flash('success', 'Great! The item is back to Protected.');
    } elseif ($action === 'delete') {
        if ($hasOpenReport) {
            flash('danger', 'This item has an open found-item report, so it cannot be deleted yet.');
        } else {
            db()->prepare('DELETE FROM items WHERE id = ? AND user_id = ?')->execute([$id, $uid]);
            flash('success', 'Item and its QR tag were deleted.');
            redirect('student/items.php');
        }
    }
    redirect('student/item_view.php?id=' . $id);
}

$stmt = db()->prepare('SELECT * FROM item_status_history WHERE item_id = ? ORDER BY created_at DESC, id DESC');
$stmt->execute([$id]);
$history = $stmt->fetchAll();

$stmt = db()->prepare('SELECT fr.*, cp.name AS point_name, cp.location AS point_location, cp.opening_hours
                       FROM found_reports fr JOIN collection_points cp ON cp.id = fr.collection_point_id
                       WHERE fr.item_id = ? ORDER BY fr.created_at DESC');
$stmt->execute([$id]);
$reports = $stmt->fetchAll();
$latest = $reports[0] ?? null;

// Progress tracker: 1 Registered · 2 Found · 3 At counter · 4 Collected
$stage = 1;
if ($latest && $latest['status'] === 'pending')   $stage = 2;
if ($latest && $latest['status'] === 'deposited') $stage = 3;
if ($latest && $latest['status'] === 'collected' && $item['status'] === 'active') $stage = 4;

$finderUrl = absolute_url('found.php?tag=' . $item['tag_code']);
$isLocal   = preg_match('#^https?://(localhost|127\.0\.0\.1)#', $finderUrl);

$pageTitle = $item['item_name'];
$activeNav = 'items';
require __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
    <div>
        <a href="<?= url('student/items.php') ?>" class="small fw-semibold"><i class="bi bi-arrow-left me-1"></i>My items</a>
        <h2 class="mt-1"><?= e($item['item_name']) ?></h2>
        <p><?= e($item['category']) ?> · Registered <?= e(fmt_dt($item['created_at'], false)) ?></p>
    </div>
    <?= status_badge($item['status']) ?>
</div>

<div class="row g-4">
    <!-- QR tag -->
    <div class="col-lg-5 col-xl-4">
        <div class="ft-card ft-card-body text-center">
            <div class="print-area">
                <div class="qr-tag">
                    <div class="qr-tag-head">
                        <img src="<?= asset('img/logo.svg') ?>" width="28" height="28" alt="">
                        <div class="text-start"><strong>FindTag Campus</strong><small><?= e(UNIVERSITY_NAME) ?></small></div>
                    </div>
                    <div class="qr-tag-body">
                        <div class="qr-box" data-qr="<?= e($finderUrl) ?>"></div>
                        <div class="qr-tag-cta">Found this? Scan to return it.</div>
                        <div class="qr-tag-sub">No app or account needed</div>
                        <div class="qr-tag-code"><?= e($item['tag_code']) ?></div>
                    </div>
                </div>
            </div>
            <div class="d-grid gap-2 mt-4">
                <button class="btn btn-navy" data-qr-download data-url="<?= e($finderUrl) ?>" data-code="<?= e($item['tag_code']) ?>"><i class="bi bi-download me-1"></i> Download PNG tag</button>
                <button class="btn btn-outline-navy" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print tag</button>
                <a class="btn btn-soft" href="<?= e($finderUrl) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i> Open finder page (demo scan)</a>
            </div>
            <?php if ($isLocal): ?>
                <div class="privacy-note text-start mt-3">
                    <i class="bi bi-info-circle"></i>
                    <span>This QR points to <code>localhost</code>, which only works on this computer. To scan with a phone, open the app using your PC's Wi-Fi IP address (see README).</span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-7 col-xl-8">
        <!-- Recovery tracker -->
        <div class="ft-card ft-card-body mb-4">
            <h3 class="h6 fw-bold mb-3">Recovery status</h3>
            <?php
            $steps = [['shield-check', 'Registered'], ['search', 'Found'], ['geo-alt', 'At counter'], ['check2-circle', 'Collected']];
            $barWidth = [1 => 0, 2 => 25.3, 3 => 50.6, 4 => 76][$stage];
            ?>
            <div class="tracker">
                <div class="bar" style="width: <?= $barWidth ?>%"></div>
                <?php foreach ($steps as $i => [$icon, $label]):
                    $n = $i + 1;
                    $cls = $n < $stage || ($n === $stage && $stage === 4) || ($n === 1 && $stage === 1) ? 'done' : ($n === $stage ? 'current' : ''); ?>
                    <div class="step <?= $cls ?>"><div class="circle"><i class="bi bi-<?= $icon ?>"></i></div><?= $label ?></div>
                <?php endforeach; ?>
            </div>

            <?php if ($latest && $latest['status'] === 'deposited'): ?>
                <div class="ref-code-box mt-4">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div>
                            <div class="ref-code-label">Collection reference code</div>
                            <div class="ref-code blurred" id="ref-code"><?= e($latest['reference_code']) ?></div>
                        </div>
                        <div class="d-flex gap-2 align-items-start">
                            <button class="btn btn-sm btn-ghost-light" data-reveal="#ref-code"><i class="bi bi-eye"></i> Show</button>
                            <button class="btn btn-sm btn-ghost-light" data-copy="<?= e($latest['reference_code']) ?>"><i class="bi bi-copy"></i> Copy</button>
                        </div>
                    </div>
                    <div class="small mt-1" style="color:#C9D6E8;position:relative;z-index:1">
                        Collect at <strong class="text-white"><?= e($latest['point_name']) ?></strong> — <?= e($latest['point_location']) ?> · <?= e($latest['opening_hours']) ?>.
                        Bring your student ID.
                    </div>
<button class="btn btn-teal w-100 mt-3 position-relative" style="z-index:1" data-show-code="<?= e($latest['reference_code']) ?>" data-item="<?= e($item['item_name']) ?>" data-point="<?= e($latest['point_name'] . ' · ' . $latest['point_location']) ?>" data-sid="<?= e($user['student_id']) ?>"><i class="bi bi-qr-code me-2"></i>Show code to staff</button>
                </div>
            <?php elseif ($latest && $latest['status'] === 'pending'): ?>
                <div class="alert alert-warning ft-alert mt-4 mb-0">
                    <i class="bi bi-hourglass-split me-2"></i>Found at <strong><?= e($latest['found_location']) ?></strong>. The finder is dropping it at
                    <strong><?= e($latest['point_name']) ?></strong>. Your collection code will appear here once staff confirm it.
                </div>
            <?php endif; ?>
        </div>

        <div class="row g-4">
            <div class="col-xl-6">
                <div class="ft-card ft-card-body h-100">
                    <h3 class="h6 fw-bold mb-3">Item details</h3>
                    <dl class="detail-list">
                        <dt>Tag code</dt><dd><span class="tag-chip"><?= e($item['tag_code']) ?></span></dd>
                        <dt>Category</dt><dd><?= e($item['category']) ?></dd>
                        <dt>Colour</dt><dd><?= e($item['colour'] ?: '—') ?></dd>
                        <dt>Brand</dt><dd><?= e($item['brand'] ?: '—') ?></dd>
                        <dt>Private notes</dt><dd><?= nl2br(e($item['description'] ?: '—')) ?></dd>
                    </dl>
                    <hr>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if ($item['status'] === 'active'): ?>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="mark_lost">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-exclamation-octagon me-1"></i>I lost this item</button></form>
                        <?php elseif ($item['status'] === 'lost'): ?>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="mark_safe">
                                <button class="btn btn-sm btn-soft"><i class="bi bi-emoji-smile me-1"></i>I found it myself</button></form>
                        <?php endif; ?>
                        <?php if (!$hasOpenReport): ?>
                            <form method="post" data-confirm="Delete this item and its QR tag? The printed tag will stop working.">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete">
                                <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-trash3 me-1"></i>Delete</button></form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="ft-card ft-card-body h-100">
                    <h3 class="h6 fw-bold mb-3">Activity timeline</h3>
                    <ul class="timeline">
                        <?php foreach ($history as $i => $h):
                            $icon = ITEM_STATUSES[$h['status']][2] ?? (REPORT_STATUSES[$h['status']][2] ?? 'circle'); ?>
                            <li class="<?= $i === 0 ? 'is-latest' : '' ?>">
                                <span class="dot"><i class="bi bi-<?= $icon ?>"></i></span>
                                <div class="t-title"><?= e($h['note']) ?></div>
                                <div class="t-time"><?= e(fmt_dt($h['created_at'])) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <?php if ($reports): ?>
            <div class="ft-card mt-4">
                <div class="ft-card-header"><h2>Found-item reports for this item</h2></div>
                <div class="table-responsive">
                    <table class="table ft-table">
                        <thead><tr><th>Reported</th><th>Found at</th><th>Collection point</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($reports as $r): ?>
                            <tr>
                                <td class="item-meta"><?= e(fmt_dt($r['created_at'])) ?></td>
                                <td><?= e($r['found_location']) ?></td>
                                <td><?= e($r['point_name']) ?></td>
                                <td><?= status_badge($r['status'], 'report') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/app_footer.php'; ?>
