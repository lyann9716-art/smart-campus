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
                ST_Latitude(f.lokasi) AS latitude, ST_Longitude(f.lokasi) AS longitude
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
    }
    unset($facility);

    json_response(['buildings' => $buildings, 'facilities' => $facilities]);
} catch (PDOException $exception) {
    report_database_error($exception);
}
