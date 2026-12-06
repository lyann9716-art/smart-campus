<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_method('GET');
$pdo = database();

try {
    $buildings = $pdo->query(
        'SELECT id_gedung, nama_gedung, fakultas,
                ST_Latitude(lokasi) AS latitude, ST_Longitude(lokasi) AS longitude
         FROM gedung
         ORDER BY nama_gedung'
    )->fetchAll();

    $facilities = $pdo->query(
        'SELECT f.id_fasilitas, f.jenis_fasilitas, f.kondisi, f.id_gedung,
                g.nama_gedung, g.fakultas,
                ST_Latitude(f.lokasi) AS latitude, ST_Longitude(f.lokasi) AS longitude,
                (SELECT r.urgensi
                 FROM laporan_kerusakan r
                 WHERE r.id_fasilitas = f.id_fasilitas
                   AND r.status IN (\'Menunggu\', \'Diproses\')
                 ORDER BY FIELD(r.urgensi, \'Kritis\', \'Sedang\', \'Ringan\'),
                          r.jumlah_dukungan DESC
                 LIMIT 1) AS urgensi,
                (SELECT COALESCE(SUM(r.jumlah_dukungan), 0)
                 FROM laporan_kerusakan r
                 WHERE r.id_fasilitas = f.id_fasilitas
                   AND r.status IN (\'Menunggu\', \'Diproses\')) AS jumlah_dukungan
         FROM fasilitas_aksesibel f
         INNER JOIN gedung g ON g.id_gedung = f.id_gedung
         ORDER BY g.nama_gedung, f.jenis_fasilitas'
    )->fetchAll();

    foreach ($buildings as &$building) {
        $building['latitude'] = (float) $building['latitude'];
        $building['longitude'] = (float) $building['longitude'];
    }
    unset($building);

    foreach ($facilities as &$facility) {
        $facility['latitude'] = (float) $facility['latitude'];
        $facility['longitude'] = (float) $facility['longitude'];
        $facility['jumlah_dukungan'] = (int) $facility['jumlah_dukungan'];
    }
    unset($facility);

    json_response(['buildings' => $buildings, 'facilities' => $facilities]);
} catch (PDOException $exception) {
    report_database_error($exception);
}
