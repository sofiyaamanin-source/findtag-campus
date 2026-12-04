<?php
/**
 * FINDER SCANNER (public – no account needed)
 * Opens the phone camera, reads a FindTag QR and jumps to found.php?tag=...
 * Finders can also simply scan the tag with their phone's normal camera app.
 */
require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Scan a found item';
$bodyClass = 'scan-page';
require __DIR__ . '/includes/public_header.php';
?>
<section class="finder-hero">
    <div class="container" style="max-width: 640px">
        <span class="eyebrow mb-3"><i class="bi bi-qr-code-scan"></i> No app or account needed</span>
        <h1 class="mt-3">Scan the FindTag QR</h1>
        <p class="mb-0">Point your camera at the QR label on the item. You'll go straight to a one-minute report form.</p>
    </div>
</section>

<section class="finder-body">
    <div class="container" style="max-width: 640px">
        <div class="ft-card ft-card-body">
            <div class="cam" id="cam">
                <video id="camVideo" playsinline muted></video>
                <div class="vf"><i></i><i></i><i></i><i></i></div>
                <div class="scanline"></div>
                <p id="camMsg">Tap <strong>Start camera</strong>, then point it at the tag.</p>
            </div>

            <div class="d-grid gap-2 mt-3">
                <button type="button" class="btn btn-teal btn-lg" id="camStart"><i class="bi bi-camera-video me-2"></i>Start camera</button>
                <button type="button" class="btn btn-outline-navy d-none" id="camStop"><i class="bi bi-stop-circle me-2"></i>Stop camera</button>
                <label class="btn btn-outline-navy" for="qrPhoto"><i class="bi bi-camera me-2"></i>Take a photo of the QR instead</label>
                <input type="file" id="qrPhoto" accept="image/*" capture="environment" class="d-none">
            </div>
            <div class="text-danger small fw-semibold mt-2" id="camErr" role="alert"></div>

            <hr class="my-4">
            <form method="get" action="<?= url('found.php') ?>" class="row g-2 align-items-end">
                <div class="col">
                    <label class="form-label" for="tag">QR damaged? Type the code printed under it</label>
                    <input type="text" class="form-control mono text-uppercase" id="tag" name="tag" placeholder="FT7K2M9QXPRA" required maxlength="20" autocomplete="off">
                </div>
                <div class="col-auto"><button class="btn btn-navy" type="submit">Go</button></div>
            </form>
            <div class="privacy-note mt-4">
                <i class="bi bi-phone"></i>
                <span>Tip: your phone's normal camera app can scan the tag too. It opens the same report page.</span>
            </div>
        </div>
    </div>
</section>

<script src="<?= asset('vendor/qrcode/jsQR.js') ?>"></script>
<script src="<?= asset('js/scanner.js') ?>"></script>
<script>
(function () {
    var foundUrl = <?= json_encode(url('found.php')) ?>;
    var msg = document.getElementById('camMsg'), err = document.getElementById('camErr');
    var cam = document.getElementById('cam'), startBtn = document.getElementById('camStart'), stopBtn = document.getElementById('camStop');
    var go = function (code) { msg.textContent = 'Found ' + code + '. Opening the report…'; location.href = foundUrl + '?tag=' + encodeURIComponent(code); };
    var scanner = FTScanner({
        video: document.getElementById('camVideo'),
        match: FTScanner.tagFrom,
        onCode: go,
        onMessage: function (t) { msg.textContent = t; },
        onLive: function (on) { cam.classList.toggle('live', on); startBtn.classList.toggle('d-none', on); stopBtn.classList.toggle('d-none', !on); }
    });
    startBtn.addEventListener('click', function () { err.textContent = ''; scanner.start(); });
    stopBtn.addEventListener('click', function () { scanner.stop(); msg.textContent = 'Camera stopped.'; });
    document.getElementById('qrPhoto').addEventListener('change', function (e) {
        err.textContent = '';
        scanner.fromFile(e.target.files[0]).then(function (code) {
            if (code) go(code); else err.textContent = 'No FindTag QR found in that photo. Try again closer, in good light.';
            e.target.value = '';
        });
    });
})();
</script>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
