<?php
require_once __DIR__ . '/../includes/init.php';
$user = require_role('admin');

$s = db()->query("SELECT
        (SELECT COUNT(*) FROM users WHERE role = 'student') AS students,
        (SELECT COUNT(*) FROM items) AS items,
        (SELECT COUNT(*) FROM found_reports WHERE status = 'pending') AS pending,
        (SELECT COUNT(*) FROM found_reports WHERE status = 'deposited') AS deposited,
        (SELECT COUNT(*) FROM found_reports WHERE status = 'collected') AS collected")->fetch();

$recent = db()->query("SELECT fr.id, fr.status, fr.found_location, fr.created_at, i.item_name, i.category,
                              u.full_name AS owner, cp.name AS point_name
                       FROM found_reports fr
                       JOIN items i ON i.id = fr.item_id
                       JOIN users u ON u.id = i.user_id
                       JOIN collection_points cp ON cp.id = fr.collection_point_id
                       ORDER BY fr.created_at DESC LIMIT 8")->fetchAll();

$pointLoad = db()->query("SELECT cp.name, cp.is_active,
                                 SUM(fr.status = 'pending') AS incoming,
                                 SUM(fr.status = 'deposited') AS holding
                          FROM collection_points cp
                          LEFT JOIN found_reports fr ON fr.collection_point_id = cp.id
                          GROUP BY cp.id ORDER BY cp.id")->fetchAll();

$recoveryRate = ($s['collected'] + $s['deposited'] + $s['pending']) > 0
    ? round($s['collected'] / ($s['collected'] + $s['deposited'] + $s['pending']) * 100) : 0;

$pageTitle = 'Staff Dashboard';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/app_header.php';
?>
<div class="hero-banner mb-4">
    <h2 class="mb-2">Campus recovery overview</h2>
    <p class="mb-3">
        <?php if ($s['pending']): ?>
            <strong class="text-white"><?= (int)$s['pending'] ?></strong> found item<?= $s['pending'] > 1 ? 's are' : ' is' ?> on the way to a counter. Confirm each drop-off to release a collection code to the owner.
        <?php else: ?>
            No drop-offs waiting for confirmation. Use <em>Verify &amp; Release</em> when a student comes to collect.
        <?php endif; ?>
    </p>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= url('admin/reports.php?status=pending') ?>" class="btn btn-teal"><i class="bi bi-clipboard-check me-1"></i> Confirm drop-offs</a>
        <a href="<?= url('admin/verify.php') ?>" class="btn btn-ghost-light"><i class="bi bi-patch-check me-1"></i> Verify a code</a>
    </div>
    <i class="bi bi-buildings hero-qr d-none d-md-block"></i>
</div>

<div class="row g-3 mb-4">
    <?php
    $stats = [
        ['Registered students', $s['students'], 'people', 'navy'],
        ['Tagged items', $s['items'], 'qr-code', 'teal'],
        ['Awaiting drop-off', $s['pending'], 'hourglass-split', 'amber'],
        ['Ready for collection', $s['deposited'], 'box-seam', 'teal'],
        ['Returned to owners', $s['collected'], 'check2-circle', 'green'],
        ['Recovery rate', $recoveryRate . '%', 'graph-up-arrow', 'navy'],
    ];
    foreach ($stats as [$label, $value, $icon, $tone]): ?>
        <div class="col-6 col-md-4">
            <div class="ft-card stat-card">
                <div class="stat-icon <?= $tone ?>"><i class="bi bi-<?= $icon ?>"></i></div>
                <div><div class="stat-value"><?= e((string)$value) ?></div><div class="stat-label"><?= $label ?></div></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="ft-card h-100">
            <div class="ft-card-header"><h2>Latest found-item reports</h2><a href="<?= url('admin/reports.php') ?>" class="small fw-semibold">View all</a></div>
            <?php if (!$recent): ?>
                <div class="empty-state"><i class="bi bi-clipboard-check"></i><h3>No reports yet</h3><p class="mb-0">Reports appear here when finders scan a tag.</p></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table ft-table">
                        <thead><tr><th>Item</th><th>Owner</th><th>Counter</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($recent as $r): ?>
                            <tr>
                                <td><strong><?= e($r['item_name']) ?></strong><div class="item-meta"><?= e(time_ago($r['created_at'])) ?> · <?= e($r['found_location']) ?></div></td>
                                <td><?= e($r['owner']) ?></td>
                                <td class="item-meta"><?= e($r['point_name']) ?></td>
                                <td><?= status_badge($r['status'], 'report') ?></td>
                                <td class="text-end"><a href="<?= url('admin/report_view.php?id=' . (int)$r['id']) ?>" class="btn btn-sm btn-soft">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="ft-card ft-card-body mb-4">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-patch-check text-teal me-1"></i>Quick verify</h3>
            <form method="post" action="<?= url('admin/verify.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="lookup">
                <input type="text" name="code" class="form-control mono text-uppercase mb-2" placeholder="FTC-XXXX-XXXX-XXXX" required maxlength="25" autocomplete="off">
                <button class="btn btn-navy w-100">Verify code</button>
            </form>
        </div>
        <div class="ft-card">
            <div class="ft-card-header"><h2>Collection points</h2><a href="<?= url('admin/points.php') ?>" class="small fw-semibold">Manage</a></div>
            <div class="table-responsive">
                <table class="table ft-table">
                    <thead><tr><th>Counter</th><th class="text-center">Incoming</th><th class="text-center">Holding</th></tr></thead>
                    <tbody>
                    <?php foreach ($pointLoad as $p): ?>
                        <tr>
                            <td><?= e($p['name']) ?><?= $p['is_active'] ? '' : ' <span class="badge-status badge-secondary">Inactive</span>' ?></td>
                            <td class="text-center"><?= (int)$p['incoming'] ?></td>
                            <td class="text-center fw-bold"><?= (int)$p['holding'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/app_footer.php'; ?>
