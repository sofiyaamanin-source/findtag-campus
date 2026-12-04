<?php
/**
 * Login, logout and access control.
 */

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    if (empty($_SESSION['uid'])) {
        return $user = null;
    }
    $stmt = db()->prepare('SELECT id, full_name, student_id, email, phone, role, created_at FROM users WHERE id = ?');
    $stmt->execute([(int)$_SESSION['uid']]);
    $user = $stmt->fetch() ?: null;
    if ($user === null) {
        unset($_SESSION['uid'], $_SESSION['role']);
    }
    return $user;
}

/** Only lets users with the given role see the page. Returns the user row. */
function require_role(string $role): array
{
    $user = current_user();
    if (!$user) {
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
    if ($user['role'] !== $role) {
        redirect(home_for($user));
    }
    return $user;
}

function home_for(array $user): string
{
    return $user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php';
}

function login_user(array $user): void
{
    session_regenerate_id(true); // prevents session fixation
    $_SESSION['uid']  = (int)$user['id'];
    $_SESSION['role'] = $user['role'];
    unset($_SESSION['login_fail'], $_SESSION['login_lock']);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function unread_notifications(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}
