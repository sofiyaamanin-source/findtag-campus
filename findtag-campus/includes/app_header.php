<?php
/**
 * Dashboard layout (top half): sidebar + top bar.
 * Expects: $user (array), $pageTitle (string), $activeNav (string)
 */
$pageTitle = $pageTitle ?? 'Dashboard';
$activeNav = $activeNav ?? '';
$isAdmin   = $user['role'] === 'admin';

if ($isAdmin) {
    $pendingCount = (int)db()->query("SELECT COUNT(*) FROM found_reports WHERE status = 'pending'")->fetchColumn();
    $nav = [
        ['dashboard', 'admin/dashboard.php', 'speedometer2',    'Dashboard',        0],
        ['reports',   'admin/reports.php',   'clipboard-check', 'Found Reports',    $pendingCount],
        ['items',     'admin/items.php',     'box-seam',        'Registered Items', 0],
        ['verify',    'admin/verify.php',    'patch-check',     'Verify & Release', 0],
        ['points',    'admin/points.php',    'geo-alt',         'Collection Points', 0],
    ];
    $bellCount = $pendingCount;
    $bellLink  = 'admin/reports.php?status=pending';
} else {
    $unread = unread_notifications((int)$user['id']);
    $nav = [
        ['dashboard',     'student/dashboard.php',     'grid-1x2',        'Dashboard',      0],
        ['items',         'student/items.php',         'box-seam',        'My Items',       0],
        ['add',           'student/item_add.php',      'plus-lg',         'Register Item',  0],
        ['reports',       'student/reports.php',       'clipboard-check', 'Found Reports',  0],
        ['notifications', 'student/notifications.php', 'bell',            'Notifications',  $unread],
    ];
    $bellCount = $unread;
    $bellLink  = 'student/notifications.php';
}
$bottomNav = $isAdmin
    ? [['dashboard', 'admin/dashboard.php', 'speedometer2', 'Home'], ['reports', 'admin/reports.php', 'clipboard-check', 'Reports'],
       ['verify', 'admin/verify.php', 'patch-check', 'Verify'], ['items', 'admin/items.php', 'box-seam', 'Items'], ['points', 'admin/points.php', 'geo-alt', 'Points']]
    : [['dashboard', 'student/dashboard.php', 'house-door', 'Home'], ['items', 'student/items.php', 'box-seam', 'Items'],
       ['add', 'student/item_add.php', 'plus-lg', 'Add'], ['reports', 'student/reports.php', 'clipboard-check', 'Reports'],
       ['notifications', 'student/notifications.php', 'bell', 'Alerts']];
$fabKey = $isAdmin ? 'verify' : 'add';
$initials = strtoupper(implode('', array_map(fn($w) => $w[0] ?? '', array_slice(preg_split('/\s+/', trim($user['full_name'])), 0, 2))));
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
<body class="app-body" data-poll="<?= e(url('api/poll.php')) ?>">

<div class="app-shell">
    <!-- Sidebar: fixed on large screens, slide-in drawer on mobile -->
    <aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="sidebar" aria-label="Main navigation">
        <div class="sidebar-inner">
            <div class="sidebar-brand">
                <a href="<?= url(home_for($user)) ?>" class="brand-link">
                    <img src="<?= asset('img/logo.svg') ?>" alt="" width="38" height="38">
                    <span>
                        <strong>FindTag</strong> Campus
                        <small><?= $isAdmin ? 'Staff Console' : 'Student Portal' ?></small>
                    </span>
                </a>
                <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close"></button>
            </div>

            <nav class="sidebar-nav">
                <span class="nav-section">Menu</span>
                <?php foreach ($nav as [$key, $href, $icon, $label, $count]): ?>
                    <a href="<?= url($href) ?>" class="sidebar-link <?= $activeNav === $key ? 'active' : '' ?>">
                        <i class="bi bi-<?= $icon ?>"></i>
                        <span><?= e($label) ?></span>
                        <?php if ($count > 0): ?><span class="sidebar-count"><?= $count ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-footer">
                <?php if (!$isAdmin): ?>
                    <div class="sidebar-tip">
                        <i class="bi bi-qr-code"></i>
                        <p>Stick a FindTag QR on everything you'd hate to lose.</p>
                        <a href="<?= url('student/item_add.php') ?>" class="btn btn-sm btn-teal w-100">Tag an item</a>
                    </div>
                <?php endif; ?>
                <a href="<?= url('logout.php') ?>" class="sidebar-link"><i class="bi bi-box-arrow-right"></i><span>Log out</span></a>
            </div>
        </div>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Open menu">
                <i class="bi bi-list"></i>
            </button>
            <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
            <div class="topbar-actions">
                <a href="<?= url($bellLink) ?>" class="btn btn-icon position-relative" aria-label="Notifications">
                    <i class="bi bi-bell"></i>
                    <span class="bell-dot<?= $bellCount > 0 ? '' : ' d-none' ?>" data-bell-count><?= $bellCount > 9 ? '9+' : $bellCount ?></span>
                </a>
                <div class="dropdown">
                    <button class="user-chip" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar"><?= e($initials) ?></span>
                        <span class="d-none d-md-block text-start">
                            <span class="user-name"><?= e($user['full_name']) ?></span>
                            <span class="user-role"><?= $isAdmin ? 'Campus Staff' : 'Student · ' . e($user['student_id']) ?></span>
                        </span>
                        <i class="bi bi-chevron-down small d-none d-md-block"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="dropdown-item-text small text-muted"><?= e($user['email']) ?></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right me-2"></i>Log out</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="app-content">
            <?= render_flashes() ?>
