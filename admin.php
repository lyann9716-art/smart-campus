<?php

declare(strict_types=1);

require_once __DIR__ . '/config/runtime.php';
if (admin_https_enforced() && !is_https_request()) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Akses admin hanya tersedia melalui HTTPS.');
}

require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/config/rate_limit.php';
header('Cache-Control: no-store');

$loginError = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrfInput = $_POST['_csrf'] ?? '';
    if (!request_origin_is_allowed()) {
        http_response_code(403);
        $loginError = 'Asal permintaan tidak diizinkan.';
    } elseif (!is_valid_admin_csrf_token(is_string($csrfInput) ? $csrfInput : '')) {
        http_response_code(403);
        $loginError = 'Sesi tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif (($_POST['action'] ?? '') === 'login') {
        $usernameInput = $_POST['username'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        $username = is_string($usernameInput) ? trim($usernameInput) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        if ($username === '' || strlen($username) > 64 || strlen($password) > 4096) {
            $loginError = 'Nama pengguna atau kata sandi tidak sesuai.';
        } else {
            try {
                $pdo = require __DIR__ . '/config/db.php';
                $clientIp = rate_limit_client_ip();
                $accountRetryAfter = consume_rate_limit(
                    $pdo,
                    'admin-login-account',
                    $clientIp . "\0" . strtolower($username),
                    5,
                    60
                );
                $ipRetryAfter = consume_rate_limit($pdo, 'admin-login-ip', $clientIp, 20, 60);
                $retryAfter = max($accountRetryAfter, $ipRetryAfter);

                if ($retryAfter > 0) {
                    http_response_code(429);
                    header('Retry-After: ' . $retryAfter);
                    $loginError = "Terlalu banyak percobaan masuk. Coba lagi dalam {$retryAfter} detik.";
                } else {
                    $statement = $pdo->prepare(
                        'SELECT id_admin, username, password_hash FROM admins WHERE username = :username'
                    );
                    $statement->execute(['username' => $username]);
                    $admin = $statement->fetch();
                    if ($admin !== false && password_verify($password, $admin['password_hash'])) {
                        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                            $rehash = $pdo->prepare(
                                'UPDATE admins SET password_hash = :password_hash WHERE id_admin = :id_admin'
                            );
                            $rehash->execute([
                                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                                'id_admin' => (int) $admin['id_admin'],
                            ]);
                        }
                        if (!session_regenerate_id(true)) {
                            throw new RuntimeException('Admin session ID rotation failed.');
                        }
                        $_SESSION['admin_id'] = (int) $admin['id_admin'];
                        $_SESSION['admin_username'] = $admin['username'];
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                        header('Location: admin.php');
                        exit;
                    }
                    $loginError = 'Nama pengguna atau kata sandi tidak sesuai.';
                }
            } catch (PDOException | RuntimeException $exception) {
                error_log('Smart Kampus admin login failed: ' . $exception->getMessage());
                $loginError = 'Layanan admin tidak dapat diakses. Periksa koneksi basis data.';
            }
        }
    } elseif (($_POST['action'] ?? '') === 'logout' && is_admin_authenticated()) {
        destroy_admin_session();
        header('Location: admin.php');
        exit;
    } else {
        $loginError = 'Permintaan admin tidak valid.';
    }
}

$csrfToken = htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8');
$escapedLoginError = htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F6F8FB">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/img/ubb-favicon-32.png?v=3">
    <link rel="shortcut icon" type="image/png" href="assets/img/ubb-favicon-32.png?v=3">
    <link rel="apple-touch-icon" href="assets/img/ubb-apple-touch-icon.png?v=3">
    <?php if (is_admin_authenticated()): ?>
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <?php endif; ?>
    <title>Admin | Smart Kampus UBB</title>
    <script src="https://cdn.tailwindcss.com/3.4.17" integrity="sha384-igm5BeiBt36UU4gqwWS7imYmelpTsZlQ45FZf+XBn9MuJbn4nQr7yx1yFydocC/K" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="assets/accessibility.css?v=4">
    <?php if (is_admin_authenticated()): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha384-sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H" crossorigin="anonymous">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body>
