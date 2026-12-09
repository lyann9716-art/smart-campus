<?php

declare(strict_types=1);

function load_smart_kampus_environment(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $environmentFile = dirname(__DIR__) . '/.env';
    if (!is_file($environmentFile) || !is_readable($environmentFile)) {
        return;
    }

    $lines = file($environmentFile, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        error_log('Smart Kampus could not read the environment file.');
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (str_starts_with($line, 'export ')) {
            $line = substr($line, 7);
        }
        if (!preg_match('/^([A-Z][A-Z0-9_]*)\s*=\s*(.*)$/', $line, $matches)) {
            continue;
        }

        $name = $matches[1];
        if (getenv($name) !== false) {
            continue;
        }
        $value = trim($matches[2]);
        if (strlen($value) >= 2
            && (($value[0] === '"' && $value[strlen($value) - 1] === '"')
                || ($value[0] === "'" && $value[strlen($value) - 1] === "'"))
        ) {
            $value = substr($value, 1, -1);
        } else {
            $value = preg_replace('/\s+#.*$/', '', $value) ?? $value;
        }
        putenv($name . '=' . $value);
        $_ENV[$name] = $value;
    }
}

function smart_kampus_env(string $name, ?string $default = null): ?string
{
    load_smart_kampus_environment();
    $value = getenv($name);

    return $value === false ? $default : $value;
}

function smart_kampus_environment(): string
{
    return strtolower(
        smart_kampus_env('APP_ENV', smart_kampus_env('SMART_KAMPUS_ENV', 'production')) ?? 'production'
    );
}

function smart_kampus_debug_enabled(): bool
{
    return in_array(smart_kampus_environment(), ['local', 'development', 'test'], true)
        && smart_kampus_env('SMART_KAMPUS_DEBUG', '0') === '1';
}

function smart_kampus_env_flag(string $value, bool $default = false): bool
{
    $value = strtolower(trim($value));
    if (in_array($value, ['1', 'true', 'yes', 'on'], true)) {
        return true;
    }
    if (in_array($value, ['0', 'false', 'no', 'off'], true)) {
        return false;
    }

    return $default;
}

function smart_kampus_trust_proxy_enabled(): bool
{
    $configured = smart_kampus_env('TRUST_PROXY', smart_kampus_env('SMART_KAMPUS_TRUST_PROXY', 'false'));

    return smart_kampus_env_flag($configured ?? 'false');
}

function is_https_request(): bool
{
    $https = strtolower(trim((string) ($_SERVER['HTTPS'] ?? '')));
    if (in_array($https, ['on', '1', 'true'], true) || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }

    if (!smart_kampus_trust_proxy_enabled()) {
        return false;
    }

    $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''), 2)[0]));

    return $forwardedProto === 'https';
}

function is_localhost_request(): bool
{
    $hostHeader = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
    $host = parse_url('http://' . $hostHeader, PHP_URL_HOST);
    if (!is_string($host) || !in_array(strtolower(trim($host, '[]')), ['localhost', '127.0.0.1', '::1'], true)) {
        return false;
    }

    $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $packedAddress = filter_var($remoteAddress, FILTER_VALIDATE_IP) !== false
        ? inet_pton($remoteAddress)
        : false;
    $isLoopbackAddress = $packedAddress !== false
        && (
            $packedAddress === inet_pton('::1')
            || (strlen($packedAddress) === 4 && ord($packedAddress[0]) === 127)
        );

    return $isLoopbackAddress;
}

function admin_https_enforced(): bool
{
    if (!in_array(smart_kampus_environment(), ['local', 'development', 'dev', 'test'], true)
        || !is_localhost_request()
    ) {
        return true;
    }

    $httpsRequirement = smart_kampus_env(
        'REQUIRE_HTTPS',
        smart_kampus_env('SMART_KAMPUS_REQUIRE_HTTPS', 'false')
    );
    $localRequirement = smart_kampus_env('REQUIRE_HTTPS_LOCAL', 'false');

    return smart_kampus_env_flag($httpsRequirement ?? 'false')
        || smart_kampus_env_flag($localRequirement ?? 'false');
}

function normalize_http_origin(string $origin): ?string
{
    $parts = parse_url($origin);
    if (!is_array($parts)
        || !isset($parts['scheme'], $parts['host'])
        || array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parts)) !== []
        || (isset($parts['path']) && !in_array($parts['path'], ['', '/'], true))
    ) {
        return null;
    }

    $scheme = strtolower((string) $parts['scheme']);
    $host = strtolower(rtrim((string) $parts['host'], '.'));
    $port = isset($parts['port']) ? (int) $parts['port'] : null;
    if (!in_array($scheme, ['http', 'https'], true)
        || $host === ''
        || ($port !== null && ($port < 1 || $port > 65535))
    ) {
        return null;
    }
    if (($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443)) {
        $port = null;
    }

    return $scheme . '://' . $host . ($port === null ? '' : ':' . $port);
}

function smart_kampus_allowed_origins(): array
{
    $configured = explode(',', smart_kampus_env('SMART_KAMPUS_ALLOWED_ORIGINS', '') ?? '');
    $origins = [];
    foreach ($configured as $origin) {
        $normalized = normalize_http_origin(trim($origin));
        if ($normalized !== null
            && (!admin_https_enforced() || str_starts_with($normalized, 'https://'))
        ) {
            $origins[] = $normalized;
        }
    }

    return array_values(array_unique($origins));
}

function request_origin_is_allowed(): bool
{
    $originHeader = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    $origin = normalize_http_origin($originHeader);
    if ($origin === null) {
        return false;
    }

    $scheme = is_https_request() ? 'https' : 'http';
    $host = normalize_http_origin($scheme . '://' . (string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host !== null && hash_equals($host, $origin)) {
        return true;
    }

    return in_array($origin, smart_kampus_allowed_origins(), true);
}

function configure_smart_kampus_runtime(): void
{
    static $configured = false;
    if ($configured) {
        return;
    }
    $configured = true;

    error_reporting(E_ALL);
    ini_set('display_errors', smart_kampus_debug_enabled() ? '1' : '0');
    ini_set('display_startup_errors', smart_kampus_debug_enabled() ? '1' : '0');
    ini_set('log_errors', '1');
    ini_set('zend.exception_ignore_args', '1');
}

load_smart_kampus_environment();
configure_smart_kampus_runtime();
