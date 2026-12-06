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
                COALESCE(SUM(status = 'Selesai'), 0) AS laporan_selesai
         FROM laporan_kerusakan"
    )->fetch();

    $reports = $pdo->query(
        'SELECT r.id_laporan, r.deskripsi, r.status, r.waktu_lapor,
                f.id_fasilitas, f.jenis_fasilitas,
                g.id_gedung, g.nama_gedung
         FROM laporan_kerusakan r
         INNER JOIN fasilitas_aksesibel f ON f.id_fasilitas = r.id_fasilitas
         INNER JOIN gedung g ON g.id_gedung = r.id_gedung
         ORDER BY FIELD(r.status, \'Menunggu\', \'Diproses\', \'Selesai\'), r.waktu_lapor DESC'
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

    $pendingBuildings = array_values(array_filter(
        $buildings,
        static fn (array $building): bool => $building['menunggu'] > 0
    ));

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
            'tingkat_penyelesaian' => $reportTotals['total_laporan'] > 0
                ? round($reportTotals['laporan_selesai'] * 100 / $reportTotals['total_laporan'], 1)
                : 0,
        ],
        'buildings' => $buildings,
        'priority_buildings' => $pendingBuildings,
        'reports' => $reports,
    ]);
} catch (PDOException $exception) {
    report_database_error($exception);
}
