<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_method('GET');

$reportId = request_string_field($_GET, 'id_laporan');
if ($reportId === null || $reportId === '' || strlen($reportId) > 10) {
    json_response(['error' => 'ID laporan tidak valid.'], 422);
}

$pdo = database();
try {
    $statement = $pdo->prepare(
        'SELECT r.id_laporan, r.deskripsi, r.status, r.waktu_lapor, r.completed_at,
                r.urgensi, r.jumlah_dukungan, r.catatan_admin,
                r.foto_kerusakan, r.foto_perbaikan,
                f.jenis_fasilitas, f.kondisi, g.nama_gedung
         FROM laporan_kerusakan r
         INNER JOIN fasilitas_aksesibel f ON f.id_fasilitas = r.id_fasilitas
         INNER JOIN gedung g ON g.id_gedung = r.id_gedung
         WHERE r.id_laporan = :id_laporan'
    );
    $statement->execute(['id_laporan' => $reportId]);
    $report = $statement->fetch();
    if ($report === false) {
        json_response(['error' => 'Laporan tidak ditemukan.'], 404);
    }

    $history = $pdo->prepare(
        'SELECT log.status_lama, log.status_baru, log.catatan_admin,
                log.waktu_perubahan, admin.username AS nama_admin
         FROM report_logs log
         LEFT JOIN admins admin ON admin.id_admin = log.id_admin
         WHERE log.id_laporan = :id_laporan
         ORDER BY log.waktu_perubahan, log.id_log'
    );
    $history->execute(['id_laporan' => $reportId]);
    $report['jumlah_dukungan'] = (int) $report['jumlah_dukungan'];
    json_response(['report' => $report, 'timeline' => $history->fetchAll()]);
} catch (PDOException $exception) {
    report_database_error($exception);
}
