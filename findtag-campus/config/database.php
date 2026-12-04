<?php
/**
 * Database connection (PDO + MySQL).
 * Call db() anywhere to get the shared connection.
 */

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            $detail = APP_DEBUG ? htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') : '';
            echo '<!doctype html><html><head><meta charset="utf-8"><title>Database error</title></head>'
               . '<body style="font-family:system-ui,sans-serif;background:#F4F7FB;padding:48px;color:#0B1F3A">'
               . '<div style="max-width:560px;margin:auto;background:#fff;border-radius:16px;padding:32px;box-shadow:0 8px 30px rgba(11,31,58,.08)">'
               . '<h2 style="margin-top:0">Cannot connect to the database</h2>'
               . '<p>Make sure <strong>MySQL is started</strong> in the XAMPP Control Panel and that you imported '
               . '<code>database/findtag_campus.sql</code> in phpMyAdmin.</p>'
               . ($detail ? '<p style="color:#b42318;font-size:14px"><code>' . $detail . '</code></p>' : '')
               . '</div></body></html>';
            exit;
        }
        install_tables_if_missing($pdo);
    }

    return $pdo;
}


/**
 * First run on a fresh online database (e.g. Railway): create the tables and
 * sample data from database/findtag_tables_only.sql. Does nothing once the
 * "users" table exists, so it never touches existing data.
 */
function install_tables_if_missing(PDO $pdo): void
{
    if ($pdo->query("SHOW TABLES LIKE 'users'")->fetch()) {
        return;
    }
    $sql = (string)file_get_contents(APP_ROOT . '/database/findtag_tables_only.sql');
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (preg_split('/;\s*(\r?\n|$)/', $sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
}
