<?php
require_once __DIR__ . '/../includes/init.php';
$user = require_role('student');

// Finder name/contact are intentionally NOT selected – they are visible to staff only.
$stmt = db()->prepare("SELECT fr.id, fr.found_location, fr.found_at, fr.description, fr.photo_path, fr.status,
                              fr.reference_code, fr.created_at, fr.deposited_at, fr.collected_at,
                              i.id AS item_id, i.item_name, i.category,
                              cp.name AS point_name, cp.location AS point_location, cp.opening_hours
                       FROM found_reports fr
                       JOIN items i ON i.id = fr.item_id
                       JOIN collection_points cp ON cp.id = fr.collection_point_id
                       WHERE i.user_id = ?
                       ORDER BY FIELD(fr.status, 'deposited', 'pending', 'collected', 'cancelled'), fr.created_at DESC");
$stmt->execute([(int)$user['id']]);
$reports = $stmt->fetchAll();

$pageTitle = 'Found Reports';
$activeNav = 'reports';
require __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
    <div>
        <h2>Found-item reports</h2>
        <p>Reports submitted by people who found your tagged items, and your collection codes.</p>
    </div>
</div>

<?php if (!$reports): ?>
    <div class="ft-card empty-state">
        <i class="bi bi-clipboard-check"></i>
        <h3>No reports yet</h3>
        <p class="mb-0">When someone scans one of your tags and reports it, it will appear here.</p>
    </div>
<?php else: ?>
    <div class="d-flex flex-column gap-4">
        <?php foreach ($reports as $r): ?>
            <div class="ft-card">
                <div class="ft-card-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="item-icon" style="width:44px;height:44px;font-size:1.2rem"><i class="bi bi-<?= category_icon($r['category']) ?>"></i></div>
                        <div>
                            <a href="<?= url('student/item_view.php?id=' . (int)$r['item_id']) ?>" class="fw-bold text-navy"><?= e($r['item_name']) ?></a>
                            <div class="item-meta">Reported <?= e(fmt_dt($r['created_at'])) ?></div>
                        </div>
                    </div>
                    <?= status_badge($r['status'], 'report') ?>
                </div>
                <div class="ft-card-body">
                    <div class="row g-4">
                        <div class="<?= $r['photo_path'] ? 'col-md-8' : 'col-12' ?>">
                            <dl class="detail-list">
                                <dt>Found at</dt><dd><?= e($r['found_location']) ?></dd>
                                <dt>Found on</dt><dd><?= e(fmt_dt($r['found_at'])) ?></dd>
                                <dt>Finder's note</dt><dd><?= nl2br(e($r['description'])) ?></dd>
                                <dt>Collection point</dt><dd><?= e($r['point_name']) ?><div class="item-meta"><?= e($r['point_location']) ?> · <?= e($r['opening_hours']) ?></div></dd>
                                <?php if ($r['deposited_at']): ?><dt>Deposited</dt><dd><?= e(fmt_dt($r['deposited_at'])) ?></dd><?php endif; ?>
                                <?php if ($r['collected_at']): ?><dt>Collected</dt><dd><?= e(fmt_dt($r['collected_at'])) ?></dd><?php endif; ?>
                            </dl>
                        </div>
                        <?php if ($r['photo_path']): ?>
                            <div class="col-md-4"><a href="<?= url($r['photo_path']) ?>" target="_blank"><img src="<?= url($r['photo_path']) ?>" class="report-photo" alt="Photo from finder"></a></div>
                        <?php endif; ?>
                    </div>

                    <?php if ($r['status'] === 'deposited'): ?>
                        <div class="ref-code-box mt-4">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <div class="ref-code-label">Collection reference code</div>
                                    <div class="ref-code blurred" id="code-<?= (int)$r['id'] ?>"><?= e($r['reference_code']) ?></div>
                                </div>
                                <div class="d-flex gap-2 align-items-start">
                                    <button class="btn btn-sm btn-ghost-light" data-reveal="#code-<?= (int)$r['id'] ?>"><i class="bi bi-eye"></i> Show</button>
                                    <button class="btn btn-sm btn-ghost-light" data-copy="<?= e($r['reference_code']) ?>"><i class="bi bi-copy"></i> Copy</button>
                                </div>
                            </div>
                            <div class="small" style="color:#C9D6E8;position:relative;z-index:1">Show this code and your student ID at <strong class="text-white"><?= e($r['point_name']) ?></strong>.</div>
<button class="btn btn-teal w-100 mt-3 position-relative" style="z-index:1" data-show-code="<?= e($r['reference_code']) ?>" data-item="<?= e($r['item_name']) ?>" data-point="<?= e($r['point_name'] . ' · ' . $r['point_location']) ?>" data-sid="<?= e($user['student_id']) ?>"><i class="bi bi-qr-code me-2"></i>Show code to staff</button>
                        </div>
                    <?php elseif ($r['status'] === 'pending'): ?>
                        <div class="privacy-note mt-4"><i class="bi bi-hourglass-split"></i><span>Waiting for the finder to drop the item at <?= e($r['point_name']) ?>. Your code will appear once staff confirm it.</span></div>
                    <?php elseif ($r['status'] === 'collected'): ?>
                        <div class="privacy-note mt-4"><i class="bi bi-check2-circle"></i><span>You collected this item. Welcome back, <?= e($r['item_name']) ?>!</span></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/app_footer.php'; ?>
