<?php

declare(strict_types=1);

require_once __DIR__ . '/admin_auth.php';
header('Cache-Control: no-store');

$loginError = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!is_valid_admin_csrf_token((string) ($_POST['_csrf'] ?? ''))) {
        $loginError = 'Sesi tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif (($_POST['action'] ?? '') === 'login') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        try {
            $pdo = require __DIR__ . '/config/db.php';
            $statement = $pdo->prepare(
                'SELECT id_admin, username, password_hash FROM admins WHERE username = :username'
            );
            $statement->execute(['username' => $username]);
            $admin = $statement->fetch();
            if ($admin !== false && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id_admin'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: admin.php');
                exit;
            }
            $loginError = 'Nama pengguna atau kata sandi tidak sesuai.';
        } catch (PDOException | RuntimeException $exception) {
            error_log('Smart Kampus admin login failed: ' . $exception->getMessage());
            $loginError = 'Layanan admin tidak dapat diakses. Periksa koneksi basis data.';
        }
    } elseif (($_POST['action'] ?? '') === 'logout' && is_admin_authenticated()) {
        unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['csrf_token']);
        session_regenerate_id(true);
        header('Location: admin.php');
        exit;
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
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/accessibility.css?v=4">
    <?php if (is_admin_authenticated()): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            --ink: #0F172A;
            --muted: #475569;
            --line: #E2E8F0;
            --brand-blue: #1B3B6F;
            --brand-blue-hover: #142D54;
            --brand-slate: #2C5AA0;
            --brand-soft: #EEF3FA;
            --brand-gold: #F5B800;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: #F6F8FB; color: var(--ink); font-family: "DM Sans", sans-serif; }
        h1, h2, .brand { font-family: Manrope, sans-serif; }
        .shell { width: 100%; max-width: 1540px; margin: auto; padding: 28px 34px 52px; }
        .brand-logo { display: block; width: 40px; height: 40px; flex: 0 0 40px; border-radius: 10px; object-fit: cover; }
        .card { border: 1px solid var(--line); border-radius: 18px; background: #FFFFFF; box-shadow: 0 5px 20px #1c34440a; }
        .muted { color: var(--muted); }
        .brand-text, .brand-link { color: var(--brand-slate); }
        .brand-link { text-decoration: underline; }
        .brand-pill { border: 1px solid #DCE6F3; background: var(--brand-soft); color: var(--brand-slate); }
        .brand-timeline-dot { background: var(--brand-slate); }
        .form-control { width: 100%; border: 1px solid #D8E0EB; border-radius: 10px; padding: 10px 12px; color: #475569; background: #fff; outline: none; }
        .form-control:focus { border-color: var(--brand-slate); box-shadow: 0 0 0 3px #1B3B6F24; }
        .primary-btn { border-radius: 10px; padding: 10px 15px; color: #fff; background: var(--brand-blue); font-weight: 700; }
        .primary-btn:hover { background: var(--brand-blue-hover); }
        .soft-btn { border: 1px solid #DCE6F3; border-radius: 9px; padding: 7px 10px; color: var(--brand-blue); background: var(--brand-soft); font-size: 12px; font-weight: 700; }
        .soft-btn:hover { border-color: #B8CAE3; background: #E4ECF7; }
        .table-scroll { width: 100%; overflow-x: auto; }
        table { width: 100%; min-width: 860px; table-layout: fixed; border-collapse: collapse; text-align: left; }
        th { padding: 9px 7px; color: var(--muted); font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        td { overflow-wrap: anywhere; border-top: 1px solid #E8EDF4; padding: 9px 7px; color: #475569; font-size: 12px; vertical-align: middle; }
        tbody tr:hover { background: var(--brand-soft); }
        .table-action { max-width: 100%; padding: 6px 7px; line-height: 1.2; white-space: normal; }
        dialog { width: min(620px, calc(100% - 24px)); max-height: 90vh; overflow: auto; border: 0; border-radius: 18px; padding: 0; box-shadow: 0 20px 70px #15293850; }
        dialog::backdrop { background: #142b3b80; }
        #facility-map { height: 300px; border-radius: 12px; background: #e9f1ef; }
        #qr-code canvas, #qr-code img { display: block; max-width: 100%; height: auto; }
        .toast { position: fixed; right: 22px; bottom: 22px; z-index: 9999; max-width: 360px; border-left: 4px solid var(--brand-gold); border-radius: 12px; padding: 13px 17px; color: white; background: var(--brand-blue); box-shadow: 0 12px 30px #15293830; }
        .toast.error { background: #b43e3e; }
        @media print {
            body { background: #fff !important; color: #000 !important; }
            .shell { max-width: none; padding: 0; }
            header, .no-print, #facility-section, #average-time-card, #toast, dialog { display: none !important; }
            #report-section { display: block !important; }
            .print-title { display: block !important; }
            #report-section > .card { border: 0; box-shadow: none; padding: 0; margin-bottom: 14px; }
            #report-section .table-scroll { overflow: visible; }
            #report-section table { width: 100%; min-width: 0; table-layout: auto; }
            #report-section th, #report-section td { border: 1px solid #bbb; padding: 6px; color: #000; font-size: 9pt; }
            #reports-export-table th:nth-child(5), #reports-export-table td:nth-child(5),
            #reports-export-table th:last-child, #reports-export-table td:last-child { display: none; }
            #report-section td span { max-width: none; overflow: visible; text-overflow: clip; white-space: normal; overflow-wrap: anywhere; }
            body.printing-qr * { visibility: hidden !important; }
            body.printing-qr #qr-dialog,
            body.printing-qr #qr-dialog * { visibility: visible !important; }
            body.printing-qr #qr-dialog {
                position: fixed; inset: 0; display: block !important; width: 100%; max-width: none;
                max-height: none; overflow: visible; margin: 0; border: 0; border-radius: 0;
                padding: 24px; color: #000; background: #fff; box-shadow: none;
            }
            body.printing-qr #qr-dialog .qr-actions { display: none !important; }
            body.printing-qr #qr-dialog #qr-print-title { display: block !important; }
        }
        @media (max-width: 640px) { .shell { padding: 18px 13px 32px; } }
    </style>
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
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" crossorigin="anonymous"></script>
<script>
(() => {
    'use strict';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const $ = (selector) => document.querySelector(selector);
    const toast = $('#toast');
    let reports = [];
    let recapBuildings = null;
    let facilities = [];
    let buildings = [];
    let facilityMap = null;
    let facilityMarker = null;
    let activeSpeechButton = null;
    let detailDialogTrigger = null;

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (character) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[character]);
    }

    async function request(url, options = {}) {
        const headers = { 'X-CSRF-Token': csrfToken, ...(options.headers || {}) };
        if (!(options.body instanceof FormData)) headers['Content-Type'] = 'application/json';
        const response = await fetch(`api/${url}`, { ...options, headers });
        const payload = await response.json();
        if (!response.ok) throw new Error(payload.error || 'Permintaan gagal.');
        return payload;
    }

    function notify(message, error = false) {
        toast.textContent = message;
        toast.classList.toggle('error', error);
        toast.classList.remove('hidden');
        window.clearTimeout(notify.timeout);
        notify.timeout = window.setTimeout(() => toast.classList.add('hidden'), 4200);
    }

    function stopSpeech() {
        const previousButton = activeSpeechButton;
        activeSpeechButton = null;
        if (previousButton) {
            previousButton.setAttribute('aria-pressed', 'false');
            previousButton.setAttribute('aria-label', previousButton.dataset.speechLabel || 'Bacakan');
            previousButton.title = previousButton.dataset.speechLabel || 'Bacakan';
        }
        if ('speechSynthesis' in window) window.speechSynthesis.cancel();
    }

    function speakText(text, button) {
        if (!('speechSynthesis' in window) || typeof window.SpeechSynthesisUtterance !== 'function') {
            notify('Fitur pembacaan suara tidak didukung oleh browser ini.', true);
            return;
        }
        if (activeSpeechButton === button) {
            stopSpeech();
            return;
        }
        stopSpeech();
        const utterance = new window.SpeechSynthesisUtterance(text);
        utterance.lang = 'id-ID';
        utterance.rate = 0.95;
        const defaultLabel = button.dataset.speechLabel || button.getAttribute('aria-label') || 'Bacakan';
        button.dataset.speechLabel = defaultLabel;
        button.setAttribute('aria-pressed', 'true');
        button.setAttribute('aria-label', 'Hentikan pembacaan');
        button.title = 'Hentikan pembacaan';
        activeSpeechButton = button;
        const finish = () => {
            if (activeSpeechButton !== button) return;
            activeSpeechButton = null;
            button.setAttribute('aria-pressed', 'false');
            button.setAttribute('aria-label', defaultLabel);
            button.title = defaultLabel;
        };
        utterance.onend = finish;
        utterance.onerror = (event) => {
            finish();
            if (event.error !== 'canceled' && event.error !== 'interrupted') {
                notify('Pembacaan suara tidak dapat diselesaikan.', true);
            }
        };
        window.speechSynthesis.speak(utterance);
    }

    function reportSpeechText(report) {
        const description = String(report.deskripsi ?? '').trim();
        const sentence = /[.!?]$/.test(description) ? description : `${description}.`;
        return `Laporan ${report.id_laporan}. Fasilitas ${report.jenis_fasilitas}. Gedung: ${report.nama_gedung}. Kondisi fasilitas ${report.kondisi || 'tidak tersedia'}. Status laporan ${report.status}. Deskripsi kerusakan: ${sentence}`;
    }

    function urgencyBadge(urgency) {
        const colors = {
            Ringan: 'bg-emerald-50 text-emerald-800',
            Sedang: 'bg-amber-50 text-amber-800',
            Kritis: 'bg-red-50 text-red-800'
        };
        return `<span class="rounded-full px-2.5 py-1 text-xs font-semibold ${colors[urgency] || 'bg-slate-100 text-slate-700'}">${escapeHtml(urgency)}</span>`;
    }

    function statusBadge(status) {
        const colors = {
            Menunggu: 'bg-amber-50 text-amber-800',
            Diproses: 'bg-sky-50 text-sky-800',
            Selesai: 'bg-emerald-50 text-emerald-800'
        };
        return `<span class="rounded-full px-2.5 py-1 text-xs font-semibold ${colors[status] || 'bg-slate-100 text-slate-700'}">${escapeHtml(status)}</span>`;
    }

    function filteredReports() {
        const search = $('#report-search').value.trim().toLocaleLowerCase('id');
        const status = $('#status-filter').value;
        return reports.filter((report) => {
            const matchesSearch = [report.id_laporan, report.nama_gedung, report.jenis_fasilitas, report.deskripsi]
                .some((value) => String(value).toLocaleLowerCase('id').includes(search));
            return matchesSearch && (!status || report.status === status);
        });
    }

    function formatDate(value) {
        if (!value) return 'Belum tercatat';
        const date = new Date(String(value).replace(' ', 'T'));
        return Number.isNaN(date.getTime())
            ? String(value)
            : date.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
    }

    function renderReports() {
        const filtered = filteredReports();
        const tbody = $('#reports-table');
        if (!filtered.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-slate-400">Tidak ada laporan yang cocok.</td></tr>';
            return;
        }
        tbody.innerHTML = filtered.map((report) => {
            const nextStatus = report.status === 'Menunggu' ? 'Diproses' : (report.status === 'Diproses' ? 'Selesai' : '');
            const hasPhotos = report.foto_kerusakan || report.foto_perbaikan;
            return `<tr>
                <td><strong class="block text-slate-700">${escapeHtml(report.id_laporan)}</strong><span class="block max-w-[220px] truncate text-xs text-slate-400" title="${escapeHtml(report.deskripsi)}">${escapeHtml(report.deskripsi)}</span></td>
                <td><strong class="block text-slate-700">${escapeHtml(report.nama_gedung)}</strong><span class="text-xs text-slate-400">${escapeHtml(report.jenis_fasilitas)}</span></td>
                <td><div class="space-y-1">${urgencyBadge(report.urgensi)}<span class="block text-xs text-slate-500">${report.jumlah_dukungan} dukungan</span></div></td>
                <td class="text-xs">${escapeHtml(formatDate(report.waktu_lapor))}</td>
                <td><button class="soft-btn whitespace-nowrap" type="button" data-view-report="${escapeHtml(report.id_laporan)}">${hasPhotos ? 'Lihat foto' : 'Detail'}</button></td>
                <td>${statusBadge(report.status)}</td>
                <td>${nextStatus ? `<button type="button" class="soft-btn table-action" data-update-report="${escapeHtml(report.id_laporan)}" data-next-status="${nextStatus}">Tandai ${nextStatus}</button>` : '<span class="text-xs text-emerald-700">Selesai</span>'}</td>
            </tr>`;
        }).join('');
    }

    function renderBuildingRecap(rows) {
        recapBuildings = rows;
        const tbody = $('#admin-building-recap-table');
        tbody.innerHTML = rows.length ? rows.map((building) => `
            <tr>
                <td><strong class="block text-slate-700">${escapeHtml(building.nama_gedung)}</strong><span class="text-xs text-slate-400">${escapeHtml(building.fakultas)}</span></td>
                <td><strong>${building.total_laporan}</strong></td><td>${building.menunggu}</td><td>${building.diproses}</td><td>${building.selesai}</td>
            </tr>`).join('') : '<tr><td colspan="5" class="text-center text-slate-400">Belum ada data gedung.</td></tr>';
    }

    function formatAverageResolution(seconds) {
        if (seconds === null || !Number.isFinite(Number(seconds))) return 'Belum ada data';
        const totalHours = Math.max(0, Number(seconds)) / 3600;
        if (totalHours >= 24) {
            const days = Math.floor(totalHours / 24);
            const hours = Math.round(totalHours % 24);
            return `${days + (hours === 24 ? 1 : 0)} hari${hours && hours < 24 ? ` ${hours} jam` : ''}`;
        }
        if (totalHours < 1) {
            const minutes = Math.round(totalHours * 60);
            return minutes ? `${minutes} menit` : '<1 menit';
        }
        return `${totalHours.toLocaleString('id-ID', { maximumFractionDigits: 1 })} jam`;
    }

    async function loadReports() {
        try {
            const data = await request('get_analytics.php');
            reports = data.reports;
            renderBuildingRecap(data.buildings);
            $('#average-resolution-time').textContent = formatAverageResolution(
                data.summary.rata_rata_waktu_penyelesaian_detik
            );
            renderReports();
        } catch (error) {
            $('#reports-table').innerHTML = `<tr><td colspan="7" class="text-center text-red-600">${escapeHtml(error.message)}</td></tr>`;
            $('#admin-building-recap-table').innerHTML = `<tr><td colspan="5" class="text-center text-red-600">${escapeHtml(error.message)}</td></tr>`;
            $('#average-resolution-time').textContent = 'Tidak tersedia';
        }
    }

    function csvCell(value) {
        let text = String(value ?? '');
        if (/^[\t\r\n ]*[=+\-@]/.test(text)) text = `'${text}`;
        return `"${text.replace(/"/g, '""')}"`;
    }

    function exportCsv() {
        const headers = ['Kode laporan', 'Deskripsi', 'Gedung', 'Fasilitas', 'Urgensi', 'Dukungan', 'Status', 'Waktu laporan', 'Waktu selesai'];
        const rows = filteredReports().map((report) => [
            report.id_laporan, report.deskripsi, report.nama_gedung, report.jenis_fasilitas,
            report.urgensi, report.jumlah_dukungan, report.status, report.waktu_lapor, report.completed_at
        ]);
        const csv = '\uFEFF' + [headers, ...rows].map((row) => row.map(csvCell).join(',')).join('\r\n');
        const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = `laporan-smart-kampus-${new Date().toISOString().slice(0, 10)}.csv`;
        document.body.append(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        notify('CSV laporan terfilter berhasil disiapkan.');
    }

    function exportRecapCsv() {
        if (recapBuildings === null) {
            notify('Data rekap belum siap untuk diekspor.', true);
            return;
        }
        const headers = ['Gedung', 'Fakultas', 'Total laporan', 'Menunggu', 'Diproses', 'Selesai'];
        const rows = recapBuildings.map((building) => [
            building.nama_gedung, building.fakultas, building.total_laporan,
            building.menunggu, building.diproses, building.selesai
        ]);
        const csv = '\uFEFF' + [headers, ...rows].map((row) => row.map(csvCell).join(',')).join('\r\n');
        const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = `rekap-laporan-gedung-${new Date().toISOString().slice(0, 10)}.csv`;
        document.body.append(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        notify('CSV rekap laporan per gedung berhasil disiapkan.');
    }

    function printReports() {
        const onAfterPrint = () => notify('Laporan dan rekap selesai dicetak atau disimpan sebagai PDF.');
        window.addEventListener('afterprint', onAfterPrint, { once: true });
        window.print();
    }

    function displayPhoto(container, path, emptyMessage) {
        container.innerHTML = path
            ? `<a href="${escapeHtml(path)}" target="_blank" rel="noopener noreferrer"><img class="max-h-72 w-full rounded-lg object-contain" src="${escapeHtml(path)}" alt="Bukti foto laporan"></a>`
            : escapeHtml(emptyMessage);
    }

    function renderTimeline(report, timeline) {
        const events = timeline.slice();
        if (!events.some((entry) => !entry.status_lama)) {
            events.unshift({ status_lama: null, status_baru: 'Laporan dibuat', waktu_perubahan: report.waktu_lapor, catatan_admin: null });
        }
        if (!timeline.length) {
            events.push({
                status_lama: null,
                status_baru: `Status saat ini: ${report.status}`,
                waktu_perubahan: report.status === 'Selesai' ? report.completed_at : null,
                catatan_admin: report.catatan_admin
            });
        }
        $('#detail-timeline').innerHTML = events.map((entry) => `
            <li class="relative pb-2">
                <span class="brand-timeline-dot absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full"></span>
                <strong>${escapeHtml(entry.status_lama
                    ? `${entry.status_lama === 'Menunggu' ? 'Dilaporkan' : entry.status_lama} → ${entry.status_baru}`
                    : (entry.status_baru === 'Menunggu' ? 'Dilaporkan' : entry.status_baru))}</strong>
                <span class="muted mt-1 block text-xs">${escapeHtml(formatDate(entry.waktu_perubahan))}${entry.nama_admin ? ` · ${escapeHtml(entry.nama_admin)}` : ''}</span>
                ${entry.catatan_admin ? `<p class="mt-1 whitespace-pre-wrap text-slate-600">${escapeHtml(entry.catatan_admin)}</p>` : ''}
            </li>`).join('');
    }

    async function showDetails(reportId, trigger) {
        try {
            const data = await request(`report_details.php?id_laporan=${encodeURIComponent(reportId)}`);
            const report = data.report;
            $('#detail-title').textContent = `${report.id_laporan} · ${report.nama_gedung}`;
            $('#detail-description').textContent = report.deskripsi;
            const speakButton = $('#detail-speak');
            speakButton.dataset.speechText = reportSpeechText(report);
            speakButton.dataset.speechLabel = 'Bacakan detail laporan';
            displayPhoto($('#detail-before'), report.foto_kerusakan, 'Tidak ada foto kerusakan.');
            displayPhoto($('#detail-after'), report.foto_perbaikan, 'Belum ada foto perbaikan.');
            renderTimeline(report, data.timeline);
            const dialog = $('#details-dialog');
            detailDialogTrigger = trigger;
            dialog.showModal();
            $('#detail-title').focus();
        } catch (error) {
            notify(error.message, true);
        }
    }

    const detailsDialog = $('#details-dialog');
    detailsDialog.addEventListener('cancel', stopSpeech);
    detailsDialog.addEventListener('close', () => {
        stopSpeech();
        if (detailDialogTrigger?.isConnected) detailDialogTrigger.focus();
        detailDialogTrigger = null;
    });
    detailsDialog.addEventListener('keydown', (event) => {
        if (!event.altKey || event.key.toLowerCase() !== 'b') return;
        event.preventDefault();
        const button = $('#detail-speak');
        speakText(button.dataset.speechText, button);
    });

    async function updateStatus(formData) {
        await request('update_status.php', { method: 'POST', body: formData });
        const status = formData.get('status');
        notify(`Status diperbarui menjadi ${status}.`);
        await loadReports();
    }

    $('#report-search').addEventListener('input', renderReports);
    $('#status-filter').addEventListener('change', renderReports);
    $('#export-csv').addEventListener('click', exportCsv);
    $('#export-recap-csv').addEventListener('click', exportRecapCsv);
    $('#print-building-recap').addEventListener('click', printReports);
    $('#print-reports').addEventListener('click', printReports);
    $('#status-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const file = form.elements.foto_perbaikan.files[0];
        if (file && (file.size > 2 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type))) {
            notify('Foto harus JPG, PNG, atau WebP dengan ukuran maksimal 2 MB.', true);
            return;
        }
        const submit = $('#status-submit');
        submit.disabled = true;
        try {
            await updateStatus(new FormData(form));
            $('#status-dialog').close();
            form.reset();
        } catch (error) {
            notify(error.message, true);
        } finally {
            submit.disabled = false;
        }
    });

    document.addEventListener('click', async (event) => {
        const closeButton = event.target.closest('[data-close-dialog]');
        if (closeButton) {
            document.getElementById(closeButton.dataset.closeDialog).close();
            return;
        }
        const speechButton = event.target.closest('[data-speech-text]');
        if (speechButton) {
            speakText(speechButton.dataset.speechText, speechButton);
            return;
        }
        const detailsButton = event.target.closest('[data-view-report]');
        if (detailsButton) {
            showDetails(detailsButton.dataset.viewReport, detailsButton);
            return;
        }
        const updateButton = event.target.closest('[data-update-report]');
        if (!updateButton) return;
        const form = $('#status-form');
        const nextStatus = updateButton.dataset.nextStatus;
        form.elements.id_laporan.value = updateButton.dataset.updateReport;
        form.elements.status.value = nextStatus;
        form.elements.catatan_admin.value = '';
        form.elements.foto_perbaikan.value = '';
        $('#status-dialog-title').textContent = `Tandai ${nextStatus.toLowerCase()}`;
        $('#status-dialog-description').textContent = nextStatus === 'Selesai'
            ? 'Catatan dan foto perbaikan opsional. Jika diunggah, foto ditampilkan pada detail laporan.'
            : 'Catatan opsional akan terlihat oleh publik pada detail laporan.';
        $('#status-photo-field').classList.toggle('hidden', nextStatus !== 'Selesai');
        $('#status-dialog').showModal();
    });

    function renderFacilities() {
        const tbody = $('#facilities-table');
        if (!facilities.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-slate-400">Belum ada fasilitas.</td></tr>';
            return;
        }
        tbody.innerHTML = facilities.map((facility) => `
            <tr>
                <td class="font-semibold">${escapeHtml(facility.id_fasilitas)}</td>
                <td class="font-semibold text-slate-700">${escapeHtml(facility.jenis_fasilitas)}</td>
                <td>${escapeHtml(facility.nama_gedung)}</td>
                <td>${statusBadge(facility.kondisi)}</td>
                <td class="text-xs">${Number(facility.latitude).toFixed(6)}, ${Number(facility.longitude).toFixed(6)}</td>
                <td><div class="flex flex-wrap gap-1"><button class="soft-btn" type="button" data-qr-facility="${escapeHtml(facility.id_fasilitas)}" aria-label="Buat QR Code untuk ${escapeHtml(facility.jenis_fasilitas)}">QR Code</button><button class="soft-btn" type="button" data-edit-facility="${escapeHtml(facility.id_fasilitas)}">Edit</button><button class="soft-btn" type="button" data-delete-facility="${escapeHtml(facility.id_fasilitas)}">Hapus</button></div></td>
            </tr>`).join('');
    }

    async function loadFacilities() {
        try {
            const data = await request('facilities.php');
            facilities = data.facilities;
            buildings = data.buildings;
            $('#facility-form').elements.id_gedung.innerHTML = buildings.map((building) =>
                `<option value="${escapeHtml(building.id_gedung)}">${escapeHtml(building.nama_gedung)}</option>`
            ).join('');
            renderFacilities();
        } catch (error) {
            $('#facilities-table').innerHTML = `<tr><td colspan="6" class="text-center text-red-600">${escapeHtml(error.message)}</td></tr>`;
        }
    }

    function setFacilityCoordinates(latitude, longitude, centerMap = false) {
        const form = $('#facility-form');
        form.elements.latitude.value = String(latitude);
        form.elements.longitude.value = String(longitude);
        if (facilityMarker) facilityMarker.setLatLng([latitude, longitude]);
        if (centerMap && facilityMap) facilityMap.setView([latitude, longitude], 18);
    }

    function initializeFacilityMap() {
        if (!facilityMap) {
            facilityMap = L.map('facility-map', { scrollWheelZoom: false }).setView([-2.069222, 106.078111], 17);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 20,
                attribution: '&copy; OpenStreetMap'
            }).addTo(facilityMap);
            facilityMarker = L.marker([-2.069222, 106.078111], { draggable: true }).addTo(facilityMap);
            facilityMap.on('click', (event) => setFacilityCoordinates(event.latlng.lat, event.latlng.lng));
            facilityMarker.on('dragend', () => {
                const position = facilityMarker.getLatLng();
                setFacilityCoordinates(position.lat, position.lng);
            });
        }
        window.requestAnimationFrame(() => facilityMap.invalidateSize());
    }

    function openFacilityDialog(facility = null) {
        const form = $('#facility-form');
        form.reset();
        form.dataset.mode = facility ? 'edit' : 'create';
        form.elements.id_fasilitas.value = facility?.id_fasilitas || '';
        $('#facility-dialog-title').textContent = facility ? 'Edit fasilitas' : 'Tambah fasilitas';
        const building = facility
            ? buildings.find((item) => item.id_gedung === facility.id_gedung)
            : buildings[0];
        if (building) form.elements.id_gedung.value = building.id_gedung;
        if (facility) {
            form.elements.jenis_fasilitas.value = facility.jenis_fasilitas;
            form.elements.kondisi.value = facility.kondisi;
            setFacilityCoordinates(facility.latitude, facility.longitude);
        } else if (building) {
            setFacilityCoordinates(building.latitude, building.longitude);
        }
        $('#facility-dialog').showModal();
        initializeFacilityMap();
        const latitude = Number(form.elements.latitude.value);
        const longitude = Number(form.elements.longitude.value);
        setFacilityCoordinates(latitude, longitude, true);
    }

    $('#add-facility').addEventListener('click', () => openFacilityDialog());
    $('#facility-form').elements.id_gedung.addEventListener('change', (event) => {
        if ($('#facility-form').dataset.mode !== 'create') return;
        const building = buildings.find((item) => item.id_gedung === event.target.value);
        if (building) setFacilityCoordinates(building.latitude, building.longitude, true);
    });
    ['latitude', 'longitude'].forEach((coordinate) => {
        $('#facility-form').elements[coordinate].addEventListener('change', () => {
            const latitude = Number($('#facility-form').elements.latitude.value);
            const longitude = Number($('#facility-form').elements.longitude.value);
            if (Number.isFinite(latitude) && Number.isFinite(longitude)
                && latitude >= -90 && latitude <= 90 && longitude >= -180 && longitude <= 180) {
                if (facilityMarker) facilityMarker.setLatLng([latitude, longitude]);
                if (facilityMap) facilityMap.panTo([latitude, longitude]);
            }
        });
    });
    $('#facility-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const submit = $('#facility-submit');
        submit.disabled = true;
        try {
            const facilityId = form.elements.id_fasilitas.value;
            const payload = Object.fromEntries(new FormData(form));
            await request('facilities.php', {
                method: facilityId ? 'PUT' : 'POST',
                body: JSON.stringify(payload)
            });
            $('#facility-dialog').close();
            notify(facilityId ? 'Fasilitas berhasil diperbarui.' : 'Fasilitas berhasil ditambahkan.');
            await loadFacilities();
        } catch (error) {
            notify(error.message, true);
        } finally {
            submit.disabled = false;
        }
    });

    function openQrDialog(facility) {
        if (typeof window.QRCode !== 'function') {
            notify('Pustaka QR Code belum tersedia. Periksa koneksi internet lalu coba lagi.', true);
            return;
        }
        const url = new URL('index.php', window.location.href);
        url.searchParams.set('fasilitas_id', facility.id_fasilitas);
        url.hash = 'lapor-kerusakan';
        const context = `${facility.jenis_fasilitas} · ${facility.nama_gedung}`;
        const qrContainer = $('#qr-code');
        qrContainer.replaceChildren();
        qrContainer.setAttribute('aria-label', `QR Code untuk ${context}`);
        $('#qr-dialog-title').textContent = `QR Code · ${facility.jenis_fasilitas}`;
        $('#qr-facility-context').textContent = context;
        $('#qr-print-title').textContent = context;
        const target = $('#qr-target-url');
        target.href = url.href;
        target.textContent = url.href;
        new window.QRCode(qrContainer, {
            text: url.href,
            width: 256,
            height: 256,
            colorDark: '#1B3B6F',
            colorLight: '#FFFFFF',
            correctLevel: window.QRCode.CorrectLevel.H
        });
        $('#qr-dialog').showModal();
    }

    $('#qr-download').addEventListener('click', () => {
        const canvas = $('#qr-code').querySelector('canvas');
        const image = $('#qr-code').querySelector('img');
        const dataUrl = canvas ? canvas.toDataURL('image/png') : image?.src;
        if (!dataUrl) {
            notify('QR Code belum siap diunduh.', true);
            return;
        }
        const link = document.createElement('a');
        const facilityId = new URL($('#qr-target-url').href).searchParams.get('fasilitas_id') || 'fasilitas';
        link.href = dataUrl;
        link.download = `qr-${facilityId.replace(/[^a-z0-9_-]/gi, '-')}.png`;
        document.body.append(link);
        link.click();
        link.remove();
    });

    $('#qr-print').addEventListener('click', () => {
        document.body.classList.add('printing-qr');
        window.addEventListener('afterprint', () => document.body.classList.remove('printing-qr'), { once: true });
        window.print();
    });

    document.addEventListener('click', async (event) => {
        const qrButton = event.target.closest('[data-qr-facility]');
        if (qrButton) {
            const facility = facilities.find((item) => item.id_fasilitas === qrButton.dataset.qrFacility);
            if (facility) openQrDialog(facility);
            else notify('Fasilitas tidak ditemukan.', true);
            return;
        }
        const editButton = event.target.closest('[data-edit-facility]');
        if (editButton) {
            const facility = facilities.find((item) => item.id_fasilitas === editButton.dataset.editFacility);
            if (facility) openFacilityDialog(facility);
            return;
        }
        const deleteButton = event.target.closest('[data-delete-facility]');
        if (!deleteButton || !window.confirm('Hapus fasilitas ini? Fasilitas yang memiliki laporan tidak dapat dihapus.')) return;
        deleteButton.disabled = true;
        try {
            await request('facilities.php', {
                method: 'DELETE',
                body: JSON.stringify({ id_fasilitas: deleteButton.dataset.deleteFacility })
            });

            notify('Fasilitas berhasil dihapus.');
            await loadFacilities();
        } catch (error) {
            notify(error.message, true);
            deleteButton.disabled = false;
        }
    });

    document.querySelectorAll('[data-admin-tab]').forEach((button) => {
        button.addEventListener('click', () => {
            const facilitiesSelected = button.dataset.adminTab === 'facilities';
            $('#report-section').classList.toggle('hidden', facilitiesSelected);
            $('#facility-section').classList.toggle('hidden', !facilitiesSelected);
            $('#reports-tab').setAttribute('aria-selected', String(!facilitiesSelected));
            $('#facilities-tab').setAttribute('aria-selected', String(facilitiesSelected));
            $('#reports-tab').className = facilitiesSelected ? 'soft-btn' : 'primary-btn';
            $('#facilities-tab').className = facilitiesSelected ? 'primary-btn' : 'soft-btn';
        });
    });

    loadReports();
    loadFacilities();
})();
</script>
<?php endif; ?>
</body>
</html>