<div class="shell">
    <header class="mb-8 flex flex-wrap items-center justify-between gap-5">
        <div class="flex items-center gap-3">
            <img class="brand-logo" src="assets/img/logo-smart-kampus-ubb.png" alt="" aria-hidden="true">
            <div>
                <div class="brand text-lg font-extrabold tracking-tight">Smart Kampus</div>
                <div class="muted text-xs">Panel pengelola · Universitas Bangka Belitung</div>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-3">
            <div class="accessibility-toolbar" aria-label="Pengaturan aksesibilitas">
                <button type="button" data-accessibility-contrast aria-pressed="false">Kontras tinggi</button>
                <button type="button" data-text-scale="90" aria-label="Perkecil teks" aria-pressed="false">A-</button>
                <button type="button" data-text-scale="100" aria-label="Ukuran teks normal" aria-pressed="true">A</button>
                <button type="button" data-text-scale="125" aria-label="Perbesar teks" aria-pressed="false">A+</button>
                <span class="sr-only" data-accessibility-status aria-live="polite"></span>
            </div>
            <a href="index.php" class="soft-btn no-underline">Kembali ke halaman publik</a>
        </div>
    </header>

    <?php if (!is_admin_authenticated()): ?>
    <main class="mx-auto max-w-md">
        <section class="card p-6 sm:p-8">
            <div class="mb-5">
                <div class="brand-text text-xs font-bold uppercase tracking-widest">Akses terbatas</div>
                <h1 class="mt-2 text-2xl font-extrabold">Masuk sebagai admin</h1>
                <p class="muted mt-2 text-sm">Gunakan akun pengelola untuk memperbarui status laporan.</p>
            </div>
            <?php if ($loginError !== ''): ?>
            <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert"><?= $escapedLoginError ?></div>
            <?php endif; ?>
            <form method="post" class="space-y-4">
                <input type="hidden" name="_csrf" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="login">
                <label class="block text-sm font-semibold text-slate-600">Nama pengguna
                    <input class="form-control mt-1.5" name="username" autocomplete="username" required>
                </label>
                <label class="block text-sm font-semibold text-slate-600">Kata sandi
                    <input class="form-control mt-1.5" type="password" name="password" autocomplete="current-password" required>
                </label>
                <button class="primary-btn w-full" type="submit">Masuk</button>
            </form>
        </section>
    </main>
    <?php else: ?>
    <main>
        <section class="no-print mb-5 flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="text-xs font-bold uppercase tracking-widest text-slate-400">Manajemen laporan</div>
                <h1 class="mt-1 text-3xl font-extrabold">Laporan kerusakan</h1>
                <p class="muted mt-2 text-sm">Masuk sebagai <?= htmlspecialchars((string) $_SESSION['admin_username'], ENT_QUOTES, 'UTF-8') ?>. Status hanya dapat dilanjutkan dari Menunggu → Diproses → Selesai.</p>
            </div>
            <form method="post">
                <input type="hidden" name="_csrf" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="logout">
                <button class="soft-btn" type="submit">Keluar</button>
            </form>
        </section>

        <nav class="no-print mb-5 flex flex-wrap gap-2" role="tablist" aria-label="Manajemen kampus">
            <button type="button" class="primary-btn" id="reports-tab" role="tab" aria-selected="true" aria-controls="report-section" data-admin-tab="reports">Manajemen laporan</button>
            <button type="button" class="soft-btn" id="facilities-tab" role="tab" aria-selected="false" aria-controls="facility-section" data-admin-tab="facilities">Manajemen fasilitas</button>
        </nav>

        <section id="report-section" role="tabpanel" aria-labelledby="reports-tab">
            <h1 class="print-title hidden mb-4 text-2xl font-bold">Rekapitulasi Pemeliharaan Kampus · Smart Kampus UBB</h1>
            <article id="average-time-card" class="card mb-4 flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
                <div><div class="text-xs font-bold uppercase tracking-widest text-slate-400">Kinerja penyelesaian</div><h2 class="mt-1 text-lg font-bold">Rata-rata waktu penyelesaian</h2><p class="muted mt-1 text-xs">Dihitung dari laporan yang memiliki waktu selesai tercatat.</p></div>
                <strong id="average-resolution-time" class="brand-text text-2xl">Memuat…</strong>
            </article>
            <article id="admin-building-recap" class="card mb-4 p-4 sm:p-5">
                <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                    <div><div class="text-xs font-bold uppercase tracking-widest text-slate-400">Rekapitulasi</div><h2 class="mt-1 text-lg font-bold">Laporan per gedung</h2></div>
                    <div class="no-print flex flex-wrap gap-2">
                        <button id="export-recap-csv" class="soft-btn" type="button">Export Rekap CSV</button>
                        <button id="print-building-recap" class="soft-btn" type="button">Cetak / PDF</button>
                    </div>
                </div>
                <div class="table-scroll">
                    <table id="building-recap-table" style="min-width:600px">
                        <thead><tr><th>Gedung / Fakultas</th><th>Total laporan</th><th>Menunggu</th><th>Diproses</th><th>Selesai</th></tr></thead>
                        <tbody id="admin-building-recap-table"><tr><td colspan="5" class="text-center text-slate-400">Memuat rekapitulasi…</td></tr></tbody>
                    </table>
                </div>
            </article>
            <section class="card p-4 sm:p-5">
                <div class="no-print mb-4 flex flex-wrap items-end gap-3">
                    <label class="min-w-[220px] flex-1 text-xs font-semibold text-slate-600">Cari laporan
                        <input id="report-search" class="form-control mt-1.5 text-sm" type="search" placeholder="Kode, gedung, atau deskripsi…">
                    </label>
                    <label class="w-full sm:w-56 text-xs font-semibold text-slate-600">Filter status
                        <select id="status-filter" class="form-control mt-1.5 text-sm">
                            <option value="">Semua status</option>
                            <option>Menunggu</option>
                            <option>Diproses</option>
                            <option>Selesai</option>
                        </select>
                    </label>
                    <button id="export-csv" class="soft-btn" type="button">Export Laporan CSV</button>
                    <button id="print-reports" class="soft-btn" type="button">Cetak / PDF</button>
                </div>
                <div class="table-scroll">
                    <table id="reports-export-table">
                        <colgroup>
                            <col style="width:23%"><col style="width:18%"><col style="width:14%">
                            <col style="width:13%"><col style="width:8%"><col style="width:11%"><col style="width:13%">
                        </colgroup>
                        <thead><tr><th>Laporan</th><th>Gedung / fasilitas</th><th>Prioritas</th><th>Waktu</th><th>Foto</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody id="reports-table"><tr><td colspan="7" class="text-center text-slate-400">Memuat laporan…</td></tr></tbody>
                    </table>
                </div>
            </section>
        </section>

        <section id="facility-section" class="hidden" role="tabpanel" aria-labelledby="facilities-tab">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div><div class="text-xs font-bold uppercase tracking-widest text-slate-400">Data geospasial</div><h2 class="mt-1 text-2xl font-extrabold">Manajemen fasilitas</h2><p class="muted mt-1 text-sm">Kelola kondisi dan posisi fasilitas kampus pada koordinat WGS 84.</p></div>
                <button id="add-facility" class="primary-btn no-print" type="button">Tambah fasilitas</button>
            </div>
            <div class="card p-4 sm:p-5">
                <div class="table-scroll">
                    <table style="min-width:800px">
                        <colgroup><col style="width:10%"><col style="width:23%"><col style="width:20%"><col style="width:12%"><col style="width:20%"><col style="width:15%"></colgroup>
                        <thead><tr><th>ID</th><th>Fasilitas</th><th>Gedung</th><th>Kondisi</th><th>Koordinat</th><th>Aksi</th></tr></thead>
                        <tbody id="facilities-table"><tr><td colspan="6" class="text-center text-slate-400">Memuat fasilitas…</td></tr></tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <dialog id="status-dialog">
        <form id="status-form" class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div><div class="brand-text text-xs font-bold uppercase tracking-widest">Pembaruan laporan</div><h2 id="status-dialog-title" class="mt-1 text-xl font-bold">Perbarui status</h2></div>
                <button class="soft-btn" type="button" data-close-dialog="status-dialog" aria-label="Tutup">Tutup</button>
            </div>
            <p id="status-dialog-description" class="muted mt-2 text-sm">Catatan opsional akan terlihat oleh publik pada detail laporan.</p>
            <label class="mt-4 block text-sm font-semibold text-slate-600">Catatan admin (opsional)
                <textarea class="form-control mt-1.5" name="catatan_admin" maxlength="500" rows="3" placeholder="Contoh: Suku cadang sedang dipesan."></textarea>
            </label>
            <label id="status-photo-field" class="mt-4 hidden text-sm font-semibold text-slate-600">Foto perbaikan (opsional)
                <input class="form-control mt-1.5" type="file" name="foto_perbaikan" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
                <span class="muted mt-1 block text-xs">JPG, PNG, atau WebP · maksimal 2 MB</span>
            </label>
            <input type="hidden" name="id_laporan">
            <input type="hidden" name="status">
            <div class="mt-5 flex justify-end gap-2">
                <button class="soft-btn" type="button" data-close-dialog="status-dialog">Batal</button>
                <button id="status-submit" class="primary-btn" type="submit">Simpan pembaruan</button>
            </div>
        </form>
    </dialog>

    <dialog id="details-dialog" role="dialog" aria-modal="true" aria-labelledby="detail-title">
        <div class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div><div class="brand-text text-xs font-bold uppercase tracking-widest">Detail laporan</div><h2 id="detail-title" class="mt-1 text-xl font-bold" tabindex="-1">Laporan</h2></div>
                <div class="flex gap-2">
                    <button id="detail-speak" class="soft-btn" type="button" data-speech-text="" aria-label="Bacakan detail laporan" aria-pressed="false">🔊 Bacakan</button>
                    <button class="soft-btn" type="button" data-close-dialog="details-dialog">Tutup</button>
                </div>
            </div>
            <p id="detail-description" class="mt-3 whitespace-pre-wrap text-sm text-slate-600"></p>
            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <section><h3 class="mb-2 text-sm font-bold">Sebelum · kerusakan</h3><div id="detail-before" class="rounded-xl bg-slate-50 p-3 text-sm text-slate-400">Tidak ada foto.</div></section>
                <section><h3 class="mb-2 text-sm font-bold">Sesudah · perbaikan</h3><div id="detail-after" class="rounded-xl bg-slate-50 p-3 text-sm text-slate-400">Belum ada foto.</div></section>
            </div>
            <section class="mt-5"><h3 class="mb-2 text-sm font-bold">Timeline status dan catatan publik</h3><ol id="detail-timeline" class="space-y-3 border-l-2 border-emerald-200 pl-4 text-sm"></ol></section>
        </div>
    </dialog>
    <dialog id="facility-dialog">
        <form id="facility-form" class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div><div class="brand-text text-xs font-bold uppercase tracking-widest">Data fasilitas</div><h2 id="facility-dialog-title" class="mt-1 text-xl font-bold">Tambah fasilitas</h2></div>
                <button class="soft-btn" type="button" data-close-dialog="facility-dialog" aria-label="Tutup">Tutup</button>
            </div>
            <label class="mt-4 block text-sm font-semibold text-slate-600">Nama fasilitas
                <input class="form-control mt-1.5" name="jenis_fasilitas" maxlength="100" required>
            </label>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <label class="block text-sm font-semibold text-slate-600">Gedung
                    <select class="form-control mt-1.5" name="id_gedung" required></select>
                </label>
                <label class="block text-sm font-semibold text-slate-600">Kondisi
                    <select class="form-control mt-1.5" name="kondisi" required><option>Baik</option><option>Rusak</option></select>
                </label>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <label class="block text-sm font-semibold text-slate-600">Latitude
                    <input class="form-control mt-1.5" name="latitude" type="number" step="any" min="-90" max="90" required>
                </label>
                <label class="block text-sm font-semibold text-slate-600">Longitude
                    <input class="form-control mt-1.5" name="longitude" type="number" step="any" min="-180" max="180" required>
                </label>
            </div>
            <p class="muted mt-2 text-xs">Klik peta atau geser penanda untuk mengatur koordinat.</p>
            <div id="facility-map" class="mt-2" role="application" aria-label="Peta untuk menentukan koordinat fasilitas"></div>
            <input type="hidden" name="id_fasilitas">
            <div class="mt-5 flex justify-end gap-2">
                <button class="soft-btn" type="button" data-close-dialog="facility-dialog">Batal</button>
                <button id="facility-submit" class="primary-btn" type="submit">Simpan fasilitas</button>
            </div>
        </form>
    </dialog>
    <dialog id="qr-dialog" aria-labelledby="qr-dialog-title">
        <div class="p-5 text-center sm:p-6">
            <div class="flex items-start justify-between gap-4 text-left">
                <div><div class="brand-text text-xs font-bold uppercase tracking-widest">Label fasilitas</div><h2 id="qr-dialog-title" class="mt-1 text-xl font-bold">QR Code fasilitas</h2></div>
                <button class="soft-btn no-print" type="button" data-close-dialog="qr-dialog" aria-label="Tutup QR Code">Tutup</button>
            </div>
            <p id="qr-facility-context" class="muted mt-2 text-sm"></p>
            <div id="qr-code" class="mx-auto my-5 flex min-h-64 w-fit items-center justify-center rounded-xl border border-slate-200 bg-white p-3" role="img" aria-label="QR Code fasilitas"></div>
            <p id="qr-print-title" class="hidden text-lg font-bold"></p>
            <a id="qr-target-url" class="brand-link block break-all text-xs" target="_blank" rel="noopener noreferrer"></a>
            <div class="qr-actions no-print mt-5 flex flex-wrap justify-center gap-2">
                <button id="qr-download" class="primary-btn" type="button">Download PNG</button>
                <button id="qr-print" class="soft-btn" type="button">Cetak QR</button>
            </div>
        </div>
    </dialog>
    <div id="toast" class="toast hidden" role="status" aria-live="polite"></div>
    <?php endif; ?>
</div>
<script src="assets/accessibility.js"></script>
<?php if (is_admin_authenticated()): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha384-cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" integrity="sha384-3zSEDfvllQohrq0PHL1fOXJuC/jSOO34H46t6UQfobFOmxE5BpjjaIJY5F2/bMnU" crossorigin="anonymous"></script>
<script src="assets/js/admin.js"></script>
<?php endif; ?>
</body>
</html>
