<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/photo_upload.php';
require_method('POST');
$pdo = database();
$clientIp = rate_limit_client_ip();
enforce_rate_limit($pdo, 'create-report-minute', $clientIp, 3, 60);
enforce_rate_limit($pdo, 'create-report-hour', $clientIp, 10, 3600);
$contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
$body = str_starts_with($contentType, 'multipart/form-data') ? $_POST : read_json_body();
$facilityId = trim((string) ($body['id_fasilitas'] ?? ''));
$description = trim((string) ($body['deskripsi'] ?? ''));
$urgency = trim((string) ($body['urgensi'] ?? 'Sedang'));

if ($facilityId === '' || strlen($facilityId) > 10) {
    json_response(['error' => 'Pilih fasilitas yang akan dilaporkan.'], 422);
}
if ($description === '' || mb_strlen($description) > 5000) {
    json_response(['error' => 'Deskripsi wajib diisi (maksimal 5.000 karakter).'], 422);
}
if (!in_array($urgency, ['Ringan', 'Sedang', 'Kritis'], true)) {
    json_response(['error' => 'Tingkat urgensi tidak valid.'], 422);
}

$photoPath = store_report_photo(
    $pdo,
    isset($_FILES['foto_kerusakan']) ? $_FILES['foto_kerusakan'] : null,
    'damage'
);

try {
    $pdo->beginTransaction();
    $reportId = 'R' . strtoupper(bin2hex(random_bytes(4)));

    $insert = $pdo->prepare(
        "INSERT INTO laporan_kerusakan
            (id_laporan, deskripsi, status, urgensi, foto_kerusakan, id_gedung, id_fasilitas, lokasi)
         SELECT :id_laporan, :deskripsi, 'Menunggu', :urgensi, :foto_kerusakan, f.id_gedung, f.id_fasilitas, f.lokasi
         FROM fasilitas_aksesibel f
         WHERE f.id_fasilitas = :id_fasilitas"
    );
    $insert->execute([
        'id_laporan' => $reportId,
        'deskripsi' => $description,
        'urgensi' => $urgency,
        'foto_kerusakan' => $photoPath,
        'id_fasilitas' => $facilityId,
    ]);
    if ($insert->rowCount() !== 1) {
        $pdo->rollBack();
        remove_report_photo($photoPath);
        json_response(['error' => 'Fasilitas tidak ditemukan.'], 404);
    }

    $initialLog = $pdo->prepare(
        "INSERT INTO report_logs (id_laporan, status_lama, status_baru)
         VALUES (:id_laporan, NULL, 'Menunggu')"
    );
    $initialLog->execute(['id_laporan' => $reportId]);

    $updateFacility = $pdo->prepare(
        "UPDATE fasilitas_aksesibel SET kondisi = 'Rusak' WHERE id_fasilitas = :id_fasilitas"
    );
    $updateFacility->execute(['id_fasilitas' => $facilityId]);
    $pdo->commit();

    json_response([
        'message' => 'Laporan kerusakan berhasil dikirim.',
        'report' => ['id_laporan' => $reportId, 'status' => 'Menunggu', 'urgensi' => $urgency],
    ], 201);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    remove_report_photo($photoPath);
    report_database_error($exception);
}
