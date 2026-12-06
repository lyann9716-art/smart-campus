<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_method('POST');
$body = read_json_body();
$facilityId = trim((string) ($body['id_fasilitas'] ?? ''));
$description = trim((string) ($body['deskripsi'] ?? ''));

if ($facilityId === '' || strlen($facilityId) > 10) {
    json_response(['error' => 'Pilih fasilitas yang akan dilaporkan.'], 422);
}
if ($description === '' || mb_strlen($description) > 5000) {
    json_response(['error' => 'Deskripsi wajib diisi (maksimal 5.000 karakter).'], 422);
}

$pdo = database();

try {
    $pdo->beginTransaction();
    $reportId = 'R' . strtoupper(bin2hex(random_bytes(4)));

    $insert = $pdo->prepare(
        "INSERT INTO laporan_kerusakan
            (id_laporan, deskripsi, status, id_gedung, id_fasilitas, lokasi)
         SELECT :id_laporan, :deskripsi, 'Menunggu', f.id_gedung, f.id_fasilitas, f.lokasi
         FROM fasilitas_aksesibel f
         WHERE f.id_fasilitas = :id_fasilitas"
    );
    $insert->execute([
        'id_laporan' => $reportId,
        'deskripsi' => $description,
        'id_fasilitas' => $facilityId,
    ]);
    if ($insert->rowCount() !== 1) {
        $pdo->rollBack();
        json_response(['error' => 'Fasilitas tidak ditemukan.'], 404);
    }

    $updateFacility = $pdo->prepare(
        "UPDATE fasilitas_aksesibel SET kondisi = 'Rusak' WHERE id_fasilitas = :id_fasilitas"
    );
    $updateFacility->execute(['id_fasilitas' => $facilityId]);
    $pdo->commit();

    json_response([
        'message' => 'Laporan kerusakan berhasil dikirim.',
        'report' => ['id_laporan' => $reportId, 'status' => 'Menunggu'],
    ], 201);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    report_database_error($exception);
}
