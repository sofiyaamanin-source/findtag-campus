<?php
require_once __DIR__ . '/includes/init.php';

$data = $_SESSION['finder_success'] ?? null;
if (!$data) {
    redirect('found.php');
}
unset($_SESSION['finder_success']);
$point = $data['point'];

$pageTitle = 'Report submitted';
require __DIR__ . '/includes/public_header.php';
?>
<section class="finder-hero">
    <div class="container text-center" style="max-width: 720px">
        <h1>Thank you — you're a campus hero!</h1>
        <p class="mb-0">The owner of the <?= e($data['item']) ?> has been notified.</p>
    </div>
</section>
<section class="finder-body">
    <div class="container" style="max-width: 720px">
        <div class="ft-card ft-card-body p-4 p-md-5 text-center">
            <div class="success-mark"><i class="bi bi-check2"></i></div>
            <h2 class="h4">One last step: drop the item off</h2>
            <p class="text-muted">Please hand the item to staff at the counter you selected. Tell them it's a <strong>FindTag</strong> item.</p>

            <div class="point-card text-start my-4 mx-auto" style="max-width: 440px">
                <span class="pin"><i class="bi bi-geo-alt-fill"></i></span>
                <div>
                    <strong class="d-block text-navy fs-5"><?= e($point['name']) ?></strong>
                    <span class="text-muted"><?= e($point['location']) ?></span><br>
                    <span class="small text-muted"><i class="bi bi-clock me-1"></i><?= e($point['opening_hours']) ?></span>
                </div>
            </div>

            <div class="privacy-note text-start">
                <i class="bi bi-shield-check"></i>
                <span>Staff will confirm the drop-off and send the owner a private collection code. You don't need to do anything else.</span>
            </div>
            <a href="<?= url('index.php') ?>" class="btn btn-outline-navy mt-4">Back to home</a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
