<?php

declare(strict_types=1);

require_once __DIR__ . '/config/runtime.php';
if (admin_https_enforced() && !is_https_request()) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Aplikasi hanya tersedia melalui HTTPS.');
}

require_once __DIR__ . '/admin_auth.php';
header('Cache-Control: no-store');
$publicCsrfToken = htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1B3B6F">
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/img/ubb-favicon-32.png?v=3">
    <link rel="shortcut icon" type="image/png" href="assets/img/ubb-favicon-32.png?v=3">
    <link rel="apple-touch-icon" href="assets/img/ubb-apple-touch-icon.png?v=3">
    <meta name="csrf-token" content="<?= $publicCsrfToken ?>">
    <title>Smart Kampus | UBB</title>
    <script src="https://cdn.tailwindcss.com/3.4.17" integrity="sha384-igm5BeiBt36UU4gqwWS7imYmelpTsZlQ45FZf+XBn9MuJbn4nQr7yx1yFydocC/K" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="assets/accessibility.css?v=4">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha384-sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/public.css">
</head>
<body>
<div class="shell">
    <header class="mb-8 flex flex-wrap items-center justify-between gap-5">
        <div class="flex items-center gap-3">
            <img class="brand-logo" src="assets/img/logo-smart-kampus-ubb.png" alt="" aria-hidden="true">
            <div>
                <div class="brand text-lg font-extrabold tracking-tight">Smart Kampus</div>
                <div class="muted text-xs">Peta aksesibilitas · Universitas Bangka Belitung</div>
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
            <div class="brand-pill flex items-center gap-2 rounded-full px-3 py-2 text-xs font-semibold">
                Pemantauan fasilitas kampus
            </div>
            <a href="admin.php" class="soft-btn text-xs no-underline">Panel admin</a>
        </div>
    </header>

    <main>
        <section class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="eyebrow mb-2">Dashboard operasional</div>
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Akses kampus lebih mudah.</h1>
                <p class="muted mt-2 max-w-2xl text-sm">Pemetaan fasilitas aksesibel, laporan kerusakan, dan prioritas pemeliharaan dalam satu tempat.</p>
            </div>
            <a href="#lapor" class="primary-btn inline-flex items-center gap-2 text-sm no-underline">
                <span aria-hidden="true">＋</span> Buat laporan
            </a>
        </section>

        <section id="kpi" class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan operasional">
            <article class="card p-5"><div class="eyebrow">Total fasilitas</div><div class="mt-2 flex items-end justify-between"><strong id="kpi-total-facilities" class="text-3xl">—</strong><span class="text-xs text-slate-400">titik terdata</span></div></article>
            <article class="card p-5"><div class="eyebrow">Kondisi fasilitas</div><div class="mt-2 flex items-end justify-between"><strong id="kpi-condition" class="text-3xl">—</strong><span id="kpi-condition-detail" class="text-right text-xs text-slate-400">Baik / Rusak</span></div><div class="mt-3 h-1.5 overflow-hidden rounded-full bg-red-100"><div id="kpi-condition-bar" class="h-full rounded-full bg-emerald-500" style="width:0"></div></div></article>
            <article class="card p-5"><div class="eyebrow">Total laporan</div><div class="mt-2 flex items-end justify-between"><strong id="kpi-total-reports" class="text-3xl">—</strong><span class="text-xs text-slate-400">tercatat</span></div></article>
            <article class="card p-5"><div class="eyebrow">Penyelesaian laporan</div><div class="mt-2 flex items-end justify-between"><strong id="kpi-resolution" class="text-3xl">—</strong><span id="kpi-completed" class="text-xs text-slate-400">— laporan selesai</span></div><div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100"><div id="kpi-resolution-bar" class="h-full rounded-full bg-sky-500" style="width:0"></div></div></article>
        </section>

        <section class="mb-6 grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1.8fr)_minmax(310px,.8fr)]">
            <article class="card p-4 sm:p-5">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div><div class="eyebrow">Eksplorasi lokasi</div><h2 class="mt-1 text-lg font-bold">Peta kampus</h2></div>
                    <div class="flex flex-wrap gap-1 text-xs text-slate-500" aria-label="Filter penanda peta">
                        <button class="legend-toggle" type="button" data-toggle-layer="baik" aria-pressed="true"><span class="status-dot" style="background:#198754"></span>Fasilitas baik</button>
                        <button class="legend-toggle" type="button" data-toggle-layer="rusak" aria-pressed="true"><span class="status-dot" style="background:#dc3545"></span>Perlu perbaikan</button>
                        <button class="legend-toggle" type="button" data-toggle-layer="gedung" aria-pressed="true"><span class="status-dot" style="background:#1769aa"></span>Gedung</button>
                        <button class="legend-toggle" type="button" data-toggle-heatmap aria-pressed="false">Heatmap kerusakan</button>
                    </div>
                </div>
                <div class="map-wrap"><div id="map" role="application" aria-label="Peta interaktif gedung dan fasilitas kampus"></div></div>
                <div class="mt-3 text-xs text-slate-400">Klik penanda untuk melihat detail fasilitas atau membuat laporan.</div>
            </article>
            <article class="card p-5">
                <div class="eyebrow">Analisis geospasial</div>
                <h2 class="mt-1 text-lg font-bold">Pencarian radius</h2>
                <p class="muted mt-1 text-sm">Temukan fasilitas aksesibel terdekat berdasarkan jarak aktual.</p>
                <div class="map-controls mt-4 grid grid-cols-1 gap-3">
                    <label class="text-xs font-semibold text-slate-600">Titik gedung
                        <select id="building-select" class="form-control mt-1.5 text-sm"></select>
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Radius (meter)
                        <div class="mt-1.5 flex gap-2"><input id="radius-input" type="number" min="10" max="5000" step="1" value="50" required class="form-control text-sm"><button id="radius-search" type="button" class="primary-btn shrink-0 text-sm">Cari</button></div>
                    </label>
                </div>
                <div id="radius-summary" class="brand-soft-panel mt-4 rounded-xl p-3 text-sm">Memuat fasilitas dalam radius…</div>
                <div id="radius-results" class="mt-3 max-h-64 space-y-2 overflow-auto" aria-live="polite"></div>
            </article>
        </section>

        <section id="report-recap" class="mb-6 grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1.3fr)_minmax(340px,1fr)]">
            <article id="building-recap" class="card p-5">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div><div class="eyebrow">Pemantauan per fakultas</div><h2 class="mt-1 text-lg font-bold">Rekapitulasi laporan per gedung</h2></div>
                    <div class="no-print flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-500">Semua status</span>
                        <button id="export-building-csv" class="soft-btn" type="button">Export CSV</button>
                        <button id="print-building-recap" class="soft-btn" type="button">Cetak / PDF</button>
                    </div>
                </div>
                <h1 class="print-title mb-4 text-2xl font-bold">Rekapitulasi Pemeliharaan Kampus · Smart Kampus UBB</h1>
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>Gedung / Fakultas</th><th>Total laporan</th><th>Menunggu</th><th>Diproses</th><th>Selesai</th></tr></thead>
                        <tbody id="building-table"><tr><td colspan="5" class="text-center text-slate-400">Memuat rekapitulasi…</td></tr></tbody>
                    </table>
                </div>
                <div id="building-chart" class="mt-5 space-y-3" aria-label="Diagram batang jumlah laporan"></div>
            </article>
            <article class="card overflow-hidden">
                <div class="bg-gradient-to-br from-amber-50 to-orange-50 p-5">
                    <div class="eyebrow text-amber-800">Tindakan utama</div>
                    <h2 class="mt-1 text-lg font-bold">Prioritas pemeliharaan tertinggi</h2>
                    <div id="priority-card" class="mt-4 rounded-xl border border-amber-100 bg-white/80 p-4">Memuat prioritas…</div>
                </div>
                <div class="p-5">
                    <h3 class="mb-3 text-sm font-bold">Peringkat laporan menunggu</h3>
                    <ol id="priority-list" class="space-y-3 text-sm"><li class="muted">Memuat data prioritas…</li></ol>
                </div>
            </article>
            <article id="analytics-chart-card" class="card p-5 xl:col-span-2">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div><div class="eyebrow">Analitik pemeliharaan</div><h2 class="mt-1 text-lg font-bold">Tren laporan & kecepatan perbaikan</h2></div>
                    <span class="muted text-xs">12 bulan terakhir · selesai dihitung dari report_logs / completed_at</span>
                </div>
                <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1.8fr)_minmax(220px,.7fr)]">
                    <div class="min-w-0 rounded-xl border border-slate-200 p-3">
                        <div id="trend-chart-container" class="relative h-64">
                            <canvas id="monthly-report-chart" role="img" aria-label="Grafik tren laporan masuk dan selesai per bulan"></canvas>
                        </div>
                        <p id="trend-chart-unavailable" class="muted hidden p-4 text-sm" role="status">Grafik tidak tersedia saat ini.</p>
                        <p id="trend-chart-summary" class="sr-only"></p>
                    </div>
                    <div class="brand-soft-panel flex flex-col justify-center rounded-xl p-5">
                        <div class="eyebrow">MTTR rata-rata kampus</div>
                        <strong id="campus-mttr" class="mt-2 text-2xl font-extrabold">Memuat…</strong>
                        <p id="campus-mttr-count" class="muted mt-2 text-xs">Menghitung laporan selesai…</p>
                    </div>
                </div>
                <div class="mt-5">
                    <h3 class="mb-2 text-sm font-bold">MTTR rata-rata per gedung</h3>
                    <div id="building-mttr-strip" class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6" aria-live="polite">
                        <span class="muted text-xs">Memuat metrik gedung…</span>
                    </div>
                </div>
            </article>
        </section>

        <section class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(300px,.75fr)_minmax(0,1.5fr)]">
            <article id="lapor" class="card p-5">
                <div class="eyebrow">Aspirasi sivitas akademika</div>
                <h2 class="mt-1 text-lg font-bold">Lapor kerusakan</h2>
                <p class="muted mt-1 text-sm">Laporan baru akan masuk dengan status Menunggu.</p>
                <span id="lapor-kerusakan" class="block scroll-mt-6" aria-hidden="true"></span>
                <form id="report-form" class="mt-5 space-y-4">
                    <label class="block text-xs font-semibold text-slate-600">Fasilitas
                        <select id="facility-select" name="id_fasilitas" class="form-control mt-1.5 text-sm" required><option value="">Memuat fasilitas…</option></select>
                    </label>
                    <div id="selected-facility" class="rounded-lg bg-slate-50 p-3 text-xs text-slate-500">Pilih fasilitas untuk melihat gedung dan kondisi.</div>
                    <div id="duplicate-report-warning" class="hidden rounded-lg border-l-4 border-amber-400 bg-amber-50 p-3 text-sm text-amber-900" role="status" aria-live="polite"></div>
                    <label class="block text-xs font-semibold text-slate-600">
                        <span class="flex items-center justify-between gap-2">Deskripsi kerusakan
                            <button id="voice-input-button" class="soft-btn voice-input-btn hidden" type="button" aria-label="Mulai dikte laporan" aria-pressed="false" title="Dikte laporan dalam Bahasa Indonesia">
                                <svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="2" width="6" height="12" rx="3"></rect><path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3m-4 0h8"></path></svg>
                            </button>
                        </span>
                        <textarea id="report-description" name="deskripsi" rows="4" maxlength="5000" class="form-control mt-1.5 resize-y text-sm" placeholder="Jelaskan lokasi dan kondisi kerusakan…" required></textarea>
                        <span id="voice-recording-status" class="hidden mt-1 block text-xs text-red-700" role="status" aria-live="polite"><span class="voice-recording-dot" aria-hidden="true"></span>Merekam suara… klik mikrofon untuk berhenti.</span>
                        <span id="voice-unavailable" class="hidden muted mt-1 block text-xs" title="Dikte suara memerlukan browser yang mendukung Web Speech API">Dikte suara tidak didukung browser ini.</span>
                    </label>
                    <label class="block text-xs font-semibold text-slate-600">Tingkat urgensi
                        <select name="urgensi" class="form-control mt-1.5 text-sm" required>
                            <option value="Ringan">Ringan</option>
                            <option value="Sedang" selected>Sedang</option>
                            <option value="Kritis">Kritis</option>
                        </select>
                    </label>
                    <label class="block text-xs font-semibold text-slate-600">Foto kerusakan (opsional)
                        <input class="form-control mt-1.5 text-sm" type="file" name="foto_kerusakan" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
                        <span class="muted mt-1 block text-xs">JPG, PNG, atau WebP · maksimal 2 MB</span>
                    </label>
                    <button id="report-submit" type="submit" class="primary-btn w-full text-sm">Kirim laporan</button>
                </form>
            </article>
            <article class="card p-5">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div><div class="eyebrow">Transparansi laporan</div><h2 class="mt-1 text-lg font-bold">Laporan kerusakan</h2></div>
                    <span class="text-xs text-slate-400">Dukung laporan yang sama untuk menguatkan prioritas.</span>
                </div>
                <div class="mb-4 grid grid-cols-1 items-end gap-2 sm:grid-cols-2 lg:grid-cols-[minmax(190px,1.5fr)_repeat(3,minmax(125px,1fr))_auto]">
                    <label class="block text-xs font-semibold text-slate-600">Cari laporan
                        <input id="reports-keyword" class="filter-control mt-1.5 w-full text-sm" type="search" placeholder="ID, deskripsi, atau fasilitas" autocomplete="off">
                    </label>
                    <label class="block text-xs font-semibold text-slate-600">Status
                        <select id="reports-status" class="filter-control mt-1.5 w-full text-sm">
                            <option value="">Semua</option><option>Menunggu</option><option>Diproses</option><option>Selesai</option>
                        </select>
                    </label>
                    <label class="block text-xs font-semibold text-slate-600">Urgensi
                        <select id="reports-urgency" class="filter-control mt-1.5 w-full text-sm">
                            <option value="">Semua</option><option>Kritis</option><option>Sedang</option><option>Ringan</option>
                        </select>
                    </label>
                    <label class="block text-xs font-semibold text-slate-600">Gedung
                        <select id="reports-building" class="filter-control mt-1.5 w-full text-sm">
                            <option value="">Semua gedung</option>
                        </select>
                    </label>
                    <button id="reports-reset" type="button" class="soft-btn whitespace-nowrap">Reset filter</button>
                </div>
                <p id="reports-filter-summary" class="mb-2 text-xs text-slate-400" aria-live="polite"></p>
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>Laporan</th><th>Gedung / fasilitas</th><th>Urgensi</th><th>Waktu</th><th>Status</th><th>Dukungan</th><th>Detail</th></tr></thead>
                        <tbody id="reports-table"><tr><td colspan="7" class="text-center text-slate-400">Memuat laporan…</td></tr></tbody>
                    </table>
                </div>
            </article>
        </section>
    </main>
    <footer class="mt-8 flex flex-wrap justify-between gap-2 border-t border-slate-200 pt-4 text-xs text-slate-400">
        <span>Smart Kampus · Prototipe geospasial UBB</span><span>Koordinat WGS 84 · SRID 4326</span>
    </footer>
