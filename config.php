<?php
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'school_clinic_db';
const DB_USER = 'root';
const DB_PASS = '';
const SESSION_IDLE_LIMIT = 1800; // 30 minutes

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

if (!empty($_SESSION['user'])) {
    if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > SESSION_IDLE_LIMIT) {
        $_SESSION = [];
        session_regenerate_id(true);
        redirect('login.php');
    }
    $_SESSION['last_activity'] = time();
}

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function e(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($f) ? $f : null;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sent = $_POST['csrf'] ?? '';
        $token = $_SESSION['csrf'] ?? '';
        if (!is_string($sent) || !is_string($token) || $token === '' || !hash_equals($token, $sent)) {
            http_response_code(403);
            exit('Invalid request token. Refresh the page and try again.');
        }
    }
}

function current_user(): ?array {
    $u = $_SESSION['user'] ?? null;
    return is_array($u) ? $u : null;
}

function require_login(): void {
    if (!current_user()) {
        redirect('login.php');
    }
}

function require_role(array $roles): void {
    require_login();
    $role = current_user()['role'] ?? '';
    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        exit('403 - You do not have permission to access this page.');
    }
}

function log_activity(string $action, string $details): void {
    $u = current_user();
    $st = db()->prepare('INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)');
    $st->execute([
        $u['id'] ?? null,
        mb_substr($action, 0, 80),
        mb_substr($details, 0, 255),
    ]);
}

function can_manage_all(): bool {
    return in_array(current_user()['role'] ?? '', ['Super Admin', 'Admin'], true);
}

function can_manage_visit(array $visit): bool {
    $u = current_user();
    if (!$u) {
        return false;
    }
    return can_manage_all() || (int)($visit['created_by'] ?? 0) === (int)($u['id'] ?? 0);
}