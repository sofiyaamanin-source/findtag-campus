<?php
/**
 * Shared helper functions.
 */

/* ---------------------------------------------------------------
 * Constants: categories and statuses
 * ------------------------------------------------------------- */

const ITEM_CATEGORIES = [
    'Water Bottle'           => 'cup-straw',
    'Electronics'            => 'laptop',
    'Bag / Backpack'         => 'backpack',
    'Wallet / Purse'         => 'wallet2',
    'Keys'                   => 'key',
    'Student ID / Cards'     => 'person-badge',
    'Books & Stationery'     => 'book',
    'Clothing & Accessories' => 'handbag',
    'Umbrella'               => 'umbrella',
    'Other'                  => 'box',
];

// status => [label, colour, icon]
const ITEM_STATUSES = [
    'active'   => ['Protected',                 'success', 'shield-check'],
    'lost'     => ['Marked as lost',            'danger',  'exclamation-octagon'],
    'found'    => ['Found – awaiting drop-off', 'warning', 'search'],
    'at_point' => ['Ready for collection',      'info',    'box-seam'],
];

const REPORT_STATUSES = [
    'pending'   => ['Awaiting drop-off',    'warning',   'hourglass-split'],
    'deposited' => ['Ready for collection', 'info',      'box-seam'],
    'collected' => ['Collected',            'success',   'check2-circle'],
    'cancelled' => ['Cancelled',            'secondary', 'x-circle'],
];

// Characters used in codes: no 0/O or 1/I/L, so codes are easy to read aloud.
const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

/* ---------------------------------------------------------------
 * Output & URLs
 * ------------------------------------------------------------- */

/** Escape text for safe HTML output. */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Web path of the app folder, e.g. "/findtag-campus" (auto-detected). */
function base_path(): string
{
    static $path = null;
    if ($path !== null) {
        return $path;
    }
    $docRoot = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $appRoot = str_replace('\\', '/', (string)realpath(APP_ROOT));
    $path = '';
    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $path = substr($appRoot, strlen($docRoot));
    }
    $path = '/' . trim($path, '/');
    if ($path === '/') {
        $path = '';
    }
    return $path;
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/** Full URL including host – used inside QR codes. */
function absolute_url(string $path = ''): string
{
    if (BASE_URL !== '') {
        return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
    }
    // Also detects https when the app is reached through a tunnel or proxy (e.g. Cloudflare).
    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
           || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
           || str_contains((string)($_SERVER['HTTP_CF_VISITOR'] ?? ''), 'https');
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) {
        $host = 'localhost';
    }
    return ($https ? 'https' : 'http') . '://' . $host . url($path);
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function redirect_self(): void
{
    header('Location: ' . ($_SERVER['REQUEST_URI'] ?? url()));
    exit;
}

function fmt_dt(?string $datetime, bool $withTime = true): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    return $withTime ? date('d M Y, g:i A', $ts) : date('d M Y', $ts);
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff / 60) . ' min ago';
    if ($diff < 86400)  return floor($diff / 3600) . ' h ago';
    if ($diff < 604800) return floor($diff / 86400) . ' d ago';
    return fmt_dt($datetime, false);
}

function category_icon(string $category): string
{
    return ITEM_CATEGORIES[$category] ?? 'box';
}

function status_badge(string $status, string $type = 'item'): string
{
    $map = $type === 'report' ? REPORT_STATUSES : ITEM_STATUSES;
    [$label, $colour, $icon] = $map[$status] ?? [ucfirst($status), 'secondary', 'circle'];
    return '<span class="badge-status badge-' . $colour . '"><i class="bi bi-' . $icon . '"></i>' . e($label) . '</span>';
}

/* ---------------------------------------------------------------
 * Flash messages
 * ------------------------------------------------------------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function render_flashes(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $icons = ['success' => 'check-circle-fill', 'danger' => 'exclamation-triangle-fill',
              'warning' => 'exclamation-circle-fill', 'info' => 'info-circle-fill'];
    $html = '';
    foreach ($_SESSION['flash'] as $f) {
        $icon = $icons[$f['type']] ?? 'info-circle-fill';
        $html .= '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show ft-alert" role="alert">'
               . '<i class="bi bi-' . $icon . ' me-2"></i>' . e($f['message'])
               . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/* ---------------------------------------------------------------
 * CSRF protection
 * ------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Stops the request if the form's CSRF token is missing or wrong. */
