<?php
/**
 * Live updates for the bell icon (polled every 15 s by assets/js/app.js).
 * Students: unread notifications + the newest one. Staff: number of pending drop-offs.
 */
require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'not_logged_in']);
    exit;
}

if ($user['role'] === 'admin') {
    $pending = (int)db()->query("SELECT COUNT(*) FROM found_reports WHERE status = 'pending'")->fetchColumn();
    $latest = db()->query("SELECT fr.id, i.item_name, cp.name AS point_name
                           FROM found_reports fr JOIN items i ON i.id = fr.item_id
                           JOIN collection_points cp ON cp.id = fr.collection_point_id
                           WHERE fr.status = 'pending' ORDER BY fr.id DESC LIMIT 1")->fetch();
    echo json_encode([
        'count'  => $pending,
        'latest' => $latest ? [
            'id'      => (int)$latest['id'],
            'title'   => 'New found-item report',
            'message' => $latest['item_name'] . ' is on its way to ' . $latest['point_name'] . '.',
            'link'    => url('admin/report_view.php?id=' . (int)$latest['id']),
        ] : null,
    ]);
    exit;
}

$stmt = db()->prepare('SELECT id, title, message, link FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY id DESC LIMIT 1');
$stmt->execute([(int)$user['id']]);
$n = $stmt->fetch();
echo json_encode([
    'count'  => unread_notifications((int)$user['id']),
    'latest' => $n ? [
        'id'      => (int)$n['id'],
        'title'   => $n['title'],
        'message' => $n['message'],
        'link'    => url('student/notifications.php?open=' . (int)$n['id']),
    ] : null,
]);
