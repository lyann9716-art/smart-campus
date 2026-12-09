<?php

declare(strict_types=1);

function admin_https_enforced(): bool
{
    return getenv('SMART_KAMPUS_REQUIRE_HTTPS') === '1';
}

function is_https_request(): bool
{
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
    $scheme = strtolower((string) ($_SERVER['REQUEST_SCHEME'] ?? ''));

    return ($https !== '' && $https !== 'off' && $https !== '0') || $scheme === 'https';
}

if (session_status() !== PHP_SESSION_ACTIVE) {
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
        'secure' => is_https_request(),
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
    if (!isset($_SESSION['csrf_token'])) {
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
