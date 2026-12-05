<?php
declare(strict_types=1);

/* Start the session for every page that includes this file. */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ------------------------------------------------------------------------
 * Database settings.
 * Change DB_USER / DB_PASS here if your local MySQL uses different login.
 * XAMPP defaults: user "root", empty password.
 * ---------------------------------------------------------------------- */
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'alumni_system_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/* Base path, used by url() so links work when the app lives in a subfolder. */
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/alumni_system/index.php'));
if ($scriptDir === '' || $scriptDir === '.' || $scriptDir === '/') {
    $scriptDir = '/alumni_system';
}
define('BASE_PATH', rtrim($scriptDir, '/'));

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $exception) {
    http_response_code(500);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Database error</title>'
        . '<style>body{font-family:Arial,sans-serif;max-width:700px;margin:80px auto;padding:24px;color:#222}'
        . 'code{background:#f3f4f6;padding:2px 6px;border-radius:4px}</style></head><body>'
        . '<h1>Database connection failed</h1>'
        . '<p>Import <code>database.sql</code> into phpMyAdmin, then check the settings in '
        . '<code>config/db.php</code>.</p>'
        . '<p><strong>Details:</strong> ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
        . '</body></html>';
    exit;
}

/** Return the shared PDO connection. */
function db(): PDO
{
    global $pdo;
    return $pdo;
}

/** Escape output before printing it into HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build a URL inside this application. */
function url(string $path = ''): string
{
    return BASE_PATH . '/' . ltrim($path, '/');
}

/** Redirect to a page inside this application. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Store a one-time flash message. */
function set_flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

/** Fetch and clear all flash messages. */
function take_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($messages) ? $messages : [];
}

/** Remember submitted form values after a validation error. */
function set_old(array $values): void
{
    $_SESSION['old'] = $values;
}

/** Fetch and clear remembered form values. */
function take_old(): array
{
    $values = $_SESSION['old'] ?? [];
    unset($_SESSION['old']);
    return is_array($values) ? $values : [];
}

/** Create (or return) the CSRF token for the current session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

/** Print a hidden CSRF field for forms. */
function csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Validate a submitted CSRF token. Use on every state-changing request. */
function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    return is_string($token) && hash_equals(csrf_token(), $token);
}

/** Rebuild a safe query string using only known filter keys. */
function filter_query(array $allowedKeys): string
{
    $parts = [];
    foreach ($allowedKeys as $key) {
        if (isset($_GET[$key]) && is_string($_GET[$key]) && $_GET[$key] !== '') {
            $parts[$key] = $_GET[$key];
        }
    }
    return $parts ? http_build_query($parts) : '';
}

/** Read a trimmed string from the query string. */
function get_query(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** Format a date safely for display. */
function format_date(?string $date, string $format = 'M j, Y'): string
{
    if (empty($date)) {
        return '—';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date($format, $timestamp) : $date;
}

/** Avatar initials used when no profile photo has been uploaded. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = $parts[0] ?? '';
    $last = count($parts) > 1 ? $parts[count($parts) - 1] : '';
    return e(mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1)));
}
