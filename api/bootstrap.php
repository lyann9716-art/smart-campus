<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/runtime.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/rate_limit.php';

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

if (admin_https_enforced() && !is_https_request()) {
    json_response(['error' => 'API hanya tersedia melalui HTTPS.'], 403);
}

function database(): PDO
{
    try {
        $connection = require __DIR__ . '/../config/db.php';
        if (!$connection instanceof PDO) {
            throw new RuntimeException('Konfigurasi koneksi basis data tidak valid.');
        }

        return $connection;
    } catch (RuntimeException $exception) {
        error_log('Smart Kampus database unavailable: ' . $exception->getMessage());
        json_response(['error' => $exception->getMessage()], 503);
    }
}

function require_method(string $method): void
{
    $actualMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($actualMethod !== strtoupper($method)) {
        header('Allow: ' . strtoupper($method));
        json_response(['error' => 'Metode permintaan tidak diizinkan.'], 405);
    }
}

function require_admin_api(): void
{
    require_once __DIR__ . '/../admin_auth.php';
    if (!is_admin_authenticated()) {
        json_response(['error' => 'Silakan masuk sebagai admin terlebih dahulu.'], 401);
    }

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET'
        && !request_origin_is_allowed()
    ) {
        json_response(['error' => 'Asal permintaan tidak diizinkan.'], 403);
    }

    $csrfToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_valid_admin_csrf_token($csrfToken)) {
        json_response(['error' => 'Token keamanan tidak valid. Muat ulang halaman admin dan coba lagi.'], 403);
    }
}

function require_public_write(): void
{
    require_once __DIR__ . '/../admin_auth.php';
    if (!request_origin_is_allowed()) {
        json_response(['error' => 'Asal permintaan tidak diizinkan.'], 403);
    }

    $csrfToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_valid_admin_csrf_token($csrfToken)) {
        json_response(['error' => 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.'], 403);
    }
}

function configure_api_cors(): void
{
    $originHeader = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    $origin = normalize_http_origin($originHeader);
    $scheme = is_https_request() ? 'https' : 'http';
    $currentOrigin = normalize_http_origin($scheme . '://' . (string) ($_SERVER['HTTP_HOST'] ?? ''));
    $allowed = $origin !== null && request_origin_is_allowed();
    $isCrossOrigin = $allowed && $origin !== $currentOrigin;

    if ($isCrossOrigin) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin', false);
    }

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'OPTIONS') {
        return;
    }
    if (!$allowed) {
        json_response(['error' => 'Asal CORS tidak diizinkan.'], 403);
    }

    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    header('Access-Control-Max-Age: 600');
    http_response_code(204);
    exit;
}

function enforce_rate_limit(
    PDO $pdo,
    string $scope,
    string $identity,
    int $limit,
    int $windowSeconds
): void {
    try {
        $retryAfter = consume_rate_limit($pdo, $scope, $identity, $limit, $windowSeconds);
    } catch (PDOException $exception) {
        report_database_error($exception);
    }

    if ($retryAfter > 0) {
        header('Retry-After: ' . $retryAfter);
        json_response([
            'error' => 'Terlalu banyak permintaan. Silakan coba lagi setelah batas waktu berakhir.',
            'retry_after' => $retryAfter,
        ], 429);
    }
}

function read_json_body(): array
{
    $rawBody = file_get_contents('php://input');
    $body = json_decode($rawBody === false ? '' : $rawBody, true);
    if (!is_array($body)) {
        json_response(['error' => 'Body permintaan harus berupa JSON yang valid.'], 400);
    }

    return $body;
}

function request_string_field(array $input, string $field): ?string
{
    $value = $input[$field] ?? null;

    return is_string($value) ? trim($value) : null;
}

function report_database_error(PDOException $exception): never
{
    error_log('Smart Kampus database query failed: ' . $exception->getMessage());
    json_response(['error' => 'Terjadi kesalahan saat mengakses basis data.'], 500);
}

configure_api_cors();