</div>
<div id="toast" class="toast hidden" role="status" aria-live="polite" aria-atomic="true"></div>
<dialog id="public-report-dialog" role="dialog" aria-modal="true" aria-labelledby="public-detail-title">
    <div class="p-5 sm:p-6">
        <div class="flex items-start justify-between gap-4">
            <div><div class="eyebrow brand-text">Detail laporan publik</div><h2 id="public-detail-title" class="mt-1 text-xl font-bold" tabindex="-1">Laporan</h2></div>
            <div class="flex gap-2">
                <button id="public-detail-speak" class="soft-btn" type="button" data-speech-text="" aria-label="Bacakan detail laporan" aria-pressed="false">🔊 Bacakan</button>
                <button class="soft-btn" type="button" data-close-public-detail>Tutup</button>
            </div>
        </div>
        <p id="public-detail-description" class="mt-3 whitespace-pre-wrap text-sm text-slate-600"></p>
        <div class="mt-2 text-sm"><span id="public-detail-status" class="font-semibold"></span><span id="public-detail-urgency" class="ml-2"></span></div>
        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <section><h3 class="mb-2 text-sm font-bold">Sebelum · kerusakan</h3><div id="public-detail-before" class="rounded-xl bg-slate-50 p-3 text-sm text-slate-400">Tidak ada foto.</div></section>
            <section><h3 class="mb-2 text-sm font-bold">Sesudah · perbaikan</h3><div id="public-detail-after" class="rounded-xl bg-slate-50 p-3 text-sm text-slate-400">Belum ada foto.</div></section>
        </div>
        <section class="mt-5"><h3 class="mb-2 text-sm font-bold">Timeline status dan catatan admin</h3><ol id="public-detail-timeline" class="space-y-3 border-l-2 border-emerald-200 pl-4 text-sm"></ol></section>
    </div>
</dialog>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha384-cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH" crossorigin="anonymous"></script>
<script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js" integrity="sha384-mFKkGiGvT5vo1fEyGCD3hshDdKmW3wzXW/x+fWriYJArD0R3gawT6lMvLboM22c0" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" integrity="sha384-vsrfeLOOY6KuIYKDlmVH5UiBmgIdB1oEf7p01YgWHuqmOHfZr374+odEv96n9tNC" crossorigin="anonymous"></script>
<script src="assets/accessibility.js"></script>
<script src="assets/js/public.js"></script>
</body>
</html>
