<?php

declare(strict_types=1);

require_once __DIR__ . '/config/runtime.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = is_https_request();
    $scriptDirectory = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
    $sessionPath = preg_replace('~/api$~', '', $scriptDirectory) ?: '/';
    if ($sessionPath[0] !== '/') {
        $sessionPath = '/' . $sessionPath;
    }

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_trans_sid', '0');
    session_name('SMARTKAMPUSSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $sessionPath,
        'secure' => $isHttps === true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function is_admin_authenticated(): bool
{
    return isset($_SESSION['admin_id'], $_SESSION['admin_username'])
        && is_int($_SESSION['admin_id'])
        && $_SESSION['admin_id'] > 0
        && is_string($_SESSION['admin_username'])
        && $_SESSION['admin_username'] !== '';
}

function admin_csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
        || !preg_match('/^[a-f0-9]{64}$/', $_SESSION['csrf_token'])
    ) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function is_valid_admin_csrf_token(string $token): bool
{
    return isset($_SESSION['csrf_token'])
        && $token !== ''
        && hash_equals($_SESSION['csrf_token'], $token);
}

function destroy_admin_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $cookie = session_get_cookie_params();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $deleted = setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'] ?? 'Lax',
        ]);
        if (!$deleted) {
            throw new RuntimeException('Admin session cookie could not be cleared.');
        }
    }
    if (!session_destroy()) {
        throw new RuntimeException('Admin session could not be destroyed.');
    }
}
