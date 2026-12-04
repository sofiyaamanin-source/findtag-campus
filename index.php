<?php
require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Smart Campus Recovery Network';
$stats = db()->query("SELECT
        (SELECT COUNT(*) FROM items) AS items,
        (SELECT COUNT(*) FROM found_reports WHERE status = 'collected') AS returned,
        (SELECT COUNT(*) FROM collection_points WHERE is_active = 1) AS points")->fetch();

require __DIR__ . '/includes/public_header.php';
?>

<section class="landing-hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="eyebrow"><i class="bi bi-lightning-charge-fill"></i> QR-powered campus lost &amp; found</span>
                <h1 class="mt-4 mb-4">Lost it on campus?<br><span>It finds its way back.</span></h1>
                <p class="lead mb-4">
                    Tag your belongings with a unique QR code. Anyone who finds them can scan, report and drop them at an
                    official collection point — and you get notified with a private code to pick them up.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= url('register.php') ?>" class="btn btn-teal btn-lg"><i class="bi bi-qr-code me-2"></i>Tag my belongings</a>
                    <a href="<?= url('scan.php') ?>" class="btn btn-ghost-light btn-lg"><i class="bi bi-qr-code-scan me-2"></i>I found an item</a>
                </div>
                <div class="d-flex gap-4 mt-5 small">
                    <div><div class="fs-3 fw-800 text-white"><?= (int)$stats['items'] ?></div><span class="opacity-75">items protected</span></div>
                    <div><div class="fs-3 fw-800 text-white"><?= (int)$stats['returned'] ?></div><span class="opacity-75">items returned</span></div>
                    <div><div class="fs-3 fw-800 text-white"><?= (int)$stats['points'] ?></div><span class="opacity-75">collection points</span></div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="hero-visual">
                    <div class="qr-tag">
                        <div class="qr-tag-head">
                            <img src="<?= asset('img/logo.svg') ?>" width="28" height="28" alt="">
                            <div><strong>FindTag Campus</strong><small>Property of a student</small></div>
                        </div>
                        <div class="qr-tag-body">
                            <div class="qr-box" data-qr="<?= e(absolute_url('scan.php')) ?>"></div>
                            <div class="qr-tag-cta">Found this? Scan to return it.</div>
                            <div class="qr-tag-sub">No app or account needed</div>
                            <div class="qr-tag-code">FT7K2M9QXPRA</div>
                        </div>
                    </div>
                    <div class="float-card one"><i class="bi bi-bell-fill"></i><div><strong>Your bottle was found</strong>Library Counter · 2 min ago</div></div>
                    <div class="float-card two"><i class="bi bi-shield-lock-fill"></i><div><strong>FTC-8KQ4-ZM2T-7HWX</strong>Private pickup code</div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="text-teal fw-bold small text-uppercase" style="letter-spacing:.12em">How it works</span>
            <h2 class="section-title mt-2">From lost to returned in four steps</h2>
        </div>
        <div class="row g-4">
            <?php
            $steps = [
                ['Register &amp; tag', 'Students register an item and print its unique QR tag in seconds.', 'qr-code'],
                ['Finder scans', 'Anyone who finds it scans the tag with a phone camera — no account needed.', 'qr-code-scan'],
                ['Drop at a counter', 'The finder reports where it was found and leaves it at an official collection point.', 'geo-alt'],
                ['Collect with a code', 'Staff confirm the drop-off and the owner receives a private collection code.', 'patch-check'],
            ];
            foreach ($steps as $i => [$title, $text, $icon]): ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="ft-card step-card">
                        <div class="step-num"><?= $i + 1 ?></div>
                        <h3 class="h5"><?= $title ?></h3>
                        <p class="text-muted mb-0"><?= $text ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section bg-soft">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5">
                <span class="text-teal fw-bold small text-uppercase" style="letter-spacing:.12em">Why FindTag</span>
                <h2 class="section-title mt-2">One trusted recovery network for the whole campus</h2>
                <p class="text-muted">Today, lost items end up scattered across faculty offices, guardhouses and library desks.
                    FindTag connects each item to its owner and routes every return through an authorised counter.</p>
            </div>
            <div class="col-lg-7">
                <div class="row g-4">
                    <?php
                    $features = [
                        ['eye-slash', 'Owner privacy', 'Finders never see the owner\'s name, phone or email.'],
                        ['shield-lock', 'Secure handover', 'Items are released only with a private, unguessable reference code.'],
                        ['bell', 'Instant updates', 'Owners are notified the moment their item is reported and deposited.'],
                        ['buildings', 'Central dashboard', 'Staff manage every report and collection point in one place.'],
                    ];
                    foreach ($features as [$icon, $title, $text]): ?>
                        <div class="col-sm-6">
                            <div class="ft-card ft-card-body h-100">
                                <div class="feature-icon"><i class="bi bi-<?= $icon ?>"></i></div>
                                <h3 class="h6 fw-bold"><?= e($title) ?></h3>
                                <p class="text-muted small mb-0"><?= e($text) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-band d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">
            <div>
                <h2 class="fw-800 mb-2">Found something with a FindTag QR?</h2>
                <p class="mb-0 opacity-75">Scan it with your phone camera, or type the code printed under the QR.</p>
            </div>
            <a href="<?= url('scan.php') ?>" class="btn btn-light btn-lg text-navy"><i class="bi bi-qr-code-scan me-2"></i>Report a found item</a>
        </div>
    </div>
</section>

<script src="<?= asset('vendor/qrcode/qrcode.js') ?>"></script>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