function require_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        flash('danger', 'Your session has expired. Please try again.');
        redirect_self();
    }
}

/* ---------------------------------------------------------------
 * Input helpers
 * ------------------------------------------------------------- */

/** Trimmed string from $_POST (never an array). */
function post(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function str_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);
}

/* ---------------------------------------------------------------
 * Secure random codes
 * ------------------------------------------------------------- */

function random_code(int $length): string
{
    $max = strlen(CODE_ALPHABET) - 1;
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= CODE_ALPHABET[random_int(0, $max)];
    }
    return $out;
}

/** Unique tag code printed under each QR, e.g. FT7K2M9QXPRA (31^10 combinations). */
function generate_tag_code(): string
{
    $stmt = db()->prepare('SELECT 1 FROM items WHERE tag_code = ?');
    do {
        $code = 'FT' . random_code(10);
        $stmt->execute([$code]);
    } while ($stmt->fetchColumn());
    return $code;
}

/**
 * Private collection reference code, e.g. FTC-8KQ4-ZM2T-7HWX.
 * 12 random characters from a 31-character alphabet ≈ 7.9 × 10^17 possibilities,
 * generated with a cryptographically secure random generator.
 */
function generate_reference_code(): string
{
    $stmt = db()->prepare('SELECT 1 FROM found_reports WHERE reference_code = ?');
    do {
        $raw  = random_code(12);
        $code = 'FTC-' . substr($raw, 0, 4) . '-' . substr($raw, 4, 4) . '-' . substr($raw, 8, 4);
        $stmt->execute([$code]);
    } while ($stmt->fetchColumn());
    return $code;
}

/** Turns "ftc 8kq4zm2t7hwx" into "FTC-8KQ4-ZM2T-7HWX" so staff can type it loosely. */
function normalize_reference_code(string $input): string
{
    $clean = preg_replace('/[^A-Z0-9]/', '', strtoupper($input));
    if (str_starts_with($clean, 'FTC')) {
        $clean = substr($clean, 3);
    }
    if (strlen($clean) !== 12) {
        return '';
    }
    return 'FTC-' . substr($clean, 0, 4) . '-' . substr($clean, 4, 4) . '-' . substr($clean, 8, 4);
}

function normalize_tag_code(string $input): string
{
    return preg_replace('/[^A-Z0-9]/', '', strtoupper($input));
}

/* ---------------------------------------------------------------
 * Notifications & status history
 * ------------------------------------------------------------- */

function notify(int $userId, string $title, string $message, ?string $link = null): void
{
    $stmt = db()->prepare('INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $title, $message, $link]);
}

function log_status(int $itemId, string $status, string $note, ?int $changedBy = null): void
{
    $stmt = db()->prepare('INSERT INTO item_status_history (item_id, status, note, changed_by) VALUES (?, ?, ?, ?)');
    $stmt->execute([$itemId, $status, $note, $changedBy]);
}

/* ---------------------------------------------------------------
 * Photo upload (finder reports)
 * ------------------------------------------------------------- */

/**
 * Validates and stores an uploaded image.
 * Returns the relative path, or null if no file was sent.
 * Sets $error when the file is invalid.
 */
function handle_photo_upload(?array $file, ?string &$error): ?string
{
    $error = null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        $error = 'The photo could not be uploaded. Please try a smaller image.';
        return null;
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        $error = 'The photo must be smaller than ' . (UPLOAD_MAX_BYTES / 1024 / 1024) . ' MB.';
        return null;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null || @getimagesize($file['tmp_name']) === false) {
        $error = 'Only JPG, PNG or WEBP images are allowed.';
        return null;
    }

    $dir = APP_ROOT . '/uploads/found';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    // Random file name: cannot be guessed and never uses the uploader's name.
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        $error = 'The photo could not be saved on the server.';
        return null;
    }
    return 'uploads/found/' . $name;
}
