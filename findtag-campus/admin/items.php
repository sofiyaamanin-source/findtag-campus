<?php
require_once __DIR__ . '/../includes/init.php';
$user = require_role('admin');

/* ---------------- Manual status update ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'update_status') {
    require_csrf();
    $itemId = (int)post('item_id');
    $status = post('status');
    $note   = post('note');

    $stmt = db()->prepare('SELECT id, user_id, item_name, status FROM items WHERE id = ?');
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();

    if (!$item || !array_key_exists($status, ITEM_STATUSES)) {
        flash('danger', 'Invalid item or status.');
    } elseif (str_len($note) > 200) {
        flash('danger', 'Note is too long (max 200 characters).');
    } elseif ($status === $item['status']) {
        flash('info', 'Status unchanged.');
    } else {
        db()->prepare('UPDATE items SET status = ? WHERE id = ?')->execute([$status, $itemId]);
        $label = ITEM_STATUSES[$status][0];
        log_status($itemId, $status, 'Status changed to "' . $label . '" by staff' . ($note ? ': ' . $note : '.'), (int)$user['id']);
        notify((int)$item['user_id'], 'Status update for your ' . $item['item_name'],
            'Campus staff updated the status to "' . $label . '".' . ($note ? ' Note: ' . $note : ''),
            'student/item_view.php?id=' . $itemId);
        flash('success', 'Status of "' . $item['item_name'] . '" updated to ' . $label . '.');
    }
    header('Location: ' . url('admin/items.php') . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']));
    exit;
}

/* ---------------- Search & filter ---------------- */
$q      = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$where  = [];
$params = [];
if ($q !== '') {
    $where[] = '(i.item_name LIKE ? OR i.tag_code LIKE ? OR u.full_name LIKE ? OR u.student_id LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if (array_key_exists($status, ITEM_STATUSES)) {
    $where[] = 'i.status = ?';
    $params[] = $status;
}
$stmt = db()->prepare('SELECT i.*, u.full_name AS owner, u.student_id FROM items i JOIN users u ON u.id = i.user_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY i.created_at DESC LIMIT 500');
$stmt->execute($params);
$items = $stmt->fetchAll();

$pageTitle = 'Registered Items';
$activeNav = 'items';
require __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
    <div>
        <h2>All registered items</h2>
        <p><?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?> shown.</p>
    </div>
    <form method="get" class="d-flex flex-wrap gap-2">
        <div class="input-group" style="max-width: 280px">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="search" name="q" class="form-control" placeholder="Item, tag, owner, student ID" value="<?= e($q) ?>" maxlength="60">
        </div>
        <select name="status" class="form-select" style="max-width: 220px" onchange="this.form.submit()" aria-label="Filter by status">
            <option value="">All statuses</option>
            <?php foreach (ITEM_STATUSES as $key => [$label]): ?>
                <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-navy">Search</button>
    </form>
</div>

<div class="ft-card">
    <?php if (!$items): ?>
        <div class="empty-state"><i class="bi bi-box-seam"></i><h3>No items found</h3><p class="mb-0">Try a different search.</p></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table ft-table">
                <thead><tr><th>Item</th><th>Tag</th><th>Owner</th><th>Registered</th><th>Status</th><th style="min-width: 320px">Update status</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="item-icon" style="width:38px;height:38px;font-size:1rem;border-radius:11px"><i class="bi bi-<?= category_icon($it['category']) ?>"></i></div>
                                <div><strong><?= e($it['item_name']) ?></strong><div class="item-meta"><?= e($it['category']) ?></div></div>
                            </div>
                        </td>
                        <td><span class="tag-chip"><?= e($it['tag_code']) ?></span></td>
                        <td><?= e($it['owner']) ?><div class="item-meta"><?= e($it['student_id']) ?></div></td>
                        <td class="item-meta text-nowrap"><?= e(fmt_dt($it['created_at'], false)) ?></td>
                        <td><?= status_badge($it['status']) ?></td>
                        <td>
                            <form method="post" class="d-flex gap-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                                <select name="status" class="form-select form-select-sm" aria-label="New status">
                                    <?php foreach (ITEM_STATUSES as $key => [$label]): ?>
                                        <option value="<?= $key ?>" <?= $it['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="note" class="form-control form-control-sm" placeholder="Note (optional)" maxlength="200">
                                <button class="btn btn-sm btn-soft">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/app_footer.php'; ?>
