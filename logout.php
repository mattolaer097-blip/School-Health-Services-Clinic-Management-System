<?php
declare(strict_types=1);

require_once __DIR__ . '/app/config.php';

if (current_user()) {
    try {
        log_activity('Logout', 'Signed out of the system');
    } catch (Throwable) {
        // Ignore logging errors during sign-out so the session still terminates cleanly.
    }
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $p['path'] ?: '/',
        'domain' => $p['domain'] ?? '',
        'secure' => (bool)($p['secure'] ?? false),
        'httponly' => (bool)($p['httponly'] ?? true),
        'samesite' => $p['samesite'] ?? 'Lax',
    ]);
}

session_destroy();
redirect('login.php');