<?php
require_once __DIR__ . '/../includes/init.php';
$user = require_role('admin');

$status = (string)($_GET['status'] ?? 'all');
if ($status !== 'all' && !array_key_exists($status, REPORT_STATUSES)) {
    $status = 'all';
}
$pointId = (int)($_GET['point'] ?? 0);

$counts = ['all' => 0] + array_fill_keys(array_keys(REPORT_STATUSES), 0);
foreach (db()->query('SELECT status, COUNT(*) n FROM found_reports GROUP BY status') as $row) {
    $counts[$row['status']] = (int)$row['n'];
    $counts['all'] += (int)$row['n'];
}

$where = [];
$params = [];
if ($status !== 'all') { $where[] = 'fr.status = ?'; $params[] = $status; }
if ($pointId)          { $where[] = 'fr.collection_point_id = ?'; $params[] = $pointId; }

$sql = 'SELECT fr.*, i.item_name, i.category, i.tag_code, u.full_name AS owner, u.student_id, cp.name AS point_name
        FROM found_reports fr
        JOIN items i ON i.id = fr.item_id
        JOIN users u ON u.id = i.user_id
        JOIN collection_points cp ON cp.id = fr.collection_point_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY fr.created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$points = db()->query('SELECT id, name FROM collection_points ORDER BY id')->fetchAll();

$pageTitle = 'Found Reports';
$activeNav = 'reports';
require __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
    <div>
        <h2>Found-item reports</h2>
        <p>Confirm drop-offs, issue collection codes and track every return.</p>
    </div>
    <form method="get" class="d-flex gap-2">
        <input type="hidden" name="status" value="<?= e($status) ?>">
        <select name="point" class="form-select" onchange="this.form.submit()" aria-label="Filter by collection point">
            <option value="0">All collection points</option>
            <?php foreach ($points as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= $pointId === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="filter-tabs mb-3">
    <?php
    $tabs = ['all' => 'All'] + array_map(fn($s) => $s[0], REPORT_STATUSES);
    foreach ($tabs as $key => $label): ?>
        <a href="<?= url('admin/reports.php?status=' . $key . ($pointId ? '&point=' . $pointId : '')) ?>" class="<?= $status === $key ? 'active' : '' ?>">
            <?= e($label) ?><span class="n"><?= $counts[$key] ?></span></a>
    <?php endforeach; ?>
</div>

<div class="ft-card">
    <?php if (!$reports): ?>
        <div class="empty-state"><i class="bi bi-clipboard-check"></i><h3>Nothing here</h3><p class="mb-0">No reports match this filter.</p></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table ft-table">
                <thead><tr><th>#</th><th>Item</th><th>Owner</th><th>Found at</th><th>Counter</th><th>Reported</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($reports as $r): ?>
                    <tr>
                        <td class="item-meta"><?= (int)$r['id'] ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?php if ($r['photo_path']): ?><img src="<?= url($r['photo_path']) ?>" class="thumb" alt=""><?php endif; ?>
                                <div><strong><?= e($r['item_name']) ?></strong><div class="item-meta"><?= e($r['category']) ?> · <?= e($r['tag_code']) ?></div></div>
                            </div>
                        </td>
                        <td><?= e($r['owner']) ?><div class="item-meta"><?= e($r['student_id']) ?></div></td>
                        <td><?= e($r['found_location']) ?></td>
                        <td class="item-meta"><?= e($r['point_name']) ?></td>
                        <td class="item-meta text-nowrap"><?= e(fmt_dt($r['created_at'])) ?></td>
                        <td><?= status_badge($r['status'], 'report') ?></td>
                        <td class="text-end">
                            <a href="<?= url('admin/report_view.php?id=' . (int)$r['id']) ?>" class="btn btn-sm <?= $r['status'] === 'pending' ? 'btn-teal' : 'btn-soft' ?> text-nowrap">
                                <?= $r['status'] === 'pending' ? 'Confirm drop-off' : 'Open' ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/app_footer.php'; ?>
