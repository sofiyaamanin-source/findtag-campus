<?php
require_once __DIR__ . '/../includes/init.php';
$user = require_role('student');

$f = ['item_name' => '', 'category' => '', 'colour' => '', 'brand' => '', 'description' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach (array_keys($f) as $k) {
        $f[$k] = post($k);
    }

    if (str_len($f['item_name']) < 2 || str_len($f['item_name']) > 100) {
        $errors['item_name'] = 'Item name must be 2–100 characters.';
    }
    if (!array_key_exists($f['category'], ITEM_CATEGORIES)) {
        $errors['category'] = 'Choose a category.';
    }
    if (str_len($f['colour']) > 40) {
        $errors['colour'] = 'Colour is too long (max 40).';
    }
    if (str_len($f['brand']) > 60) {
        $errors['brand'] = 'Brand is too long (max 60).';
    }
    if (str_len($f['description']) > 1000) {
        $errors['description'] = 'Description is too long (max 1000).';
    }

    if (!$errors) {
        $tag = generate_tag_code();
        $stmt = db()->prepare('INSERT INTO items (user_id, item_name, category, colour, brand, description, tag_code) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([(int)$user['id'], $f['item_name'], $f['category'], $f['colour'] ?: null, $f['brand'] ?: null, $f['description'] ?: null, $tag]);
        $itemId = (int)db()->lastInsertId();

        log_status($itemId, 'active', 'Item registered and QR tag ' . $tag . ' generated.', (int)$user['id']);
        flash('success', 'Item registered! Print or download the QR tag below and stick it on your ' . $f['item_name'] . '.');
        redirect('student/item_view.php?id=' . $itemId);
    }
}

function invalid(array $errors, string $k): string
{
    return isset($errors[$k]) ? ' is-invalid' : '';
}

$pageTitle = 'Register Item';
$activeNav = 'add';
require __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
    <div>
        <h2>Register a new item</h2>
        <p>We'll generate a unique QR tag for it straight away.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <form method="post" class="ft-card needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="ft-card-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label" for="item_name">Item name</label>
                        <input type="text" class="form-control<?= invalid($errors, 'item_name') ?>" id="item_name" name="item_name" value="<?= e($f['item_name']) ?>"
                               placeholder="e.g. Blue water bottle" required minlength="2" maxlength="100">
                        <div class="invalid-feedback"><?= e($errors['item_name'] ?? 'Give your item a name.') ?></div>
                        <div class="form-text"><i class="bi bi-eye me-1"></i>Finders can see this name — don't include your own name.</div>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="category">Category</label>
                        <select class="form-select<?= invalid($errors, 'category') ?>" id="category" name="category" required>
                            <option value="">Choose…</option>
                            <?php foreach (ITEM_CATEGORIES as $cat => $icon): ?>
                                <option value="<?= e($cat) ?>" <?= $f['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"><?= e($errors['category'] ?? 'Choose a category.') ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="colour">Colour <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" class="form-control<?= invalid($errors, 'colour') ?>" id="colour" name="colour" value="<?= e($f['colour']) ?>" maxlength="40" placeholder="e.g. Navy blue">
                        <div class="invalid-feedback"><?= e($errors['colour'] ?? '') ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="brand">Brand <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" class="form-control<?= invalid($errors, 'brand') ?>" id="brand" name="brand" value="<?= e($f['brand']) ?>" maxlength="60" placeholder="e.g. Hydro Flask">
                        <div class="invalid-feedback"><?= e($errors['brand'] ?? '') ?></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Private notes <span class="text-muted fw-normal">(optional)</span></label>
                        <textarea class="form-control<?= invalid($errors, 'description') ?>" id="description" name="description" rows="3" maxlength="1000"
                                  placeholder="Identifying marks, stickers, scratches… helps staff confirm it's yours."><?= e($f['description']) ?></textarea>
                        <div class="invalid-feedback"><?= e($errors['description'] ?? '') ?></div>
                        <div class="form-text"><i class="bi bi-lock me-1"></i>Only you and campus staff can see these notes.</div>
                    </div>
                </div>
            </div>
            <div class="px-4 pb-4 d-flex gap-2 justify-content-end">
                <a href="<?= url('student/items.php') ?>" class="btn btn-outline-navy">Cancel</a>
                <button type="submit" class="btn btn-teal"><i class="bi bi-qr-code me-1"></i> Register &amp; generate QR</button>
            </div>
        </form>
    </div>
    <div class="col-lg-4">
        <div class="ft-card ft-card-body">
            <h3 class="h6 fw-bold mb-3">What happens next?</h3>
            <ul class="timeline">
                <li class="is-latest"><span class="dot"><i class="bi bi-qr-code"></i></span><div class="t-title">Get your QR tag</div><div class="t-time">Print it or save it as an image.</div></li>
                <li><span class="dot"><i class="bi bi-sticky"></i></span><div class="t-title">Stick it on your item</div><div class="t-time">Use a label sticker or clear tape.</div></li>
                <li><span class="dot"><i class="bi bi-bell"></i></span><div class="t-title">Relax</div><div class="t-time">If someone finds it, you'll be notified here.</div></li>
            </ul>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/app_footer.php'; ?>
