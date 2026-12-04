<?php
require_once __DIR__ . '/../includes/init.php';
$user = require_role('student');
$uid  = (int)$user['id'];

// Open a notification: mark as read, then go to its link
if (isset($_GET['open'])) {
    $stmt = db()->prepare('SELECT link FROM notifications WHERE id = ? AND user_id = ?');
    $stmt->execute([(int)$_GET['open'], $uid]);
    $link = $stmt->fetchColumn();
    if ($link !== false) {
        db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([(int)$_GET['open'], $uid]);
        // Only internal relative links are stored, but double-check anyway.
        redirect($link && preg_match('#^student/[a-z_]+\.php(\?[\w=&]*)?$#', $link) ? $link : 'student/notifications.php');
    }
    redirect('student/notifications.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'read_all') {
    require_csrf();
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);
    flash('success', 'All notifications marked as read.');
    redirect('student/notifications.php');
}

$stmt = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100');
$stmt->execute([$uid]);
$notes = $stmt->fetchAll();
$unread = count(array_filter($notes, fn($n) => !$n['is_read']));

$pageTitle = 'Notifications';
$activeNav = 'notifications';
require __DIR__ . '/../includes/app_header.php';

function notif_icon(string $title): string
{
    $t = strtolower($title);
    if (str_contains($t, 'ready')) return 'box-seam';
    if (str_contains($t, 'found')) return 'search';
    if (str_contains($t, 'collected')) return 'check2-circle';
    if (str_contains($t, 'welcome')) return 'stars';
    return 'bell';
}
?>
<div class="page-head">
    <div>
        <h2>Notifications</h2>
        <p><?= $unread ?> unread</p>
    </div>
    <?php if ($unread): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all">
            <button class="btn btn-outline-navy"><i class="bi bi-check2-all me-1"></i>Mark all as read</button></form>
    <?php endif; ?>
</div>

<div class="ft-card">
    <?php if (!$notes): ?>
        <div class="empty-state"><i class="bi bi-bell"></i><h3>No notifications</h3><p class="mb-0">Updates about your items will show up here.</p></div>
    <?php else: ?>
        <?php foreach ($notes as $n): ?>
            <a href="<?= url('student/notifications.php?open=' . (int)$n['id']) ?>" class="notif text-reset <?= $n['is_read'] ? '' : 'unread' ?>">
                <div class="notif-icon"><i class="bi bi-<?= notif_icon($n['title']) ?>"></i></div>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between gap-3">
                        <strong class="text-navy"><?= e($n['title']) ?></strong>
                        <span class="item-meta text-nowrap"><?= e(time_ago($n['created_at'])) ?></span>
                    </div>
                    <div class="text-muted small mt-1"><?= e($n['message']) ?></div>
                </div>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/app_footer.php'; ?>
