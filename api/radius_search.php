<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_method('GET');
$pdo = database();
enforce_rate_limit($pdo, 'radius-search-minute', rate_limit_client_ip(), 30, 60);

$rawBuildingId = $_GET['id_gedung'] ?? 'G01';
$rawRadius = $_GET['radius'] ?? '50';
$buildingId = is_scalar($rawBuildingId) ? trim((string) $rawBuildingId) : '';
$radius = is_scalar($rawRadius)
    ? filter_var((string) $rawRadius, FILTER_VALIDATE_FLOAT)
    : false;
if ($buildingId === '' || strlen($buildingId) > 10
    || $radius === false || !is_finite((float) $radius)
    || $radius < 10 || $radius > 5000) {
    json_response(['error' => 'Pilih gedung dan radius antara 10 hingga 5.000 meter.'], 400);
}
$radius = (float) $radius;

try {
    $buildingStatement = $pdo->prepare(
        'SELECT id_gedung, nama_gedung, fakultas,
                ST_Latitude(lokasi) AS latitude, ST_Longitude(lokasi) AS longitude
         FROM gedung
         WHERE id_gedung = :id_gedung'
    );
    $buildingStatement->execute(['id_gedung' => $buildingId]);
    $building = $buildingStatement->fetch();
    if ($building === false) {
        json_response(['error' => 'Gedung tidak ditemukan.'], 404);
    }

    $facilityStatement = $pdo->prepare(
        'SELECT f.id_fasilitas, f.jenis_fasilitas, f.kondisi, f.id_gedung,
                g.nama_gedung,
                ST_Latitude(f.lokasi) AS latitude, ST_Longitude(f.lokasi) AS longitude,
                ST_Distance_Sphere(f.lokasi, g0.lokasi) AS distance_meters
         FROM fasilitas_aksesibel f
         INNER JOIN gedung g ON g.id_gedung = f.id_gedung
         CROSS JOIN gedung g0
         WHERE g0.id_gedung = :id_gedung
           AND ST_Distance_Sphere(f.lokasi, g0.lokasi) <= :radius
         ORDER BY distance_meters, f.jenis_fasilitas'
    );
    $facilityStatement->execute(['id_gedung' => $buildingId, 'radius' => $radius]);
    $facilities = $facilityStatement->fetchAll();

    $building['latitude'] = (float) $building['latitude'];
    $building['longitude'] = (float) $building['longitude'];
    foreach ($facilities as &$facility) {
        $facility['latitude'] = (float) $facility['latitude'];
        $facility['longitude'] = (float) $facility['longitude'];
        $facility['distance_meters'] = (float) $facility['distance_meters'];
    }
    unset($facility);

    json_response([
        'building' => $building,
        'radius_meters' => (float) $radius,
        'facilities' => $facilities,
    ]);
} catch (PDOException $exception) {
    report_database_error($exception);
}
