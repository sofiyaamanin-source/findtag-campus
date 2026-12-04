<?php
require_once __DIR__ . '/../includes/init.php';
$user = require_role('admin');

$f = ['name' => '', 'location' => '', 'opening_hours' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post('action');

    if ($action === 'add') {
        foreach (array_keys($f) as $k) {
            $f[$k] = post($k);
        }
        if (str_len($f['name']) < 3 || str_len($f['name']) > 100)           $errors['name'] = 'Name must be 3–100 characters.';
        if (str_len($f['location']) < 3 || str_len($f['location']) > 150)   $errors['location'] = 'Location must be 3–150 characters.';
        if (str_len($f['opening_hours']) < 3 || str_len($f['opening_hours']) > 100) $errors['opening_hours'] = 'Opening hours must be 3–100 characters.';

        if (!$errors) {
            db()->prepare('INSERT INTO collection_points (name, location, opening_hours) VALUES (?, ?, ?)')
                ->execute([$f['name'], $f['location'], $f['opening_hours']]);
            flash('success', 'Collection point "' . $f['name'] . '" added.');
            redirect('admin/points.php');
        }
    } elseif ($action === 'toggle') {
        $id = (int)post('id');
        $active = db()->query('SELECT COUNT(*) FROM collection_points WHERE is_active = 1')->fetchColumn();
        $stmt = db()->prepare('SELECT is_active, name FROM collection_points WHERE id = ?');
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        if (!$p) {
            flash('danger', 'Collection point not found.');
        } elseif ($p['is_active'] && $active <= 1) {
            flash('warning', 'At least one collection point must stay active.');
        } else {
            db()->prepare('UPDATE collection_points SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
            flash('success', '"' . $p['name'] . '" is now ' . ($p['is_active'] ? 'hidden from finders.' : 'available to finders.'));
        }
        redirect('admin/points.php');
    }
}

$points = db()->query("SELECT cp.*, SUM(fr.status = 'deposited') AS holding, COUNT(fr.id) AS total
                       FROM collection_points cp LEFT JOIN found_reports fr ON fr.collection_point_id = cp.id
                       GROUP BY cp.id ORDER BY cp.id")->fetchAll();

$pageTitle = 'Collection Points';
$activeNav = 'points';
require __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
    <div>
        <h2>Collection points</h2>
        <p>Authorised counters where finders can leave items. Inactive points are hidden from finders.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="row g-3">
            <?php foreach ($points as $p): ?>
                <div class="col-md-6">
                    <div class="ft-card ft-card-body h-100 <?= $p['is_active'] ? '' : 'opacity-75' ?>">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="stat-icon <?= $p['is_active'] ? 'teal' : 'navy' ?>" style="width:44px;height:44px;font-size:1.15rem"><i class="bi bi-geo-alt-fill"></i></div>
                            <?= $p['is_active'] ? '<span class="badge-status badge-success">Active</span>' : '<span class="badge-status badge-secondary">Inactive</span>' ?>
                        </div>
                        <h3 class="h6 fw-bold mb-1"><?= e($p['name']) ?></h3>
                        <div class="item-meta"><?= e($p['location']) ?></div>
                        <div class="item-meta"><i class="bi bi-clock me-1"></i><?= e($p['opening_hours']) ?></div>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span class="small"><strong><?= (int)$p['holding'] ?></strong> holding · <?= (int)$p['total'] ?> total</span>
                            <form method="post">
                                <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button class="btn btn-sm <?= $p['is_active'] ? 'btn-outline-navy' : 'btn-soft' ?>"><?= $p['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-xl-4">
        <form method="post" class="ft-card needs-validation" novalidate>
            <?= csrf_field() ?><input type="hidden" name="action" value="add">
            <div class="ft-card-header"><h2>Add collection point</h2></div>
            <div class="ft-card-body">
                <div class="mb-3">
                    <label class="form-label" for="name">Name</label>
                    <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= e($f['name']) ?>" required minlength="3" maxlength="100" placeholder="e.g. Sports Complex Counter">
                    <div class="invalid-feedback"><?= e($errors['name'] ?? 'Enter a name.') ?></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="location">Location</label>
                    <input class="form-control <?= isset($errors['location']) ? 'is-invalid' : '' ?>" id="location" name="location" value="<?= e($f['location']) ?>" required minlength="3" maxlength="150" placeholder="Building, floor">
                    <div class="invalid-feedback"><?= e($errors['location'] ?? 'Enter a location.') ?></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="opening_hours">Opening hours</label>
                    <input class="form-control <?= isset($errors['opening_hours']) ? 'is-invalid' : '' ?>" id="opening_hours" name="opening_hours" value="<?= e($f['opening_hours']) ?>" required minlength="3" maxlength="100" placeholder="Mon–Fri 8:00 AM – 5:00 PM">
                    <div class="invalid-feedback"><?= e($errors['opening_hours'] ?? 'Enter opening hours.') ?></div>
                </div>
                <button class="btn btn-teal w-100"><i class="bi bi-plus-lg me-1"></i> Add point</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/app_footer.php'; ?>
