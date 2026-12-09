<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/photo_upload.php';
require_method('POST');
require_admin_api();
$pdo = database();
$clientIp = rate_limit_client_ip();
$adminIdentity = (string) $_SESSION['admin_id'] . "\0" . $clientIp;
enforce_rate_limit($pdo, 'update-status-minute', $adminIdentity, 15, 60);
enforce_rate_limit($pdo, 'update-status-hour', $adminIdentity, 60, 3600);
$contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
if (str_starts_with($contentType, 'multipart/form-data')) {
    $body = $_POST;
} elseif (str_starts_with($contentType, 'application/json')) {
    $body = read_json_body();
} else {
    json_response(['error' => 'Gunakan multipart/form-data atau application/json.'], 415);
}
$reportId = request_string_field($body, 'id_laporan');
$newStatus = request_string_field($body, 'status');
$adminNote = array_key_exists('catatan_admin', $body)
    ? request_string_field($body, 'catatan_admin')
    : '';

if ($reportId === null || $reportId === '' || strlen($reportId) > 10) {
    json_response(['error' => 'ID laporan tidak valid.'], 422);
}
if ($newStatus === null || !in_array($newStatus, ['Menunggu', 'Diproses', 'Selesai'], true)) {
    json_response(['error' => 'Status laporan tidak valid.'], 422);
}
if ($adminNote === null || mb_strlen($adminNote, 'UTF-8') > 500) {
    json_response(['error' => 'Catatan admin maksimal 500 karakter.'], 422);
}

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
            $pdo,
            isset($_FILES['foto_perbaikan']) ? $_FILES['foto_perbaikan'] : null,
            'repair'
        );
        $updateReport = $pdo->prepare(
            'UPDATE laporan_kerusakan
             SET status = :status,
                 foto_perbaikan = :foto_perbaikan,
                 completed_at = CURRENT_TIMESTAMP,
                 catatan_admin = COALESCE(NULLIF(:catatan_admin, \'\'), catatan_admin)
             WHERE id_laporan = :id_laporan'
        );
        $updateReport->execute([
            'status' => $newStatus,
            'foto_perbaikan' => $repairPhotoPath,
            'catatan_admin' => $adminNote,
            'id_laporan' => $reportId,
        ]);
    } else {
        $updateReport = $pdo->prepare(
            'UPDATE laporan_kerusakan
             SET status = :status,
                 catatan_admin = COALESCE(NULLIF(:catatan_admin, \'\'), catatan_admin)
             WHERE id_laporan = :id_laporan'
        );
        $updateReport->execute([
            'status' => $newStatus,
            'catatan_admin' => $adminNote,
            'id_laporan' => $reportId,
        ]);
    }

    $log = $pdo->prepare(
        'INSERT INTO report_logs
            (id_laporan, status_lama, status_baru, catatan_admin, id_admin)
         VALUES (:id_laporan, :status_lama, :status_baru, NULLIF(:catatan_admin, \'\'), :id_admin)'
    );
    $log->execute([
        'id_laporan' => $reportId,
        'status_lama' => $report['status'],
        'status_baru' => $newStatus,
        'catatan_admin' => $adminNote,
        'id_admin' => (int) $_SESSION['admin_id'],
    ]);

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
        'catatan_admin' => $adminNote,
    ]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    remove_report_photo($repairPhotoPath);
    report_database_error($exception);
}
