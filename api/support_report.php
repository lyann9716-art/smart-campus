<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_method('POST');
$body = read_json_body();
$reportId = trim((string) ($body['id_laporan'] ?? ''));
$browserToken = trim((string) ($body['token_browser'] ?? ''));

if ($reportId === '' || strlen($reportId) > 10) {
    json_response(['error' => 'ID laporan tidak valid.'], 422);
}
if (!preg_match('/^[a-f0-9]{64}$/', $browserToken)) {
    json_response(['error' => 'Token browser tidak valid. Muat ulang halaman dan coba lagi.'], 422);
}

$pdo = database();

try {
    $report = $pdo->prepare('SELECT id_laporan FROM laporan_kerusakan WHERE id_laporan = :id_laporan');
    $report->execute(['id_laporan' => $reportId]);
    if ($report->fetchColumn() === false) {
        json_response(['error' => 'Laporan tidak ditemukan.'], 404);
    }

    $pdo->beginTransaction();
    $support = $pdo->prepare(
        'INSERT INTO dukungan_laporan (id_laporan, token_browser_hash)
         VALUES (:id_laporan, :token_browser_hash)'
    );
    $support->execute([
        'id_laporan' => $reportId,
        'token_browser_hash' => hash('sha256', $browserToken),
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
        json_response(['error' => 'Browser ini sudah mendukung laporan tersebut.'], 409);
    }
    report_database_error($exception);
}
