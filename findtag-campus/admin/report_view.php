<?php
require_once __DIR__ . '/../includes/init.php';
$user = require_role('admin');
$id   = (int)($_GET['id'] ?? 0);

function load_report(int $id): ?array
{
    $stmt = db()->prepare('SELECT fr.*, i.item_name, i.category, i.colour, i.brand, i.description AS item_notes, i.tag_code,
                                  i.status AS item_status, i.user_id,
                                  u.full_name AS owner, u.student_id, u.email AS owner_email, u.phone AS owner_phone,
                                  cp.name AS point_name, cp.location AS point_location,
                                  d.full_name AS deposited_by_name, c.full_name AS collected_by_name
                           FROM found_reports fr
                           JOIN items i ON i.id = fr.item_id
                           JOIN users u ON u.id = i.user_id
                           JOIN collection_points cp ON cp.id = fr.collection_point_id
                           LEFT JOIN users d ON d.id = fr.deposited_by
                           LEFT JOIN users c ON c.id = fr.collected_by
                           WHERE fr.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

$r = load_report($id);
if (!$r) {
    flash('warning', 'Report not found.');
    redirect('admin/reports.php');
}

/* ---------------- Staff actions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post('action');
    $staff  = (int)$user['id'];
    $pdo    = db();

    if ($action === 'confirm_deposit' && $r['status'] === 'pending') {
        // Step 8 + 9: item has arrived → generate private collection code
        $code = generate_reference_code();
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE found_reports SET status = 'deposited', reference_code = ?, deposited_at = NOW(), deposited_by = ? WHERE id = ? AND status = 'pending'")
            ->execute([$code, $staff, $id]);
        $pdo->prepare("UPDATE items SET status = 'at_point' WHERE id = ?")->execute([$r['item_id']]);
        log_status((int)$r['item_id'], 'at_point', 'Received at ' . $r['point_name'] . '. Collection code issued.', $staff);
        notify((int)$r['user_id'],
            'Your ' . $r['item_name'] . ' is ready for collection',
            'It is now at ' . $r['point_name'] . ' (' . $r['point_location'] . '). Open FindTag to see your private collection reference code and bring your student ID.',
            'student/reports.php');
        $pdo->commit();
        flash('success', 'Drop-off confirmed. Collection code ' . $code . ' was sent to the owner\'s dashboard.');

    } elseif ($action === 'regenerate_code' && $r['status'] === 'deposited') {
        $code = generate_reference_code();
        $pdo->prepare('UPDATE found_reports SET reference_code = ? WHERE id = ?')->execute([$code, $id]);
        log_status((int)$r['item_id'], 'at_point', 'Collection code re-issued by staff (previous code is no longer valid).', $staff);
        notify((int)$r['user_id'], 'New collection code for your ' . $r['item_name'],
            'Staff issued a new collection reference code. The previous code no longer works.', 'student/reports.php');
        flash('success', 'A new code was generated. The old code is no longer valid.');

    } elseif ($action === 'cancel' && $r['status'] === 'pending') {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE found_reports SET status = 'cancelled' WHERE id = ?")->execute([$id]);
        $pdo->prepare("UPDATE items SET status = 'active' WHERE id = ?")->execute([$r['item_id']]);
        log_status((int)$r['item_id'], 'active', 'Found report #' . $id . ' was closed by staff (item never arrived or invalid report).', $staff);
        notify((int)$r['user_id'], 'Report closed for your ' . $r['item_name'],
            'Campus staff closed a found-item report because the item was not handed in. Your tag is still active.', 'student/reports.php');
        $pdo->commit();
        flash('info', 'Report cancelled and the item set back to Protected.');
    }
    redirect('admin/report_view.php?id=' . $id);
}

$pageTitle = 'Report #' . $id;
$activeNav = 'reports';
require __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
    <div>
        <a href="<?= url('admin/reports.php') ?>" class="small fw-semibold"><i class="bi bi-arrow-left me-1"></i>All reports</a>
        <h2 class="mt-1">Report #<?= $id ?> · <?= e($r['item_name']) ?></h2>
        <p>Submitted <?= e(fmt_dt($r['created_at'])) ?></p>
    </div>
    <?= status_badge($r['status'], 'report') ?>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="ft-card mb-4">
            <div class="ft-card-header"><h2><i class="bi bi-search text-teal me-2"></i>Finder's report</h2></div>
            <div class="ft-card-body">
                <div class="row g-4">
                    <div class="<?= $r['photo_path'] ? 'col-md-7' : 'col-12' ?>">
                        <dl class="detail-list">
                            <dt>Found at</dt><dd><?= e($r['found_location']) ?></dd>
                            <dt>Found on</dt><dd><?= e(fmt_dt($r['found_at'])) ?></dd>
                            <dt>Description</dt><dd><?= nl2br(e($r['description'])) ?></dd>
                            <dt>Drop-off point</dt><dd><?= e($r['point_name']) ?><div class="item-meta"><?= e($r['point_location']) ?></div></dd>
                            <dt>Finder</dt><dd><?= e($r['finder_name'] ?: 'Anonymous') ?><div class="item-meta"><?= e($r['finder_contact'] ?: 'No contact given') ?></div></dd>
                        </dl>
                    </div>
                    <?php if ($r['photo_path']): ?>
                        <div class="col-md-5"><a href="<?= url($r['photo_path']) ?>" target="_blank"><img src="<?= url($r['photo_path']) ?>" class="report-photo" alt="Finder's photo"></a></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="ft-card">
            <div class="ft-card-header"><h2><i class="bi bi-person-badge text-teal me-2"></i>Registered item &amp; owner</h2>
                <span class="small text-muted">Staff only</span></div>
            <div class="ft-card-body">
                <div class="row g-4">
                    <div class="col-md-6">
                        <dl class="detail-list">
                            <dt>Item</dt><dd><?= e($r['item_name']) ?></dd>
                            <dt>Category</dt><dd><?= e($r['category']) ?></dd>
                            <dt>Colour / brand</dt><dd><?= e(trim(($r['colour'] ?? '') . ' ' . ($r['brand'] ?? '')) ?: '—') ?></dd>
                            <dt>Tag code</dt><dd><span class="tag-chip"><?= e($r['tag_code']) ?></span></dd>
                            <dt>Owner's notes</dt><dd><?= nl2br(e($r['item_notes'] ?: '—')) ?></dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="detail-list">
                            <dt>Owner</dt><dd><?= e($r['owner']) ?></dd>
                            <dt>Student ID</dt><dd><?= e($r['student_id']) ?></dd>
                            <dt>Email</dt><dd><?= e($r['owner_email']) ?></dd>
                            <dt>Phone</dt><dd><?= e($r['owner_phone'] ?: '—') ?></dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="ft-card ft-card-body">
            <h3 class="h6 fw-bold mb-3">Actions</h3>

            <?php if ($r['status'] === 'pending'): ?>
                <p class="small text-muted">When the finder hands the item in at <strong><?= e($r['point_name']) ?></strong>, check it matches the description, then confirm.
                    A private collection code will be generated and sent to the owner.</p>
                <form method="post" data-confirm="Confirm that the <?= e($r['item_name']) ?> is now at <?= e($r['point_name']) ?>?">
                    <?= csrf_field() ?><input type="hidden" name="action" value="confirm_deposit">
                    <button class="btn btn-teal w-100 btn-lg"><i class="bi bi-box-arrow-in-down me-1"></i> Confirm item received</button>
                </form>
                <form method="post" class="mt-2" data-confirm="Close this report? Use this only if the item never arrived or the report is invalid.">
                    <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
                    <button class="btn btn-outline-secondary w-100 btn-sm">Close report (item not handed in)</button>
                </form>

            <?php elseif ($r['status'] === 'deposited'): ?>
                <div class="ref-code-box mb-3">
                    <div class="ref-code-label">Collection code issued</div>
                    <div class="ref-code blurred" id="admin-code"><?= e($r['reference_code']) ?></div>
                    <button class="btn btn-sm btn-ghost-light" data-reveal="#admin-code"><i class="bi bi-eye"></i> Show</button>
                </div>
                <p class="small text-muted">Received <?= e(fmt_dt($r['deposited_at'])) ?> by <?= e($r['deposited_by_name'] ?? 'staff') ?>.
                    Release the item only after verifying the owner's code and student ID.</p>
                <a href="<?= url('admin/verify.php') ?>" class="btn btn-navy w-100"><i class="bi bi-patch-check me-1"></i> Verify &amp; release</a>
                <form method="post" class="mt-2" data-confirm="Generate a new code? The owner's current code will stop working.">
                    <?= csrf_field() ?><input type="hidden" name="action" value="regenerate_code">
                    <button class="btn btn-outline-navy w-100 btn-sm"><i class="bi bi-arrow-repeat me-1"></i> Re-issue code</button>
                </form>

            <?php elseif ($r['status'] === 'collected'): ?>
                <div class="text-center py-2">
                    <div class="success-mark" style="width:64px;height:64px;font-size:1.8rem"><i class="bi bi-check2"></i></div>
                    <strong>Returned to owner</strong>
                    <p class="small text-muted mb-0"><?= e(fmt_dt($r['collected_at'])) ?> · released by <?= e($r['collected_by_name'] ?? 'staff') ?></p>
                </div>
            <?php else: ?>
                <p class="small text-muted mb-0">This report was closed. No further action is needed.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/app_footer.php'; ?>
