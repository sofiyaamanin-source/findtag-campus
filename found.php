<?php
/**
 * FINDER PAGE (public – no account needed)
 * Opened by scanning an item's QR code: found.php?tag=FTXXXXXXXXXX
 * Shows only non-private item info and lets the finder submit a report.
 */
require_once __DIR__ . '/includes/init.php';

$tag = normalize_tag_code((string)($_GET['tag'] ?? $_POST['tag'] ?? ''));
$item = null;
$openReport = null;
$errors = [];
$f = ['found_location' => '', 'found_at' => date('Y-m-d\TH:i'), 'description' => '',
      'collection_point_id' => '', 'finder_name' => '', 'finder_contact' => ''];

if ($tag !== '') {
    // Only non-private columns are selected – owner details are never loaded here.
    $stmt = db()->prepare('SELECT id, user_id, item_name, category, colour, status FROM items WHERE tag_code = ?');
    $stmt->execute([$tag]);
    $item = $stmt->fetch() ?: null;

    if ($item) {
        $stmt = db()->prepare("SELECT fr.status, cp.name, cp.location, cp.opening_hours
                               FROM found_reports fr JOIN collection_points cp ON cp.id = fr.collection_point_id
                               WHERE fr.item_id = ? AND fr.status IN ('pending','deposited')
                               ORDER BY fr.id DESC LIMIT 1");
        $stmt->execute([$item['id']]);
        $openReport = $stmt->fetch() ?: null;
    }
}

$points = db()->query('SELECT id, name, location, opening_hours FROM collection_points WHERE is_active = 1 ORDER BY id')->fetchAll();

/* ---------------- Handle report submission ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $item && !$openReport) {
    require_csrf();

    foreach (array_keys($f) as $k) {
        $f[$k] = post($k);
    }

    // Spam protection: hidden "website" field must stay empty, max 5 reports per hour per browser
    $_SESSION['finder_reports'] = array_filter($_SESSION['finder_reports'] ?? [], fn($t) => $t > time() - 3600);
    if (post('website') !== '' || count($_SESSION['finder_reports']) >= 5) {
        $errors['general'] = 'Too many reports from this device. Please hand the item to the nearest collection point.';
    }

    if (str_len($f['found_location']) < 3 || str_len($f['found_location']) > 150) {
        $errors['found_location'] = 'Describe where you found it (3–150 characters).';
    }
    if (str_len($f['description']) < 5 || str_len($f['description']) > 1000) {
        $errors['description'] = 'Add a short description (5–1000 characters).';
    }

    $foundAt = null;
    if ($f['found_at'] !== '') {
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $f['found_at']);
        if (!$dt || $dt->getTimestamp() > time() + 300 || $dt->getTimestamp() < strtotime('-60 days')) {
            $errors['found_at'] = 'Enter a valid date and time (not in the future).';
        } else {
            $foundAt = $dt->format('Y-m-d H:i:s');
        }
    }

    $pointIds = array_map('intval', array_column($points, 'id'));
    if (!in_array((int)$f['collection_point_id'], $pointIds, true)) {
        $errors['collection_point_id'] = 'Choose a collection point.';
    }
    if (str_len($f['finder_name']) > 100) {
        $errors['finder_name'] = 'Name is too long.';
    }
    if (str_len($f['finder_contact']) > 150) {
        $errors['finder_contact'] = 'Contact is too long.';
    }

    $photoPath = null;
    if (!$errors) {
        $photoPath = handle_photo_upload($_FILES['photo'] ?? null, $uploadError);
        if ($uploadError) {
            $errors['photo'] = $uploadError;
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO found_reports
                (item_id, collection_point_id, found_location, found_at, description, photo_path, finder_name, finder_contact)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$item['id'], (int)$f['collection_point_id'], $f['found_location'], $foundAt,
                           $f['description'], $photoPath, $f['finder_name'] ?: null, $f['finder_contact'] ?: null]);

            $pdo->prepare("UPDATE items SET status = 'found' WHERE id = ?")->execute([$item['id']]);

            $point = array_values(array_filter($points, fn($p) => (int)$p['id'] === (int)$f['collection_point_id']))[0];

            log_status((int)$item['id'], 'found', 'Reported found at "' . $f['found_location'] . '". Finder will drop it at ' . $point['name'] . '.');
            notify((int)$item['user_id'],
                'Good news – your ' . $item['item_name'] . ' was found!',
                'Someone found it at ' . $f['found_location'] . ' and is taking it to ' . $point['name'] . '. You will get a collection code once staff confirm it has arrived.',
                'student/reports.php');

            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }

        $_SESSION['finder_reports'][] = time();
        $_SESSION['finder_success'] = ['item' => $item['item_name'], 'point' => $point];
        redirect('found_success.php');
    }
}

function err(array $errors, string $k): string
{
    return isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
}

$pageTitle = $item ? 'Return a found item' : 'Found an item?';
require __DIR__ . '/includes/public_header.php';
?>

<section class="finder-hero">
    <div class="container" style="max-width: 860px">
        <span class="eyebrow mb-3"><i class="bi bi-heart-fill"></i> Thank you for helping a fellow student</span>
        <?php if ($item): ?>
            <h1 class="mt-3">You found a tagged item</h1>
            <p class="mb-0">Tell us where you found it and pick a counter to leave it at. Takes about a minute — no account needed.</p>
        <?php else: ?>
            <h1 class="mt-3">Found something with a FindTag QR?</h1>
            <p class="mb-0">Scan the QR code with your phone camera, or type the code printed under it.</p>
        <?php endif; ?>
    </div>
</section>

<section class="finder-body">
    <div class="container" style="max-width: 860px">

        <?php if (!$item): ?>
            <!-- ============ Enter tag code ============ -->
            <div class="ft-card ft-card-body p-4 p-md-5">
                <?php if ($tag !== ''): ?>
                    <div class="alert alert-warning ft-alert"><i class="bi bi-exclamation-circle-fill me-2"></i>
                        We couldn't find a tag with code <strong><?= e($tag) ?></strong>. Please check the code and try again.</div>
                <?php endif; ?>
                <a href="<?= url('scan.php') ?>" class="btn btn-teal btn-lg w-100 mb-4"><i class="bi bi-qr-code-scan me-2"></i>Scan the QR with this phone's camera</a>
                <form method="get" class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label class="form-label" for="tag">Tag code</label>
                        <input type="text" class="form-control form-control-lg mono text-uppercase" id="tag" name="tag" placeholder="e.g. FT7K2M9QXPRA" required maxlength="20" autocomplete="off">
                    </div>
                    <div class="col-md-4"><button class="btn btn-teal btn-lg w-100" type="submit">Continue <i class="bi bi-arrow-right ms-1"></i></button></div>
                </form>
                <hr class="my-4">
                <div class="row g-4 text-center">
                    <div class="col-md-4"><i class="bi bi-phone fs-3 text-teal"></i><p class="small text-muted mt-2 mb-0">Open your phone camera and point it at the QR tag.</p></div>
                    <div class="col-md-4"><i class="bi bi-pencil-square fs-3 text-teal"></i><p class="small text-muted mt-2 mb-0">Fill in where you found it — about a minute.</p></div>
                    <div class="col-md-4"><i class="bi bi-geo-alt fs-3 text-teal"></i><p class="small text-muted mt-2 mb-0">Drop it at the collection point you choose.</p></div>
                </div>
                <?php if ($points): ?>
                    <h2 class="h6 fw-bold mt-5 mb-3">Official collection points</h2>
                    <div class="row g-3">
                        <?php foreach ($points as $p): ?>
                            <div class="col-md-6">
                                <div class="point-card">
                                    <span class="pin"><i class="bi bi-geo-alt-fill"></i></span>
                                    <div><strong class="d-block"><?= e($p['name']) ?></strong>
                                        <span class="small text-muted"><?= e($p['location']) ?><br><?= e($p['opening_hours']) ?></span></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- ============ Item summary (no owner info) ============ -->
            <div class="ft-card ft-card-body d-flex flex-wrap align-items-center gap-3 mb-4">
                <div class="item-icon"><i class="bi bi-<?= category_icon($item['category']) ?>"></i></div>
                <div class="flex-grow-1">
                    <div class="small text-muted"><?= e($item['category']) ?><?= $item['colour'] ? ' · ' . e($item['colour']) : '' ?></div>
                    <h2 class="h4 mb-0"><?= e($item['item_name']) ?></h2>
                </div>
                <span class="tag-chip"><?= e($tag) ?></span>
                <div class="privacy-note w-100 mt-2">
                    <i class="bi bi-incognito"></i>
                    <span>This item is registered to a student. For privacy, their name and contact details are hidden.
                        We'll notify them as soon as you submit this report.</span>
                </div>
            </div>

            <?php if ($openReport): ?>
                <div class="ft-card ft-card-body text-center p-5">
                    <div class="success-mark"><i class="bi bi-check2"></i></div>
                    <h2 class="h4">This item has already been reported</h2>
                    <p class="text-muted mb-4">The owner has been notified. If you have the item, please hand it to:</p>
                    <div class="point-card d-inline-flex text-start">
                        <span class="pin"><i class="bi bi-geo-alt-fill"></i></span>
                        <div><strong class="d-block"><?= e($openReport['name']) ?></strong>
                            <span class="small text-muted"><?= e($openReport['location']) ?><br><?= e($openReport['opening_hours']) ?></span></div>
                    </div>
                </div>
            <?php else: ?>
                <?php if ($item['status'] === 'lost'): ?>
                    <div class="alert alert-info ft-alert"><i class="bi bi-stars me-2"></i>The owner has marked this item as <strong>lost</strong> — they'll be very happy to hear from you!</div>
                <?php endif; ?>
                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger ft-alert"><?= e($errors['general']) ?></div>
                <?php elseif ($errors): ?>
                    <div class="alert alert-danger ft-alert"><i class="bi bi-exclamation-triangle-fill me-2"></i>Please check the highlighted fields.</div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" class="ft-card needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="tag" value="<?= e($tag) ?>">
                    <div style="position:absolute;left:-9999px" aria-hidden="true">
                        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <div class="ft-card-header"><h2><span class="text-teal me-2">1</span>Where did you find it?</h2></div>
                    <div class="ft-card-body">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label" for="found_location">Location found</label>
                                <input type="text" class="form-control <?= isset($errors['found_location']) ? 'is-invalid' : '' ?>" id="found_location" name="found_location"
                                       value="<?= e($f['found_location']) ?>" placeholder="e.g. Library Level 2, study table near window" required minlength="3" maxlength="150">
                                <?= err($errors, 'found_location') ?: '<div class="invalid-feedback">Tell us where you found it.</div>' ?>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label" for="found_at">When <span class="text-muted fw-normal">(approx.)</span></label>
                                <input type="datetime-local" class="form-control <?= isset($errors['found_at']) ? 'is-invalid' : '' ?>" id="found_at" name="found_at"
                                       value="<?= e($f['found_at']) ?>" max="<?= date('Y-m-d\TH:i', time() + 300) ?>">
                                <?= err($errors, 'found_at') ?>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="description">Description</label>
                                <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" id="description" name="description" rows="3"
                                          placeholder="Condition of the item, anything attached to it, etc." required minlength="5" maxlength="1000"><?= e($f['description']) ?></textarea>
                                <?= err($errors, 'description') ?: '<div class="invalid-feedback">Add a short description.</div>' ?>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Photo <span class="text-muted fw-normal">(optional)</span></label>
                                <input type="file" class="d-none" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment">
                                <div class="upload-zone" data-upload-zone="#photo" tabindex="0" role="button">
                                    <i class="bi bi-camera"></i>
                                    <div class="fw-semibold mt-1" data-upload-label>Tap to take or choose a photo</div>
                                    <div class="small text-muted">JPG, PNG or WEBP · max 3 MB</div>
                                    <img class="upload-preview d-none" alt="Preview">
                                </div>
                                <?= err($errors, 'photo') ?>
                            </div>
                        </div>
                    </div>

                    <div class="ft-card-header border-top"><h2><span class="text-teal me-2">2</span>Choose a collection point</h2></div>
                    <div class="ft-card-body">
                        <p class="small text-muted">Please drop the item at the counter you select. Staff will confirm it and notify the owner.</p>
                        <div class="row g-3">
                            <?php foreach ($points as $p): ?>
                                <div class="col-md-6">
                                    <label class="point-option">
                                        <input type="radio" name="collection_point_id" value="<?= (int)$p['id'] ?>" required
                                            <?= (string)$p['id'] === $f['collection_point_id'] ? 'checked' : '' ?>>
                                        <span class="point-card">
                                            <span class="pin"><i class="bi bi-geo-alt-fill"></i></span>
                                            <span><strong class="d-block text-navy"><?= e($p['name']) ?></strong>
                                                <span class="small text-muted"><?= e($p['location']) ?><br><i class="bi bi-clock me-1"></i><?= e($p['opening_hours']) ?></span></span>
                                            <i class="bi bi-check-circle-fill check"></i>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?= err($errors, 'collection_point_id') ?>
                    </div>

                    <div class="ft-card-header border-top"><h2><span class="text-teal me-2">3</span>Your details <span class="text-muted fw-normal small">(optional)</span></h2></div>
                    <div class="ft-card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="finder_name">Name</label>
                                <input type="text" class="form-control" id="finder_name" name="finder_name" value="<?= e($f['finder_name']) ?>" maxlength="100">
                                <?= err($errors, 'finder_name') ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="finder_contact">Phone or email</label>
                                <input type="text" class="form-control" id="finder_contact" name="finder_contact" value="<?= e($f['finder_contact']) ?>" maxlength="150">
                                <?= err($errors, 'finder_contact') ?>
                            </div>
                        </div>
                        <div class="form-text">Only campus staff can see this, in case they need to reach you. It is never shown to the owner.</div>

                        <button type="submit" class="btn btn-teal btn-lg w-100 mt-4"><i class="bi bi-send-check me-2"></i>Submit found-item report</button>
                    </div>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/public_footer.php'; ?>
