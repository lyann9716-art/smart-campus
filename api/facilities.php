<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../admin_auth.php';

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, DELETE');
    json_response(['error' => 'Metode permintaan tidak diizinkan.'], 405);
}
require_admin_api();
$pdo = database();

function facility_input(array $body): array
{
    $name = request_string_field($body, 'jenis_fasilitas');
    $condition = request_string_field($body, 'kondisi');
    $buildingId = request_string_field($body, 'id_gedung');
    $latitude = $body['latitude'] ?? null;
    $longitude = $body['longitude'] ?? null;

    if ($name === null || $name === '' || mb_strlen($name, 'UTF-8') > 100) {
        json_response(['error' => 'Nama fasilitas wajib diisi dan maksimal 100 karakter.'], 422);
    }
    if ($condition === null || !in_array($condition, ['Baik', 'Rusak'], true)) {
        json_response(['error' => 'Kondisi fasilitas harus Baik atau Rusak.'], 422);
    }
    if ($buildingId === null || $buildingId === '' || strlen($buildingId) > 10) {
        json_response(['error' => 'Gedung yang dipilih tidak valid.'], 422);
    }
    if (!is_numeric($latitude) || !is_numeric($longitude)) {
        json_response(['error' => 'Latitude dan longitude harus berupa angka.'], 422);
    }
    $latitude = (float) $latitude;
    $longitude = (float) $longitude;
    if (!is_finite($latitude) || $latitude < -90 || $latitude > 90
        || !is_finite($longitude) || $longitude < -180 || $longitude > 180) {
        json_response(['error' => 'Koordinat harus berada dalam rentang WGS 84 yang valid.'], 422);
    }

    return [
        'jenis_fasilitas' => $name,
        'kondisi' => $condition,
        'id_gedung' => $buildingId,
        'latitude' => $latitude,
        'longitude' => $longitude,
    ];
}

try {
    if ($method === 'GET') {
        $buildings = $pdo->query(
            'SELECT id_gedung, nama_gedung, fakultas,
                    ST_Latitude(lokasi) AS latitude, ST_Longitude(lokasi) AS longitude
             FROM gedung ORDER BY nama_gedung'
        )->fetchAll();
        $facilities = $pdo->query(
            'SELECT f.id_fasilitas, f.jenis_fasilitas, f.kondisi, f.id_gedung,
                    g.nama_gedung, ST_Latitude(f.lokasi) AS latitude,
                    ST_Longitude(f.lokasi) AS longitude
             FROM fasilitas_aksesibel f
             INNER JOIN gedung g ON g.id_gedung = f.id_gedung
             ORDER BY g.nama_gedung, f.jenis_fasilitas, f.id_fasilitas'
        )->fetchAll();
        foreach ($buildings as &$row) {
            $row['latitude'] = (float) $row['latitude'];
            $row['longitude'] = (float) $row['longitude'];
        }
        unset($row);
        foreach ($facilities as &$row) {
            $row['latitude'] = (float) $row['latitude'];
            $row['longitude'] = (float) $row['longitude'];
        }
        unset($row);
        json_response(['buildings' => $buildings, 'facilities' => $facilities]);
    }

    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (!str_starts_with($contentType, 'application/json')) {
        json_response(['error' => 'Gunakan application/json untuk mengubah fasilitas.'], 415);
    }
    $body = read_json_body();
    if ($method === 'DELETE') {
        $facilityId = request_string_field($body, 'id_fasilitas');
        if ($facilityId === null || $facilityId === '' || strlen($facilityId) > 10) {
            json_response(['error' => 'ID fasilitas tidak valid.'], 422);
        }
        $delete = $pdo->prepare('DELETE FROM fasilitas_aksesibel WHERE id_fasilitas = :id_fasilitas');
        $delete->execute(['id_fasilitas' => $facilityId]);
        if ($delete->rowCount() === 0) {
            json_response(['error' => 'Fasilitas tidak ditemukan.'], 404);
        }
        json_response(['message' => 'Fasilitas berhasil dihapus.']);
    }

    $input = facility_input($body);
    $building = $pdo->prepare('SELECT 1 FROM gedung WHERE id_gedung = :id_gedung');
    $building->execute(['id_gedung' => $input['id_gedung']]);
    if ($building->fetchColumn() === false) {
        json_response(['error' => 'Gedung yang dipilih tidak ditemukan.'], 422);
    }

    if ($method === 'POST') {
        $facilityId = '';
        $exists = $pdo->prepare('SELECT 1 FROM fasilitas_aksesibel WHERE id_fasilitas = :id_fasilitas');
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $candidate = 'F' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 9));
            $exists->execute(['id_fasilitas' => $candidate]);
            if ($exists->fetchColumn() === false) {
                $facilityId = $candidate;
                break;
            }
        }
        if ($facilityId === '') {
            json_response(['error' => 'ID fasilitas baru tidak dapat dibuat. Coba lagi.'], 503);
        }
        $insert = $pdo->prepare(
            'INSERT INTO fasilitas_aksesibel
                (id_fasilitas, jenis_fasilitas, kondisi, id_gedung, lokasi)
             VALUES
                (:id_fasilitas, :jenis_fasilitas, :kondisi, :id_gedung,
                 ST_SRID(POINT(:longitude, :latitude), 4326))'
        );
        $insert->execute($input + ['id_fasilitas' => $facilityId]);
        json_response(['message' => 'Fasilitas berhasil ditambahkan.', 'id_fasilitas' => $facilityId], 201);
    }

    $facilityId = request_string_field($body, 'id_fasilitas');
    if ($facilityId === null || $facilityId === '' || strlen($facilityId) > 10) {
        json_response(['error' => 'ID fasilitas tidak valid.'], 422);
    }
    $exists = $pdo->prepare('SELECT 1 FROM fasilitas_aksesibel WHERE id_fasilitas = :id_fasilitas');
    $exists->execute(['id_fasilitas' => $facilityId]);
    if ($exists->fetchColumn() === false) {
        json_response(['error' => 'Fasilitas tidak ditemukan.'], 404);
    }
    $update = $pdo->prepare(
        'UPDATE fasilitas_aksesibel
         SET jenis_fasilitas = :jenis_fasilitas,
             kondisi = :kondisi,
             id_gedung = :id_gedung,
             lokasi = ST_SRID(POINT(:longitude, :latitude), 4326)
         WHERE id_fasilitas = :id_fasilitas'
    );
    $update->execute($input + ['id_fasilitas' => $facilityId]);
    json_response(['message' => 'Fasilitas berhasil diperbarui.', 'id_fasilitas' => $facilityId]);
} catch (PDOException $exception) {
    if ($method === 'DELETE' && $exception->getCode() === '23000') {
        json_response(['error' => 'Fasilitas tidak dapat dihapus karena sudah digunakan oleh laporan.'], 409);
    }
    report_database_error($exception);
}
