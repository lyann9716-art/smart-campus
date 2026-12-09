<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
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
    if (admin_https_enforced() && !is_https_request()) {
        json_response(['error' => 'Endpoint admin hanya tersedia melalui HTTPS.'], 403);
    }

    if (!is_admin_authenticated()) {
        json_response(['error' => 'Silakan masuk sebagai admin terlebih dahulu.'], 401);
    }

    $csrfToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_valid_admin_csrf_token($csrfToken)) {
        json_response(['error' => 'Token keamanan tidak valid. Muat ulang halaman admin dan coba lagi.'], 403);
    }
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

function report_database_error(PDOException $exception): never
{
    error_log('Smart Kampus database query failed: ' . $exception->getMessage());
    json_response(['error' => 'Terjadi kesalahan saat mengakses basis data.'], 500);
}
