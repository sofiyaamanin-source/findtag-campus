<?php
require_once __DIR__ . '/../includes/init.php';
$user = require_role('student');
$uid  = (int)$user['id'];

$stmt = db()->prepare("SELECT
        COUNT(*) AS total,
        SUM(status = 'active') AS protected_n,
        SUM(status IN ('found','at_point')) AS in_recovery
    FROM items WHERE user_id = ?");
$stmt->execute([$uid]);
$counts = $stmt->fetch();

$stmt = db()->prepare("SELECT COUNT(*) FROM found_reports fr JOIN items i ON i.id = fr.item_id
                       WHERE i.user_id = ? AND fr.status = 'collected'");
$stmt->execute([$uid]);
$recovered = (int)$stmt->fetchColumn();

// Items ready for collection (with private reference codes)
$stmt = db()->prepare("SELECT fr.id, fr.reference_code, fr.deposited_at, i.item_name, i.category,
                              cp.name AS point_name, cp.location AS point_location, cp.opening_hours
                       FROM found_reports fr
                       JOIN items i ON i.id = fr.item_id
                       JOIN collection_points cp ON cp.id = fr.collection_point_id
                       WHERE i.user_id = ? AND fr.status = 'deposited'
                       ORDER BY fr.deposited_at DESC");
$stmt->execute([$uid]);
$ready = $stmt->fetchAll();

// Reports waiting for the finder's drop-off
$stmt = db()->prepare("SELECT fr.id, fr.found_location, fr.created_at, i.item_name, cp.name AS point_name
                       FROM found_reports fr
                       JOIN items i ON i.id = fr.item_id
                       JOIN collection_points cp ON cp.id = fr.collection_point_id
                       WHERE i.user_id = ? AND fr.status = 'pending' ORDER BY fr.created_at DESC");
$stmt->execute([$uid]);
$pending = $stmt->fetchAll();

$stmt = db()->prepare('SELECT * FROM items WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 4');
$stmt->execute([$uid]);
$recentItems = $stmt->fetchAll();

$stmt = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5');
$stmt->execute([$uid]);
$notes = $stmt->fetchAll();

$firstName = explode(' ', trim($user['full_name']))[0];
$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/app_header.php';
?>

<div class="hero-banner mb-4">
    <h2 class="mb-2">Hi <?= e($firstName) ?> 👋</h2>
    <?php if ($ready): ?>
        <p class="mb-3">You have <strong class="text-white"><?= count($ready) ?> item<?= count($ready) > 1 ? 's' : '' ?></strong> waiting for collection. Show the reference code below to campus staff.</p>
    <?php elseif ($pending): ?>
        <p class="mb-3">One of your items was found! We'll send your collection code as soon as staff confirm the drop-off.</p>
    <?php else: ?>
        <p class="mb-3">All your tagged belongings are protected. Register more items to keep everything safe.</p>
    <?php endif; ?>
    <a href="<?= url('student/item_add.php') ?>" class="btn btn-teal"><i class="bi bi-plus-lg me-1"></i> Register an item</a>
    <i class="bi bi-qr-code hero-qr d-none d-md-block"></i>
</div>

<div class="row g-3 mb-4">
    <?php
    $stats = [
        ['Registered items', (int)$counts['total'], 'box-seam', 'navy'],
        ['Protected', (int)$counts['protected_n'], 'shield-check', 'teal'],
        ['In recovery', (int)$counts['in_recovery'], 'arrow-repeat', 'amber'],
        ['Recovered', $recovered, 'check2-circle', 'green'],
    ];
    foreach ($stats as [$label, $value, $icon, $tone]): ?>
        <div class="col-6 col-xl-3">
            <div class="ft-card stat-card">
                <div class="stat-icon <?= $tone ?>"><i class="bi bi-<?= $icon ?>"></i></div>
                <div><div class="stat-value"><?= $value ?></div><div class="stat-label"><?= $label ?></div></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($ready): ?>
    <div class="ft-card mb-4">
        <div class="ft-card-header"><h2><i class="bi bi-box-seam text-teal me-2"></i>Ready for collection</h2></div>
        <div class="ft-card-body">
            <div class="row g-3">
                <?php foreach ($ready as $r): ?>
                    <div class="col-lg-6">
                        <div class="ref-code-box h-100">
                            <div class="d-flex justify-content-between gap-2">
                                <div>
                                    <div class="ref-code-label">Collection reference code</div>
                                    <div class="ref-code blurred" id="code-<?= (int)$r['id'] ?>"><?= e($r['reference_code']) ?></div>
                                </div>
                                <div class="d-flex gap-2 align-items-start">
                                    <button class="btn btn-sm btn-ghost-light" data-reveal="#code-<?= (int)$r['id'] ?>"><i class="bi bi-eye"></i> Show</button>
                                    <button class="btn btn-sm btn-ghost-light" data-copy="<?= e($r['reference_code']) ?>"><i class="bi bi-copy"></i></button>
                                </div>
                            </div>
                            <div class="mt-2" style="position:relative;z-index:1">
                                <strong><?= e($r['item_name']) ?></strong>
                                <div class="small" style="color:#C9D6E8"><i class="bi bi-geo-alt me-1"></i><?= e($r['point_name']) ?> · <?= e($r['point_location']) ?></div>
                                <div class="small" style="color:#C9D6E8"><i class="bi bi-clock me-1"></i><?= e($r['opening_hours']) ?></div>
                            </div>
<button class="btn btn-teal w-100 mt-3 position-relative" style="z-index:1" data-show-code="<?= e($r['reference_code']) ?>" data-item="<?= e($r['item_name']) ?>" data-point="<?= e($r['point_name'] . ' · ' . $r['point_location']) ?>" data-sid="<?= e($user['student_id']) ?>"><i class="bi bi-qr-code me-2"></i>Show code to staff</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="small text-muted mt-3 mb-0"><i class="bi bi-shield-lock me-1"></i>Keep this code private. Staff will ask for it together with your student ID.</p>
        </div>
    </div>
<?php endif; ?>

<?php if ($pending): ?>
    <div class="ft-card mb-4">
        <div class="ft-card-header"><h2><i class="bi bi-hourglass-split text-warning me-2"></i>Found – awaiting drop-off</h2>
            <a href="<?= url('student/reports.php') ?>" class="small fw-semibold">View reports</a></div>
        <div class="table-responsive">
            <table class="table ft-table">
                <tbody>
                <?php foreach ($pending as $p): ?>
                    <tr>
                        <td><strong><?= e($p['item_name']) ?></strong><div class="item-meta">Found at <?= e($p['found_location']) ?></div></td>
                        <td class="item-meta"><i class="bi bi-geo-alt me-1"></i><?= e($p['point_name']) ?></td>
                        <td class="item-meta text-end"><?= e(time_ago($p['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="ft-card h-100">
            <div class="ft-card-header"><h2>My items</h2><a href="<?= url('student/items.php') ?>" class="small fw-semibold">View all</a></div>
            <?php if (!$recentItems): ?>
                <div class="empty-state">
                    <i class="bi bi-qr-code"></i>
                    <h3>No items yet</h3>
                    <p>Register your first item — like your water bottle — to get its QR tag.</p>
                    <a href="<?= url('student/item_add.php') ?>" class="btn btn-teal">Register an item</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table ft-table">
                        <tbody>
                        <?php foreach ($recentItems as $it): ?>
                            <tr>
                                <td style="width:64px"><div class="item-icon" style="width:44px;height:44px;font-size:1.2rem"><i class="bi bi-<?= category_icon($it['category']) ?>"></i></div></td>
                                <td><a href="<?= url('student/item_view.php?id=' . (int)$it['id']) ?>" class="fw-semibold text-navy"><?= e($it['item_name']) ?></a>
                                    <div class="item-meta"><?= e($it['category']) ?></div></td>
                                <td class="text-end"><?= status_badge($it['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="ft-card h-100">
            <div class="ft-card-header"><h2>Recent notifications</h2><a href="<?= url('student/notifications.php') ?>" class="small fw-semibold">View all</a></div>
            <?php if (!$notes): ?>
                <div class="empty-state"><i class="bi bi-bell"></i><h3>All quiet</h3><p class="mb-0">You'll be notified here when an item is found.</p></div>
            <?php else: ?>
                <?php foreach ($notes as $n): ?>
                    <div class="notif <?= $n['is_read'] ? '' : 'unread' ?>">
                        <div class="notif-icon"><i class="bi bi-bell"></i></div>
                        <div>
                            <div class="fw-semibold small"><?= e($n['title']) ?></div>
                            <div class="item-meta"><?= e(time_ago($n['created_at'])) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/app_footer.php'; ?>
