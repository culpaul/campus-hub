<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');
require __DIR__ . '/ui.php';
require __DIR__ . '/mailer.php';
require __DIR__ . '/verification.php';

if (PHP_SAPI !== 'cli') { // the reminder script has no browser session
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    echo 'Something went wrong. Check that MySQL is running and app/config.php is correct.';
});

/** Shared database connection. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/config.php';
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        if (str_starts_with($c['dsn'], 'mysql:')) {
            // Count matched rows, so saving a form with no changes still counts.
            $options[constant(class_exists('Pdo\\Mysql') ? 'Pdo\\Mysql::ATTR_FOUND_ROWS' : 'PDO::MYSQL_ATTR_FOUND_ROWS')] = true;
        }
        $pdo = new PDO($c['dsn'], $c['user'], $c['pass'], $options);
        if (str_starts_with($c['dsn'], 'sqlite:')) {
            $pdo->exec('PRAGMA foreign_keys = ON'); // SQLite is used only by the tests
        }
    }
    return $pdo;
}

/** Prepare and run a query. All user input goes through $params. */
function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    foreach (array_values($params) as $i => $value) {
        $stmt->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->execute();
    return $stmt;
}

/** Escape text before printing it in HTML (prevents XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Read a form or URL value as a trimmed string. */
function input(array $source, string $key): string
{
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : '';
}

function redirect(string $page): never
{
    header("Location: $page");
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = [$message, $type];
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

/** Call at the top of every page that changes data. */
function require_post_with_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], input($_POST, 'csrf'))) {
        http_response_code(403);
        exit('Invalid or expired form. Go back, refresh and try again.');
    }
}

/** The logged-in user, re-read from the database on each request. */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $row = query('SELECT id, full_name, email, role, email_verified_at FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch();
    return $row ?: null;
}

/** A logged-in user who has also confirmed their email. */
function require_login(): array
{
    $user = current_user() ?? redirect('login');
    if (!$user['email_verified_at']) {
        redirect('verify');
    }
    return $user;
}

/** Unfinished activities that are overdue or inside their reminder period. */
function activity_alerts(int $userId): array
{
    $now = date('Y-m-d H:i:s');
    $rows = query(
        'SELECT due_at FROM activities WHERE user_id = ? AND completed_at IS NULL AND remind_at <= ?',
        [$userId, $now]
    )->fetchAll(PDO::FETCH_COLUMN);
    $overdue = count(array_filter($rows, fn ($due) => $due <= $now));
    return ['overdue' => $overdue, 'soon' => count($rows) - $overdue];
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Admins only.');
    }
    return $user;
}

function log_in(int $userId): void
{
    session_regenerate_id(true); // prevents session fixation
    $_SESSION = ['user_id' => $userId];
}

function page_header(string $title, string $layout = 'page'): void
{
    $user = current_user();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    require __DIR__ . '/header.php';
}

function page_footer(): void
{
    echo '</div></main><script src="app.js?v=4"></script></body></html>';
}
