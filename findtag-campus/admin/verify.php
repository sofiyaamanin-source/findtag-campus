<?php
/**
 * Steps 11–12: the student shows their reference code, staff verify it and release the item.
 */
require_once __DIR__ . '/../includes/init.php';
$user = require_role('admin');

$found = null;
$error = '';
$input = '';

function find_by_code(string $code): ?array
{
    $stmt = db()->prepare('SELECT fr.*, i.item_name, i.category, i.colour, i.brand, i.description AS item_notes, i.tag_code, i.user_id,
                                  u.full_name AS owner, u.student_id, cp.name AS point_name
                           FROM found_reports fr
                           JOIN items i ON i.id = fr.item_id
                           JOIN users u ON u.id = i.user_id
                           JOIN collection_points cp ON cp.id = fr.collection_point_id
                           WHERE fr.reference_code = ?');
    $stmt->execute([$code]);
    return $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post('action');
    $input  = post('code');
    $code   = normalize_reference_code($input);

    // Limit wrong guesses: 10 failed lookups per 10 minutes per staff session
    $_SESSION['verify_fail'] = array_filter($_SESSION['verify_fail'] ?? [], fn($t) => $t > time() - 600);

    if (count($_SESSION['verify_fail']) >= 10) {
        $error = 'Too many invalid codes. Please wait 10 minutes before trying again.';
    } elseif ($code === '') {
        $error = 'That does not look like a valid code. Codes look like FTC-XXXX-XXXX-XXXX.';
        $_SESSION['verify_fail'][] = time();
    } else {
        $found = find_by_code($code);
        if (!$found) {
            $error = 'No item matches this code. Check it with the student and try again.';
            $_SESSION['verify_fail'][] = time();
        } elseif ($action === 'release') {
            if ($found['status'] !== 'deposited' || (int)post('report_id') !== (int)$found['id']) {
                $error = 'This item cannot be released (it may already have been collected).';
            } else {
                $pdo = db();
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE found_reports SET status = 'collected', collected_at = NOW(), collected_by = ? WHERE id = ? AND status = 'deposited'")
                    ->execute([(int)$user['id'], $found['id']]);
                // Item goes back to "Protected" – its tag keeps working for the future.
                $pdo->prepare("UPDATE items SET status = 'active' WHERE id = ?")->execute([$found['item_id']]);
                log_status((int)$found['item_id'], 'collected', 'Collected by owner at ' . $found['point_name'] . ' (code verified by staff).', (int)$user['id']);
                notify((int)$found['user_id'], 'You collected your ' . $found['item_name'],
                    'Your item was released at ' . $found['point_name'] . '. Its QR tag stays active, so keep it on!', 'student/reports.php');
                $pdo->commit();

                unset($_SESSION['verify_fail']);
                flash('success', $found['item_name'] . ' released to ' . $found['owner'] . '. The case is closed.');
                redirect('admin/verify.php');
            }
        }
    }
}

$pageTitle = 'Verify & Release';
$activeNav = 'verify';
require __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
    <div>
        <h2>Verify a collection code</h2>
        <p>Ask the student for their reference code and student ID before handing over any item.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="ft-card ft-card-body">
            <form method="post" id="verifyForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="lookup">
                <label class="form-label" for="code">Collection reference code</label>
                <input type="text" class="form-control form-control-lg mono text-uppercase <?= $error ? 'is-invalid' : '' ?>" id="code" name="code"
                       value="<?= e($input) ?>" placeholder="FTC-XXXX-XXXX-XXXX" required maxlength="25" autocomplete="off" autofocus>
                <?php if ($error): ?><div class="invalid-feedback"><?= e($error) ?></div><?php endif; ?>
                <div class="form-text">Dashes and spaces are optional.</div>
                <button class="btn btn-navy btn-lg w-100 mt-3"><i class="bi bi-search me-1"></i> Verify</button>
            </form>
            <div class="text-center text-muted small my-3">or</div>
            <button type="button" class="btn btn-outline-navy w-100" id="camStart"><i class="bi bi-qr-code-scan me-1"></i> Scan the student's QR code</button>
            <div class="cam compact mt-3 d-none" id="cam">
                <video id="camVideo" playsinline muted></video>
                <div class="vf"><i></i><i></i><i></i><i></i></div>
                <div class="scanline"></div>
                <p id="camMsg">Starting camera…</p>
            </div>
            <label class="btn btn-link btn-sm w-100 mt-1" for="qrPhoto">Camera not working? Take a photo of the code</label>
            <input type="file" id="qrPhoto" accept="image/*" capture="environment" class="d-none">
        </div>
        <div class="privacy-note mt-3">
            <i class="bi bi-shield-lock"></i>
            <span>Codes are 12 random characters (about 10<sup>17</sup> combinations) and only shown in the owner's dashboard. Repeated wrong guesses are blocked.</span>
        </div>
    </div>

    <div class="col-lg-7">
        <?php if ($found): ?>
            <div class="ft-card">
                <div class="ft-card-header">
                    <h2><?= $found['status'] === 'deposited' ? '<i class="bi bi-check-circle-fill text-success me-2"></i>Valid code' : '<i class="bi bi-info-circle-fill text-warning me-2"></i>Code found' ?></h2>
                    <?= status_badge($found['status'], 'report') ?>
                </div>
                <div class="ft-card-body">
                    <dl class="detail-list mb-4">
                        <dt>Item</dt><dd><?= e($found['item_name']) ?> <span class="item-meta">(<?= e($found['category']) ?>)</span></dd>
                        <dt>Colour / brand</dt><dd><?= e(trim(($found['colour'] ?? '') . ' ' . ($found['brand'] ?? '')) ?: '—') ?></dd>
                        <dt>Owner's notes</dt><dd><?= nl2br(e($found['item_notes'] ?: '—')) ?></dd>
                        <dt>Tag code</dt><dd><span class="tag-chip"><?= e($found['tag_code']) ?></span></dd>
                        <dt>Owner</dt><dd><?= e($found['owner']) ?></dd>
                        <dt>Student ID</dt><dd class="fs-5"><?= e($found['student_id']) ?></dd>
                        <dt>Held at</dt><dd><?= e($found['point_name']) ?></dd>
                    </dl>

                    <?php if ($found['status'] === 'deposited'): ?>
                        <div class="alert alert-info ft-alert"><i class="bi bi-person-vcard me-2"></i>Check the student's ID card matches <strong><?= e($found['student_id']) ?></strong> and the item's tag shows <strong><?= e($found['tag_code']) ?></strong>.</div>
                        <form method="post" data-confirm="Release the <?= e($found['item_name']) ?> to <?= e($found['owner']) ?>?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="release">
                            <input type="hidden" name="code" value="<?= e($found['reference_code']) ?>">
                            <input type="hidden" name="report_id" value="<?= (int)$found['id'] ?>">
                            <button class="btn btn-teal btn-lg w-100"><i class="bi bi-check2-circle me-1"></i> Confirm collection &amp; release item</button>
                        </form>
                    <?php elseif ($found['status'] === 'collected'): ?>
                        <div class="alert alert-warning ft-alert mb-0">This code was already used on <?= e(fmt_dt($found['collected_at'])) ?>. Do not release anything.</div>
                    <?php else: ?>
                        <div class="alert alert-secondary ft-alert mb-0">This report is not active.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="ft-card empty-state h-100 d-flex flex-column justify-content-center">
                <i class="bi bi-patch-check"></i>
                <h3>Waiting for a code</h3>
                <p class="mb-0">Enter the student's code to see which item to release.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$useScanner = true;
$pageScript = <<<'JS'
<script>
(function () {
    var cam = document.getElementById('cam'), msg = document.getElementById('camMsg');
    var submit = function (code) { var f = document.getElementById('verifyForm'); f.querySelector('#code').value = code; msg.textContent = 'Read ' + code; f.submit(); };
    var scanner = FTScanner({
        video: document.getElementById('camVideo'), match: FTScanner.refFrom, onCode: submit,
        wrongMessage: 'That QR is not a FindTag collection code.',
        onMessage: function (t) { msg.textContent = t; },
        onLive: function (on) { if (on) cam.classList.add('live'); else cam.classList.remove('live'); }
    });
    document.getElementById('camStart').addEventListener('click', function () { cam.classList.remove('d-none'); scanner.start(); });
    document.getElementById('qrPhoto').addEventListener('change', function (e) {
        cam.classList.remove('d-none');
        scanner.fromFile(e.target.files[0]).then(function (code) { if (code) submit(code); else msg.textContent = 'No collection code found in that photo.'; });
    });
})();
</script>
JS;
require __DIR__ . '/../includes/app_footer.php'; ?>
