<?php

declare(strict_types=1);

function store_report_photo(PDO $pdo, ?array $file, string $kind): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $clientIp = rate_limit_client_ip();
    enforce_rate_limit($pdo, 'photo-upload-minute', $clientIp, 5, 60);
    enforce_rate_limit($pdo, 'photo-upload-hour', $clientIp, 20, 3600);

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        json_response(['error' => 'Foto gagal diunggah. Pastikan ukuran maksimal 2 MB.'], 422);
    }

    $temporaryPath = (string) ($file['tmp_name'] ?? '');
    if (!is_uploaded_file($temporaryPath) || !is_file($temporaryPath)) {
        json_response(['error' => 'Berkas foto tidak valid.'], 422);
    }

    $fileSize = filesize($temporaryPath);
    if ($fileSize === false || $fileSize < 1 || $fileSize > 2 * 1024 * 1024) {
        json_response(['error' => 'Foto harus berukuran maksimal 2 MB.'], 422);
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($fileInfo, $temporaryPath);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mimeType])) {
        json_response(['error' => 'Format foto harus JPG, PNG, atau WebP.'], 422);
    }

    $uploadDirectory = __DIR__ . '/../uploads/laporan';
    if (!is_dir($uploadDirectory) && !@mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
        json_response(['error' => 'Direktori penyimpanan foto tidak dapat dibuat.'], 500);
    }
    if (!is_writable($uploadDirectory)) {
        json_response(['error' => 'Direktori penyimpanan foto tidak dapat ditulisi.'], 500);
    }

    $filename = $kind . '-' . bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    if (!@move_uploaded_file($temporaryPath, $uploadDirectory . '/' . $filename)) {
        json_response(['error' => 'Foto tidak dapat disimpan.'], 500);
    }

    return 'uploads/laporan/' . $filename;
}

function remove_report_photo(?string $relativePath): void
{
    if ($relativePath === null
        || !preg_match('~^uploads/laporan/(?:damage|repair)-[a-f0-9]{32}\.(?:jpg|png|webp)$~', $relativePath)
    ) {
        return;
    }

    $absolutePath = __DIR__ . '/../' . $relativePath;
    if (is_file($absolutePath)) {
        unlink($absolutePath);
    }
}
