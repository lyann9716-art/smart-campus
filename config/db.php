<?php

declare(strict_types=1);

$dbHost = getenv('SMART_KAMPUS_DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('SMART_KAMPUS_DB_PORT') ?: '3306';
$dbName = getenv('SMART_KAMPUS_DB_NAME') ?: 'smart_kampus_db';
$dbUser = getenv('SMART_KAMPUS_DB_USER') ?: 'root';
$dbPass = getenv('SMART_KAMPUS_DB_PASS') ?: '';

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
