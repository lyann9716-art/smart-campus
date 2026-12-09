<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_method('POST');
$contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
if (!str_starts_with($contentType, 'application/json')) {
    json_response(['error' => 'Gunakan application/json untuk mengirim dukungan.'], 415);
}
require_public_write();
$body = read_json_body();
$reportId = request_string_field($body, 'id_laporan');
$browserToken = request_string_field($body, 'token_browser');

if ($reportId === null || $reportId === '' || strlen($reportId) > 10) {
    json_response(['error' => 'ID laporan tidak valid.'], 422);
}
if ($browserToken === null || !preg_match('/^[a-f0-9]{64}$/', $browserToken)) {
    json_response(['error' => 'Token browser tidak valid. Muat ulang halaman dan coba lagi.'], 422);
}

$pdo = database();
$clientIp = rate_limit_client_ip();
$sessionHash = hash('sha256', session_id());
$ipHash = filter_var($clientIp, FILTER_VALIDATE_IP) ? hash('sha256', $clientIp) : null;
enforce_rate_limit($pdo, 'support-ip-minute', $clientIp, 30, 60);
enforce_rate_limit($pdo, 'support-ip-hour', $clientIp, 120, 3600);
enforce_rate_limit($pdo, 'support-session-minute', $sessionHash, 10, 60);

try {
    $pdo->beginTransaction();
    $report = $pdo->prepare(
        'SELECT status
         FROM laporan_kerusakan
         WHERE id_laporan = :id_laporan
         FOR UPDATE'
    );
    $report->execute(['id_laporan' => $reportId]);
    $reportData = $report->fetch();
    if ($reportData === false) {
        $pdo->rollBack();
        json_response(['error' => 'Laporan tidak ditemukan.'], 404);
    }
    if ($reportData['status'] !== 'Menunggu') {
        $pdo->rollBack();
        $message = $reportData['status'] === 'Diproses'
            ? 'Laporan sedang diproses; dukungan hanya tersedia untuk laporan yang menunggu.'
            : 'Dukungan untuk laporan yang sudah selesai telah ditutup.';
        json_response(['error' => $message, 'code' => 'support_closed'], 409);
    }

    $browserTokenHash = hash('sha256', $browserToken);
    $duplicate = $pdo->prepare(
        'SELECT 1
         FROM dukungan_laporan
         WHERE id_laporan = :id_laporan
           AND (
               token_browser_hash = :token_browser_hash
               OR session_hash = :session_hash
               OR ip_hash = :ip_hash
           )
         LIMIT 1'
    );
    $duplicate->execute([
        'id_laporan' => $reportId,
        'token_browser_hash' => $browserTokenHash,
        'session_hash' => $sessionHash,
        'ip_hash' => $ipHash,
    ]);
    if ($duplicate->fetchColumn() !== false) {
        $pdo->rollBack();
        json_response([
            'error' => 'Anda sudah mendukung laporan ini.',
            'code' => 'already_supported',
        ], 409);
    }

    $support = $pdo->prepare(
        'INSERT INTO dukungan_laporan (id_laporan, token_browser_hash, session_hash, ip_hash)
         VALUES (:id_laporan, :token_browser_hash, :session_hash, :ip_hash)'
    );
    $support->execute([
        'id_laporan' => $reportId,
        'token_browser_hash' => $browserTokenHash,
        'session_hash' => $sessionHash,
        'ip_hash' => $ipHash,
    ]);
    $update = $pdo->prepare(
        'UPDATE laporan_kerusakan
         SET jumlah_dukungan = jumlah_dukungan + 1
         WHERE id_laporan = :id_laporan'
    );
    $update->execute(['id_laporan' => $reportId]);
    $pdo->commit();

    $count = $pdo->prepare('SELECT jumlah_dukungan FROM laporan_kerusakan WHERE id_laporan = :id_laporan');
    $count->execute(['id_laporan' => $reportId]);
    json_response(['message' => 'Dukungan berhasil dikirim.', 'jumlah_dukungan' => (int) $count->fetchColumn()]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (($exception->errorInfo[1] ?? null) === 1062) {
        json_response([
            'error' => 'Anda sudah mendukung laporan ini.',
            'code' => 'already_supported',
        ], 409);
    }
    report_database_error($exception);
}
