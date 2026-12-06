<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/photo_upload.php';
require_method('POST');
require_admin_api();
$contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
$body = str_starts_with($contentType, 'multipart/form-data') ? $_POST : read_json_body();
$reportId = trim((string) ($body['id_laporan'] ?? ''));
$newStatus = trim((string) ($body['status'] ?? ''));

if ($reportId === '' || strlen($reportId) > 10) {
    json_response(['error' => 'ID laporan tidak valid.'], 422);
}
if (!in_array($newStatus, ['Menunggu', 'Diproses', 'Selesai'], true)) {
    json_response(['error' => 'Status laporan tidak valid.'], 422);
}

$pdo = database();
$repairPhotoPath = null;

try {
    $pdo->beginTransaction();
    $select = $pdo->prepare(
        'SELECT status, id_fasilitas
         FROM laporan_kerusakan
         WHERE id_laporan = :id_laporan
         FOR UPDATE'
    );
    $select->execute(['id_laporan' => $reportId]);
    $report = $select->fetch();
    if ($report === false) {
        $pdo->rollBack();
        json_response(['error' => 'Laporan tidak ditemukan.'], 404);
    }

    $nextStatuses = ['Menunggu' => 'Diproses', 'Diproses' => 'Selesai'];
    if (($nextStatuses[$report['status']] ?? null) !== $newStatus) {
        $pdo->rollBack();
        json_response(['error' => 'Status hanya dapat dilanjutkan dari Menunggu ke Diproses, lalu ke Selesai.'], 422);
    }

    if ($newStatus === 'Selesai') {
        $repairPhotoPath = store_report_photo(
            isset($_FILES['foto_perbaikan']) ? $_FILES['foto_perbaikan'] : null,
            'repair'
        );
        $updateReport = $pdo->prepare(
            'UPDATE laporan_kerusakan
             SET status = :status, foto_perbaikan = :foto_perbaikan
             WHERE id_laporan = :id_laporan'
        );
        $updateReport->execute([
            'status' => $newStatus,
            'foto_perbaikan' => $repairPhotoPath,
            'id_laporan' => $reportId,
        ]);
    } else {
        $updateReport = $pdo->prepare(
            'UPDATE laporan_kerusakan SET status = :status WHERE id_laporan = :id_laporan'
        );
        $updateReport->execute(['status' => $newStatus, 'id_laporan' => $reportId]);
    }

    if ($newStatus === 'Selesai') {
        $openReports = $pdo->prepare(
            "SELECT COUNT(*)
             FROM laporan_kerusakan
             WHERE id_fasilitas = :id_fasilitas
               AND status IN ('Menunggu', 'Diproses')"
        );
        $openReports->execute(['id_fasilitas' => $report['id_fasilitas']]);
        $hasOpenReports = (int) $openReports->fetchColumn() > 0;
        $condition = $hasOpenReports ? 'Rusak' : 'Baik';
    } else {
        $condition = 'Rusak';
    }

    $updateFacility = $pdo->prepare(
        'UPDATE fasilitas_aksesibel SET kondisi = :kondisi WHERE id_fasilitas = :id_fasilitas'
    );
    $updateFacility->execute([
        'kondisi' => $condition,
        'id_fasilitas' => $report['id_fasilitas'],
    ]);
    $pdo->commit();

    json_response([
        'message' => 'Status laporan berhasil diperbarui.',
        'status' => $newStatus,
        'foto_perbaikan' => $repairPhotoPath,
    ]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    remove_report_photo($repairPhotoPath);
    report_database_error($exception);
}
