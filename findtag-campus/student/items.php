<?php
require_once __DIR__ . '/../includes/init.php';
$user = require_role('student');

$stmt = db()->prepare('SELECT * FROM items WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([(int)$user['id']]);
$items = $stmt->fetchAll();

$pageTitle = 'My Items';
$activeNav = 'items';
require __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
    <div>
        <h2>My registered items</h2>
        <p><?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?> protected by FindTag QR tags.</p>
    </div>
    <a href="<?= url('student/item_add.php') ?>" class="btn btn-teal"><i class="bi bi-plus-lg me-1"></i> Register item</a>
</div>

<?php if (!$items): ?>
    <div class="ft-card empty-state">
        <i class="bi bi-qr-code"></i>
        <h3>You haven't registered anything yet</h3>
        <p>Start with something you carry every day — a water bottle, laptop or keys.</p>
        <a href="<?= url('student/item_add.php') ?>" class="btn btn-teal">Register your first item</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($items as $it): ?>
            <div class="col-sm-6 col-xl-4">
                <div class="ft-card item-card">
                    <div class="ft-card-body flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="item-icon"><i class="bi bi-<?= category_icon($it['category']) ?>"></i></div>
                            <?= status_badge($it['status']) ?>
                        </div>
                        <h3 class="h5 mb-1"><?= e($it['item_name']) ?></h3>
                        <div class="item-meta mb-3">
                            <?= e($it['category']) ?><?= $it['colour'] ? ' · ' . e($it['colour']) : '' ?><?= $it['brand'] ? ' · ' . e($it['brand']) : '' ?>
                        </div>
                        <span class="tag-chip"><i class="bi bi-qr-code me-1"></i><?= e($it['tag_code']) ?></span>
                    </div>
                    <div class="px-4 pb-4 d-flex gap-2">
                        <a href="<?= url('student/item_view.php?id=' . (int)$it['id']) ?>" class="btn btn-soft flex-grow-1"><i class="bi bi-qr-code me-1"></i> QR &amp; status</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/app_footer.php'; ?>
