        </main>
        <footer class="app-footer">
            &copy; <?= date('Y') ?> <?= e(APP_NAME) ?> · <?= e(APP_TAGLINE) ?> · ENT600 prototype
        </footer>
    </div>
</div>

<!-- Mobile bottom tab bar (phones only) -->
<nav class="bottom-nav d-lg-none" aria-label="Quick navigation">
    <?php foreach ($bottomNav as [$key, $href, $icon, $label]): ?>
        <a href="<?= url($href) ?>" class="bn-item <?= $activeNav === $key ? 'active' : '' ?> <?= $key === $fabKey ? 'fab' : '' ?>">
            <span class="bn-icon"><i class="bi bi-<?= $icon ?>"></i>
                <?php if ($key === 'notifications' || ($isAdmin && $key === 'reports')): ?>
                    <span class="bn-badge<?= $bellCount > 0 ? '' : ' d-none' ?>" data-bell-count><?= $bellCount > 9 ? '9+' : $bellCount ?></span>
                <?php endif; ?>
            </span>
            <span><?= e($label) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<!-- Live notification banner (filled by app.js) -->
<a class="live-toast" id="liveToast" href="#" aria-live="polite"></a>

<!-- Full-screen collection code (filled by app.js) -->
<div class="code-screen" id="codeScreen" role="dialog" aria-modal="true" aria-label="Collection code"></div>

<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('vendor/qrcode/qrcode.js') ?>"></script>
<?php if (!empty($useScanner)): ?>
<script src="<?= asset('vendor/qrcode/jsQR.js') ?>"></script>
<script src="<?= asset('js/scanner.js') ?>"></script>
<?php endif; ?>
<script src="<?= asset('js/app.js') ?>"></script>
<?= $pageScript ?? '' ?>
</body>
</html>
