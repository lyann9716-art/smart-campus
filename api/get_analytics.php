<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_method('GET');
$pdo = database();

try {
    $buildings = $pdo->query(
        "SELECT g.id_gedung, g.nama_gedung, g.fakultas,
                COUNT(r.id_laporan) AS total_laporan,
                COALESCE(SUM(r.status = 'Menunggu'), 0) AS menunggu,
                COALESCE(SUM(r.status = 'Diproses'), 0) AS diproses,
                COALESCE(SUM(r.status = 'Selesai'), 0) AS selesai
         FROM gedung g
         LEFT JOIN laporan_kerusakan r ON r.id_gedung = g.id_gedung
         GROUP BY g.id_gedung, g.nama_gedung, g.fakultas
         ORDER BY total_laporan DESC, g.nama_gedung"
    )->fetchAll();

    $facilityTotals = $pdo->query(
        "SELECT COUNT(*) AS total_fasilitas,
                COALESCE(SUM(kondisi = 'Baik'), 0) AS kondisi_baik,
                COALESCE(SUM(kondisi = 'Rusak'), 0) AS kondisi_rusak
         FROM fasilitas_aksesibel"
    )->fetch();

    $reportTotals = $pdo->query(
        "SELECT COUNT(*) AS total_laporan,
                COALESCE(SUM(status = 'Selesai'), 0) AS laporan_selesai,
                AVG(CASE WHEN status = 'Selesai'
                              AND completed_at IS NOT NULL
                              AND completed_at >= waktu_lapor
                    THEN TIMESTAMPDIFF(SECOND, waktu_lapor, completed_at)
                    ELSE NULL
                END) AS rata_rata_waktu_penyelesaian_detik
         FROM laporan_kerusakan"
    )->fetch();

    $reports = $pdo->query(
        'SELECT r.id_laporan, r.deskripsi, r.status, r.waktu_lapor,
                r.urgensi, r.jumlah_dukungan, r.foto_kerusakan, r.foto_perbaikan,
                r.completed_at, r.catatan_admin,
                f.id_fasilitas, f.jenis_fasilitas,
                g.id_gedung, g.nama_gedung
         FROM laporan_kerusakan r
         INNER JOIN fasilitas_aksesibel f ON f.id_fasilitas = r.id_fasilitas
         INNER JOIN gedung g ON g.id_gedung = r.id_gedung
         ORDER BY FIELD(r.status, \'Menunggu\', \'Diproses\', \'Selesai\'), r.waktu_lapor DESC'
    )->fetchAll();

    $priorityBuildings = $pdo->query(
        "SELECT g.id_gedung, g.nama_gedung, g.fakultas,
                COUNT(*) AS menunggu,
                SUM(CASE r.urgensi
                    WHEN 'Kritis' THEN 5
                    WHEN 'Sedang' THEN 3
                    ELSE 1
                END + r.jumlah_dukungan) AS priority_score
         FROM laporan_kerusakan r
         INNER JOIN gedung g ON g.id_gedung = r.id_gedung
         WHERE r.status = 'Menunggu'
         GROUP BY g.id_gedung, g.nama_gedung, g.fakultas
         ORDER BY priority_score DESC, menunggu DESC, g.nama_gedung"
    )->fetchAll();
    $priorityReports = $pdo->query(
        "SELECT r.id_laporan, r.deskripsi, r.urgensi, r.jumlah_dukungan,
                g.nama_gedung, f.jenis_fasilitas,
                CASE r.urgensi
                    WHEN 'Kritis' THEN 5
                    WHEN 'Sedang' THEN 3
                    ELSE 1
                END + r.jumlah_dukungan AS priority_score
         FROM laporan_kerusakan r
         INNER JOIN gedung g ON g.id_gedung = r.id_gedung
         INNER JOIN fasilitas_aksesibel f ON f.id_fasilitas = r.id_fasilitas
         WHERE r.status = 'Menunggu'
         ORDER BY priority_score DESC, FIELD(r.urgensi, 'Kritis', 'Sedang', 'Ringan'),
                  r.waktu_lapor ASC
         LIMIT 10"
    )->fetchAll();

    foreach ($buildings as &$building) {
        foreach (['total_laporan', 'menunggu', 'diproses', 'selesai'] as $key) {
            $building[$key] = (int) $building[$key];
        }
    }
    unset($building);

    foreach (['total_fasilitas', 'kondisi_baik', 'kondisi_rusak'] as $key) {
        $facilityTotals[$key] = (int) $facilityTotals[$key];
    }
    foreach (['total_laporan', 'laporan_selesai'] as $key) {
        $reportTotals[$key] = (int) $reportTotals[$key];
    }
    foreach ($priorityBuildings as &$building) {
        $building['menunggu'] = (int) $building['menunggu'];
        $building['priority_score'] = (int) $building['priority_score'];
    }
    unset($building);
    foreach ($priorityReports as &$report) {
        $report['jumlah_dukungan'] = (int) $report['jumlah_dukungan'];
        $report['priority_score'] = (int) $report['priority_score'];
    }
    unset($report);
    foreach ($reports as &$report) {
        $report['jumlah_dukungan'] = (int) $report['jumlah_dukungan'];
    }
    unset($report);

    json_response([
        'summary' => [
            'total_fasilitas' => $facilityTotals['total_fasilitas'],
            'kondisi_baik' => $facilityTotals['kondisi_baik'],
            'kondisi_rusak' => $facilityTotals['kondisi_rusak'],
            'persentase_baik' => $facilityTotals['total_fasilitas'] > 0
                ? round($facilityTotals['kondisi_baik'] * 100 / $facilityTotals['total_fasilitas'], 1)
                : 0,
            'persentase_rusak' => $facilityTotals['total_fasilitas'] > 0
                ? round($facilityTotals['kondisi_rusak'] * 100 / $facilityTotals['total_fasilitas'], 1)
                : 0,
            'total_laporan' => $reportTotals['total_laporan'],
            'laporan_selesai' => $reportTotals['laporan_selesai'],
            'rata_rata_waktu_penyelesaian_detik' => $reportTotals['rata_rata_waktu_penyelesaian_detik'] === null
                ? null
                : (float) $reportTotals['rata_rata_waktu_penyelesaian_detik'],
            'tingkat_penyelesaian' => $reportTotals['total_laporan'] > 0
                ? round($reportTotals['laporan_selesai'] * 100 / $reportTotals['total_laporan'], 1)
                : 0,
        ],
        'buildings' => $buildings,
        'priority_buildings' => $priorityBuildings,
        'priority_reports' => $priorityReports,
        'reports' => $reports,
    ]);
} catch (PDOException $exception) {
    report_database_error($exception);
}
