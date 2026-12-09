<?php

declare(strict_types=1);

require_once __DIR__ . '/runtime.php';

$dbHost = smart_kampus_env('SMART_KAMPUS_DB_HOST', '127.0.0.1') ?? '127.0.0.1';
$dbPort = smart_kampus_env('SMART_KAMPUS_DB_PORT', '3306') ?? '3306';
$dbName = smart_kampus_env('SMART_KAMPUS_DB_NAME', 'smart_kampus_db') ?? 'smart_kampus_db';
$dbUser = smart_kampus_env('SMART_KAMPUS_DB_USER');
$dbPass = smart_kampus_env('SMART_KAMPUS_DB_PASS', '') ?? '';
if ($dbUser === null || ($dbUser === '' && smart_kampus_environment() !== 'local')) {
    throw new RuntimeException('SMART_KAMPUS_DB_USER must be configured.');
}
if (smart_kampus_environment() !== 'local' && $dbPass === '') {
    throw new RuntimeException('SMART_KAMPUS_DB_PASS must be configured in production.');
}

try {
    return new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName),
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Smart Kampus database connection failed: ' . $exception->getMessage());
    throw new RuntimeException('Koneksi basis data Smart Kampus gagal. Periksa konfigurasi database.', 0, $exception);
}
