<?php
/**
 * Public layout (landing, login, register, finder pages).
 * Expects: $pageTitle (string). Optional: $bodyClass (string)
 */
$pageTitle = $pageTitle ?? APP_NAME;
$bodyClass = $bodyClass ?? '';
$me = current_user();
?>
<!doctype html>
<html lang="en">
<head>
<?php require __DIR__ . '/head_meta.php'; ?>
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="public-body <?= e($bodyClass) ?>">

<nav class="navbar navbar-expand-md public-nav">
    <div class="container">
        <a class="navbar-brand brand-link" href="<?= url('index.php') ?>">
            <img src="<?= asset('img/logo.svg') ?>" alt="" width="36" height="36">
            <span><strong>FindTag</strong> Campus</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-label="Toggle navigation">
            <i class="bi bi-list"></i>
        </button>
        <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav ms-auto align-items-md-center gap-md-2">
                <li class="nav-item"><a class="nav-link" href="<?= url('scan.php') ?>"><i class="bi bi-qr-code-scan me-1"></i>Scan a found item</a></li>
                <?php if ($me): ?>
                    <li class="nav-item"><a class="btn btn-teal btn-sm px-3" href="<?= url(home_for($me)) ?>">Go to dashboard</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('login.php') ?>">Log in</a></li>
                    <li class="nav-item"><a class="btn btn-teal btn-sm px-3" href="<?= url('register.php') ?>">Create account</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
