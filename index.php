<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fb">
    <title>Smart Kampus | UBB</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/accessibility.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <style>
        :root { color-scheme: light; --ink: #172a3a; --muted: #748394; --line: #e7edf1; --teal: #087e78; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f5f7fb; color: var(--ink); font-family: "DM Sans", sans-serif; }
        h1, h2, h3, .brand { font-family: Manrope, sans-serif; }
        .shell { max-width: 1540px; margin: auto; padding: 28px 34px 52px; }
        .brand-mark { display: grid; place-items: center; width: 42px; height: 42px; border-radius: 14px; color: white; background: #087e78; box-shadow: 0 8px 18px #087e7830; }
        .card { border: 1px solid var(--line); border-radius: 18px; background: #fff; box-shadow: 0 5px 20px #1c34440a; }
        .eyebrow { color: #748394; font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        .muted { color: var(--muted); }
        .map-wrap { position: relative; overflow: hidden; border-radius: 14px; }
        #map { height: 470px; background: #e9f1ef; }
        .leaflet-container { font-family: "DM Sans", sans-serif; }
        .leaflet-popup-content-wrapper { border-radius: 14px; }
        .leaflet-popup-content { margin: 14px 16px; }
        .status-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 5px; }
        .facility-marker { border: 2px solid #fff; border-radius: 50%; box-shadow: 0 2px 8px #18334450; }
        .building-marker { display: grid; place-items: center; width: 32px !important; height: 32px !important; border: 2px solid white; border-radius: 11px 11px 11px 3px; background: #1769aa; color: white; font-size: 15px; box-shadow: 0 3px 10px #18334445; transform: rotate(-45deg); }
        .building-marker span { transform: rotate(45deg); }
        .legend-toggle { border: 0; padding: 3px 5px; border-radius: 7px; color: inherit; background: transparent; cursor: pointer; }
        .legend-toggle[aria-pressed="false"] { opacity: .42; text-decoration: line-through; }
        .location-control { border: 1px solid #dce8e7 !important; border-radius: 9px !important; padding: 8px 11px !important; color: #087e78 !important; background: white !important; font: 700 12px "DM Sans", sans-serif !important; cursor: pointer; }
        .location-control:hover { background: #f3fbfa !important; }
        .soft-btn:disabled { cursor: not-allowed; opacity: .6; }
        .form-control { width: 100%; border: 1px solid #dfe7ec; border-radius: 10px; padding: 10px 12px; color: #263a4b; background: #fff; outline: none; }
        .form-control:focus { border-color: #52aaa5; box-shadow: 0 0 0 3px #087e7818; }
        .primary-btn { border-radius: 10px; padding: 10px 15px; color: #fff; background: #087e78; font-weight: 700; transition: background .15s ease; }
        .primary-btn:hover { background: #066660; }
        .soft-btn { border: 1px solid #dce8e7; border-radius: 9px; padding: 7px 10px; color: #087e78; background: #f3fbfa; font-size: 12px; font-weight: 700; }
        .table-scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 11px 12px; color: #748394; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; white-space: nowrap; }
        td { border-top: 1px solid #edf1f4; padding: 13px 12px; color: #405365; font-size: 13px; vertical-align: middle; }
        .bar-track { height: 8px; overflow: hidden; border-radius: 10px; background: #eef2f4; }
        .bar-fill { height: 100%; min-width: 3px; border-radius: inherit; background: #07867f; }
        .toast { position: fixed; right: 22px; bottom: 22px; z-index: 9999; max-width: 360px; border-radius: 12px; padding: 13px 17px; color: white; background: #203647; box-shadow: 0 12px 30px #15293830; }
        .toast.error { background: #b43e3e; }
        dialog { width: min(680px, calc(100% - 24px)); max-height: 90vh; overflow: auto; border: 0; border-radius: 18px; padding: 0; box-shadow: 0 20px 70px #15293850; }
        dialog::backdrop { background: #142b3b80; }
        @media (max-width: 900px) { .shell { padding: 20px 18px 40px; } #map { height: 390px; } }
        @media (max-width: 580px) { .shell { padding: 16px 13px 32px; } #map { height: 350px; } .map-controls { display: grid; grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>
<div class="shell">
    <header class="mb-8 flex flex-wrap items-center justify-between gap-5">
        <div class="flex items-center gap-3">
            <div class="brand-mark" aria-hidden="true">
                <svg width="23" height="23" viewBox="0 0 24 24" fill="none"><path d="M12 21s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12Z" stroke="currentColor" stroke-width="1.8"/><path d="M9 10.5 11 12l4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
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
            <div class="flex items-center gap-2 rounded-full border border-emerald-100 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800">
                <span class="status-dot" style="background:#17a673"></span> Pemantauan fasilitas kampus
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
                        <div class="mt-1.5 flex gap-2"><input id="radius-input" type="number" min="1" max="10000" value="50" class="form-control text-sm"><button id="radius-search" type="button" class="primary-btn shrink-0 text-sm">Cari</button></div>
                    </label>
                </div>
                <div id="radius-summary" class="mt-4 rounded-xl bg-teal-50 p-3 text-sm text-teal-900">Memuat fasilitas dalam radius…</div>
                <div id="radius-results" class="mt-3 max-h-64 space-y-2 overflow-auto" aria-live="polite"></div>
            </article>
        </section>

        <section class="mb-6 grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1.3fr)_minmax(340px,1fr)]">
            <article class="card p-5">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div><div class="eyebrow">Pemantauan per fakultas</div><h2 class="mt-1 text-lg font-bold">Rekapitulasi laporan per gedung</h2></div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-500">Semua status</span>
                </div>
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
        </section>

        <section class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(300px,.75fr)_minmax(0,1.5fr)]">
            <article id="lapor" class="card p-5">
                <div class="eyebrow">Aspirasi sivitas akademika</div>
                <h2 class="mt-1 text-lg font-bold">Lapor kerusakan</h2>
                <p class="muted mt-1 text-sm">Laporan baru akan masuk dengan status Menunggu.</p>
                <form id="report-form" class="mt-5 space-y-4">
                    <label class="block text-xs font-semibold text-slate-600">Fasilitas
                        <select id="facility-select" name="id_fasilitas" class="form-control mt-1.5 text-sm" required><option value="">Memuat fasilitas…</option></select>
                    </label>
                    <div id="selected-facility" class="rounded-lg bg-slate-50 p-3 text-xs text-slate-500">Pilih fasilitas untuk melihat gedung dan kondisi.</div>
                    <label class="block text-xs font-semibold text-slate-600">Deskripsi kerusakan
                        <textarea name="deskripsi" rows="4" maxlength="5000" class="form-control mt-1.5 resize-y text-sm" placeholder="Jelaskan lokasi dan kondisi kerusakan…" required></textarea>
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
<div id="toast" class="toast hidden" role="status" aria-live="polite"></div>
<dialog id="public-report-dialog" aria-labelledby="public-detail-title">
    <div class="p-5 sm:p-6">
        <div class="flex items-start justify-between gap-4">
            <div><div class="eyebrow text-teal-700">Detail laporan publik</div><h2 id="public-detail-title" class="mt-1 text-xl font-bold">Laporan</h2></div>
            <button class="soft-btn" type="button" data-close-public-detail>Tutup</button>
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
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
<script src="assets/accessibility.js"></script>
<script>
(() => {
    'use strict';
    const api = 'api/';
    const $ = (selector) => document.querySelector(selector);
    const map = L.map('map', { scrollWheelZoom: false }).setView([-2.069222, 106.078111], 17);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 20,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);
    const buildingLayer = L.layerGroup().addTo(map);
    const goodFacilityLayer = L.layerGroup().addTo(map);
    const damagedFacilityLayer = L.layerGroup().addTo(map);
    let searchCircle = null;
    let userMarker = null;
    let userAccuracyCircle = null;
    let heatmapLayer = null;
    let mapData = { buildings: [], facilities: [] };
    let analyticsData = null;

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (character) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[character]);
    }

    async function request(url, options = {}) {
        const headers = { ...(options.headers || {}) };
        if (!(options.body instanceof FormData)) headers['Content-Type'] = 'application/json';
        const response = await fetch(api + url, { ...options, headers });
        const payload = await response.json();
        if (!response.ok) throw new Error(payload.error || 'Permintaan gagal.');
        return payload;
    }

    function notify(message, error = false) {
        const toast = $('#toast');
        toast.textContent = message;
        toast.classList.toggle('error', error);
        toast.classList.remove('hidden');
        window.clearTimeout(notify.timeout);
        notify.timeout = window.setTimeout(() => toast.classList.add('hidden'), 4200);
    }

    function setStatus(element, message, error = false) {
        element.textContent = message;
        element.classList.toggle('text-red-600', error);
        element.classList.toggle('text-slate-400', !error);
    }

    function facilityPopup(facility) {
        const conditionColor = facility.kondisi === 'Baik' ? '#198754' : '#dc3545';
        const urgencyColors = { Ringan: '#198754', Sedang: '#b7791f', Kritis: '#dc3545' };
        const destination = `${Number(facility.latitude)},${Number(facility.longitude)}`;
        const directionsUrl = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(destination)}&travelmode=walking`;
        const urgency = facility.urgensi
            ? `<div style="margin-top:7px"><span style="display:inline-block;border-radius:999px;padding:3px 8px;background:#f1f5f9;color:${urgencyColors[facility.urgensi] || '#667788'};font-size:11px;font-weight:700">Urgensi ${escapeHtml(facility.urgensi)}</span></div>`
            : '';
        const supports = facility.jumlah_dukungan > 0
            ? `<div style="margin-top:4px;color:#667788">${facility.jumlah_dukungan} dukungan laporan</div>`
            : '';
        return `<div style="min-width:190px"><strong>${escapeHtml(facility.jenis_fasilitas)}</strong>
            <div style="margin-top:5px;color:#667788">${escapeHtml(facility.nama_gedung)}</div>
            <div style="margin:5px 0 10px;color:${conditionColor}"><span class="status-dot" style="background:${conditionColor}"></span>${escapeHtml(facility.kondisi)}</div>
            ${urgency}${supports}
            <div style="display:flex;flex-wrap:wrap;gap:6px">
                <button type="button" class="soft-btn" data-report-facility="${escapeHtml(facility.id_fasilitas)}">Lapor kerusakan</button>
                <a class="soft-btn" href="${escapeHtml(directionsUrl)}" target="_blank" rel="noopener noreferrer">Arahkan ke Sini</a>
            </div></div>`;
    }

    function drawMap() {
        buildingLayer.clearLayers();
        goodFacilityLayer.clearLayers();
        damagedFacilityLayer.clearLayers();
        mapData.buildings.forEach((building) => {
            const marker = L.marker([building.latitude, building.longitude], {
                icon: L.divIcon({ className: 'building-marker', html: '<span>⌂</span>', iconSize: [32, 32], iconAnchor: [13, 29] })
            }).bindPopup(`<strong>${escapeHtml(building.nama_gedung)}</strong><div style="margin-top:4px;color:#667788">${escapeHtml(building.fakultas)}</div>`);
            marker.addTo(buildingLayer);
        });
        mapData.facilities.forEach((facility) => {
            const color = facility.kondisi === 'Baik' ? '#198754' : '#dc3545';
            const marker = L.circleMarker([facility.latitude, facility.longitude], {
                radius: 8, color, fillColor: color, fillOpacity: 0.9, weight: 2, className: 'facility-marker'
            }).bindPopup(facilityPopup(facility));
            marker.addTo(facility.kondisi === 'Baik' ? goodFacilityLayer : damagedFacilityLayer);
        });
    }

    function updateHeatmap() {
        const button = $('[data-toggle-heatmap]');
        if (!button) return;
        const points = mapData.facilities
            .filter((facility) => facility.urgensi && Number.isFinite(Number(facility.latitude)) && Number.isFinite(Number(facility.longitude)))
            .map((facility) => {
                const urgencyWeight = { Ringan: 1, Sedang: 3, Kritis: 5 }[facility.urgensi] || 1;
                const supportCount = Math.max(0, Number(facility.jumlah_dukungan) || 0);
                const supportBonus = 0.9 * (1 - 1 / (1 + supportCount / 10));
                return [Number(facility.latitude), Number(facility.longitude), (urgencyWeight + supportBonus) / 6];
            });
        if (typeof L.heatLayer !== 'function') {
            if (button.getAttribute('aria-pressed') === 'true') {
                button.setAttribute('aria-pressed', 'false');
                notify('Heatmap tidak dapat dimuat. Periksa koneksi ke CDN Leaflet.heat.', true);
            }
            return;
        }
        if (!heatmapLayer) {
            heatmapLayer = L.heatLayer(points, {
                radius: 34,
                blur: 24,
                maxZoom: 19,
                gradient: { 0.2: '#22c55e', 0.55: '#facc15', 0.8: '#f97316', 1: '#dc2626' }
            });
        }
        if (button.getAttribute('aria-pressed') === 'true') {
            if (!map.hasLayer(heatmapLayer)) heatmapLayer.addTo(map);
            heatmapLayer.setLatLngs(points);
        } else if (map.hasLayer(heatmapLayer)) {
            map.removeLayer(heatmapLayer);
        }
    }

    function getBrowserVoteToken() {
        const key = 'smart-kampus-browser-token';
        try {
            let token = localStorage.getItem(key);
            if (!token || !/^[a-f0-9]{64}$/.test(token)) {
                const bytes = new Uint8Array(32);
                window.crypto.getRandomValues(bytes);
                token = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
                localStorage.setItem(key, token);
            }
            return token;
        } catch (error) {
            notify('Penyimpanan browser tidak tersedia; dukungan laporan tidak dapat dikirim.', true);
            return null;
        }
    }

    function supportedReports() {
        try {
            const value = JSON.parse(localStorage.getItem('smart-kampus-supported-reports') || '[]');
            return new Set(Array.isArray(value) ? value : []);
        } catch (error) {
            notify('Daftar dukungan lokal tidak dapat dibaca.', true);
            return new Set();
        }
    }

    function distanceBetween(latitudeA, longitudeA, latitudeB, longitudeB) {
        const radians = (degrees) => degrees * Math.PI / 180;
        const latitudeDelta = radians(latitudeB - latitudeA);
        const longitudeDelta = radians(longitudeB - longitudeA);
        const value = Math.sin(latitudeDelta / 2) ** 2
            + Math.cos(radians(latitudeA)) * Math.cos(radians(latitudeB))
            * Math.sin(longitudeDelta / 2) ** 2;
        return 6371000 * 2 * Math.atan2(Math.sqrt(value), Math.sqrt(1 - value));
    }

    function locateUser() {
        if (!navigator.geolocation) {
            notify('Browser ini tidak mendukung fitur lokasi.', true);
            return;
        }
        navigator.geolocation.getCurrentPosition((position) => {
            const { latitude, longitude, accuracy } = position.coords;
            if (userMarker) map.removeLayer(userMarker);
            if (userAccuracyCircle) map.removeLayer(userAccuracyCircle);
            userAccuracyCircle = L.circle([latitude, longitude], {
                radius: Math.max(accuracy, 10), color: '#2563eb', weight: 1, fillColor: '#60a5fa', fillOpacity: 0.12
            }).addTo(map);
            const nearest = mapData.facilities.filter((facility) => facility.kondisi === 'Baik').reduce((closest, facility) => {
                const distance = distanceBetween(latitude, longitude, facility.latitude, facility.longitude);
                return !closest || distance < closest.distance
                    ? { facility, distance }
                    : closest;
            }, null);
            const nearestInfo = nearest
                ? `<div style="margin-top:5px">Fasilitas baik terdekat: <strong>${escapeHtml(nearest.facility.jenis_fasilitas)}</strong> · ${escapeHtml(nearest.facility.nama_gedung)} (${Math.round(nearest.distance)} m)</div>`
                : '<div style="margin-top:5px">Belum ada fasilitas dengan kondisi baik yang terdata.</div>';
            userMarker = L.circleMarker([latitude, longitude], {
                radius: 8, color: '#fff', weight: 2, fillColor: '#2563eb', fillOpacity: 1
            }).addTo(map).bindPopup(`<strong>Lokasi Anda</strong>${nearestInfo}`);
            map.setView([latitude, longitude], 17);
            userMarker.openPopup();
        }, (error) => {
            const messages = {
                1: 'Izin lokasi ditolak. Aktifkan izin lokasi untuk situs ini.',
                2: 'Lokasi tidak dapat ditentukan. Coba lagi di area dengan sinyal GPS.',
                3: 'Permintaan lokasi melewati batas waktu. Coba lagi.'
            };
            notify(messages[error.code] || 'Lokasi tidak dapat diakses.', true);
        }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 });
    }

    const locationControl = L.control({ position: 'topright' });
    locationControl.onAdd = () => {
        const button = L.DomUtil.create('button', 'location-control');
        button.type = 'button';
        button.textContent = 'Lokasi saya';
        button.setAttribute('aria-label', 'Tampilkan lokasi saya dan fasilitas terdekat');
        L.DomEvent.disableClickPropagation(button);
        L.DomEvent.on(button, 'click', locateUser);
        return button;
    };
    locationControl.addTo(map);

    function populateSelectors() {
        const buildingSelect = $('#building-select');
        buildingSelect.innerHTML = mapData.buildings.map((building) =>
            `<option value="${escapeHtml(building.id_gedung)}">${escapeHtml(building.nama_gedung)} · ${escapeHtml(building.fakultas)}</option>`
        ).join('');
        buildingSelect.value = mapData.buildings.some((building) => building.id_gedung === 'G01') ? 'G01' : (mapData.buildings[0]?.id_gedung || '');

        const facilitySelect = $('#facility-select');
        facilitySelect.innerHTML = '<option value="">Pilih fasilitas…</option>' + mapData.facilities.map((facility) =>
            `<option value="${escapeHtml(facility.id_fasilitas)}">${escapeHtml(facility.jenis_fasilitas)} — ${escapeHtml(facility.nama_gedung)}</option>`
        ).join('');
        updateSelectedFacility();
    }

    async function searchRadius() {
        const buildingId = $('#building-select').value;
        const radius = Number($('#radius-input').value);
        const summary = $('#radius-summary');
        const results = $('#radius-results');
        if (searchCircle) map.removeLayer(searchCircle);
        searchCircle = null;
        if (!buildingId || !Number.isFinite(radius) || radius < 1 || radius > 10000) {
            setStatus(summary, 'Radius harus antara 1 hingga 10.000 meter.', true);
            return;
        }
        summary.textContent = 'Menghitung jarak fasilitas…';
        results.innerHTML = '';
        try {
            const data = await request(`radius_search.php?id_gedung=${encodeURIComponent(buildingId)}&radius=${encodeURIComponent(radius)}`);
            searchCircle = L.circle([data.building.latitude, data.building.longitude], {
                radius: data.radius_meters, color: '#087e78', weight: 2, fillColor: '#087e78', fillOpacity: 0.09,
                interactive: false
            }).addTo(map);
            map.fitBounds(searchCircle.getBounds(), { padding: [25, 25], maxZoom: 19 });
            summary.textContent = `${data.facilities.length} fasilitas ditemukan dalam radius ${data.radius_meters} m dari ${data.building.nama_gedung}.`;
            if (data.facilities.length === 0) {
                results.innerHTML = '<p class="muted rounded-lg bg-slate-50 p-3 text-sm">Tidak ada fasilitas dalam radius ini.</p>';
                return;
            }
            results.innerHTML = data.facilities.map((facility) => `
                <button type="button" data-focus-facility="${escapeHtml(facility.id_fasilitas)}" class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-100 p-3 text-left hover:bg-slate-50">
                    <span><strong class="block text-sm">${escapeHtml(facility.jenis_fasilitas)}</strong><span class="muted text-xs">${escapeHtml(facility.nama_gedung)} · ${escapeHtml(facility.kondisi)}</span></span>
                    <span class="whitespace-nowrap text-xs font-bold text-teal-800">${facility.distance_meters.toFixed(1)} m</span>
                </button>`).join('');
        } catch (error) {
            setStatus(summary, error.message, true);
        }
    }

    function urgencyBadge(urgency) {
        const colors = {
            Ringan: 'bg-emerald-50 text-emerald-800',
            Sedang: 'bg-amber-50 text-amber-800',
            Kritis: 'bg-red-50 text-red-800'
        };
        return `<span class="rounded-full px-2 py-1 text-[11px] font-semibold ${colors[urgency] || 'bg-slate-100 text-slate-700'}">${escapeHtml(urgency)}</span>`;
    }

    function formatReportDate(value) {
        if (!value) return 'Waktu perubahan belum tercatat';
        const date = new Date(String(value).replace(' ', 'T'));
        return Number.isNaN(date.getTime())
            ? String(value)
            : date.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
    }

    function renderPublicPhoto(container, path, emptyMessage) {
        container.innerHTML = path
            ? `<a href="${escapeHtml(path)}" target="_blank" rel="noopener noreferrer"><img class="max-h-72 w-full rounded-lg object-contain" src="${escapeHtml(path)}" alt="Bukti foto laporan"></a>`
            : escapeHtml(emptyMessage);
    }

    function renderPublicTimeline(report, timeline) {
        const events = [{
            status_lama: null,
            status_baru: 'Laporan dibuat',
            waktu_perubahan: report.waktu_lapor,
            catatan_admin: null
        }].concat(timeline);
        if (!timeline.length) {
            events.push({
                status_lama: null,
                status_baru: `Status saat ini: ${report.status}`,
                waktu_perubahan: null,
                catatan_admin: report.catatan_admin
            });
        }
        $('#public-detail-timeline').innerHTML = events.map((entry) => `
            <li class="relative pb-2">
                <span class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full bg-teal-600"></span>
                <strong>${escapeHtml(entry.status_lama ? `${entry.status_lama} → ${entry.status_baru}` : entry.status_baru)}</strong>
                <span class="muted mt-1 block text-xs">${escapeHtml(formatReportDate(entry.waktu_perubahan))}${entry.nama_admin ? ` · ${escapeHtml(entry.nama_admin)}` : ''}</span>
                ${entry.catatan_admin ? `<p class="mt-1 whitespace-pre-wrap text-slate-600">${escapeHtml(entry.catatan_admin)}</p>` : ''}
            </li>`).join('');
    }

    async function showPublicReport(reportId) {
        try {
            const data = await request(`report_details.php?id_laporan=${encodeURIComponent(reportId)}`);
            const report = data.report;
            $('#public-detail-title').textContent = `${report.id_laporan} · ${report.nama_gedung} · ${report.jenis_fasilitas}`;
            $('#public-detail-description').textContent = report.deskripsi;
            $('#public-detail-status').textContent = `Status: ${report.status}`;
            $('#public-detail-urgency').textContent = `Urgensi: ${report.urgensi}`;
            renderPublicPhoto($('#public-detail-before'), report.foto_kerusakan, 'Tidak ada foto kerusakan.');
            renderPublicPhoto($('#public-detail-after'), report.foto_perbaikan, 'Belum ada foto perbaikan.');
            renderPublicTimeline(report, data.timeline);
            $('#public-report-dialog').showModal();
        } catch (error) {
            notify(error.message, true);
        }
    }

    function renderAnalytics(data) {
        analyticsData = data;
        const summary = data.summary;
        $('#kpi-total-facilities').textContent = summary.total_fasilitas;
        $('#kpi-condition').textContent = `${summary.persentase_baik}%`;
        $('#kpi-condition-detail').textContent = `${summary.kondisi_baik} baik (${summary.persentase_baik}%) · ${summary.kondisi_rusak} rusak (${summary.persentase_rusak}%)`;
        $('#kpi-condition-bar').style.width = `${summary.persentase_baik}%`;
        $('#kpi-total-reports').textContent = summary.total_laporan;
        $('#kpi-resolution').textContent = `${summary.tingkat_penyelesaian}%`;
        $('#kpi-completed').textContent = `${summary.laporan_selesai} laporan selesai`;
        $('#kpi-resolution-bar').style.width = `${summary.tingkat_penyelesaian}%`;

        const buildingTable = $('#building-table');
        buildingTable.innerHTML = data.buildings.length ? data.buildings.map((building) => `
            <tr>
                <td><strong class="block text-slate-700">${escapeHtml(building.nama_gedung)}</strong><span class="text-xs text-slate-400">${escapeHtml(building.fakultas)}</span></td>
                <td><strong>${building.total_laporan}</strong></td><td>${building.menunggu}</td><td>${building.diproses}</td><td>${building.selesai}</td>
            </tr>`).join('') : '<tr><td colspan="5" class="text-center">Belum ada data gedung.</td></tr>';

        const maxReports = Math.max(1, ...data.buildings.map((building) => building.total_laporan));
        $('#building-chart').innerHTML = data.buildings.map((building) => `
            <div class="grid grid-cols-[minmax(90px,1fr)_3fr_25px] items-center gap-3 text-xs">
                <span class="truncate text-slate-500" title="${escapeHtml(building.nama_gedung)}">${escapeHtml(building.nama_gedung)}</span>
                <div class="bar-track"><div class="bar-fill" style="width:${building.total_laporan / maxReports * 100}%"></div></div>
                <strong class="text-right text-slate-600">${building.total_laporan}</strong>
            </div>`).join('');

        const priorities = data.priority_buildings;
        const priorityCard = $('#priority-card');
        if (priorities.length) {
            const leader = priorities[0];
            priorityCard.innerHTML = `<div class="flex items-start justify-between gap-3"><div><div class="text-sm font-bold text-slate-800">${escapeHtml(leader.nama_gedung)}</div><div class="mt-1 text-xs text-slate-500">${escapeHtml(leader.fakultas)}</div></div><strong class="rounded-full bg-amber-100 px-3 py-1 text-sm text-amber-900">Skor ${leader.priority_score}</strong></div><div class="mt-3 text-xs text-amber-900">${leader.menunggu} laporan menunggu; skor mempertimbangkan urgensi dan dukungan.</div>`;
            $('#priority-list').innerHTML = data.priority_reports.length ? data.priority_reports.map((report, index) => `
                <li class="flex items-start justify-between gap-3"><span><span class="mr-2 inline-grid h-6 w-6 place-items-center rounded-full bg-slate-100 text-xs font-bold text-slate-500">${index + 1}</span><strong>${escapeHtml(report.id_laporan)}</strong> · ${escapeHtml(report.nama_gedung)}<span class="mt-1 block pl-8 text-xs text-slate-500">${urgencyBadge(report.urgensi)} · ${report.jumlah_dukungan} dukungan</span></span><strong class="text-amber-800">Skor ${report.priority_score}</strong></li>`).join('') : '<li class="muted">Belum ada prioritas pemeliharaan.</li>';
        } else {
            priorityCard.innerHTML = '<div class="text-sm font-semibold">Tidak ada laporan yang menunggu.</div><div class="muted mt-1 text-xs">Semua laporan sudah diproses atau diselesaikan.</div>';
            $('#priority-list').innerHTML = '<li class="muted">Belum ada prioritas pemeliharaan.</li>';
        }
        renderReports(data.reports);
    }

    function renderReports(reports) {
        const tbody = $('#reports-table');
        if (!reports.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-slate-400">Belum ada laporan kerusakan.</td></tr>';
            return;
        }
        const supported = supportedReports();
        tbody.innerHTML = reports.map((report) => {
            const statusClass = report.status === 'Menunggu' ? 'bg-amber-50 text-amber-800' : (report.status === 'Diproses' ? 'bg-sky-50 text-sky-800' : 'bg-emerald-50 text-emerald-800');
            const urgencyClass = report.urgensi === 'Kritis' ? 'bg-red-50 text-red-800' : (report.urgensi === 'Ringan' ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800');
            const time = formatReportDate(report.waktu_lapor);
            const photoLink = report.foto_kerusakan
                ? `<a class="ml-1 text-teal-700 underline" href="${escapeHtml(report.foto_kerusakan)}" target="_blank" rel="noopener noreferrer">Foto</a>`
                : '';
            const hasSupported = supported.has(report.id_laporan);
            const completed = report.status === 'Selesai';
            const supportDisabled = hasSupported || completed;
            const supportLabel = completed ? 'Dukungan ditutup' : (hasSupported ? 'Didukung' : 'Dukung');
            return `<tr>
                <td><strong class="block text-slate-700">${escapeHtml(report.id_laporan)}</strong><span class="block max-w-[230px] truncate text-xs text-slate-400" title="${escapeHtml(report.deskripsi)}">${escapeHtml(report.deskripsi)}${photoLink}</span></td>
                <td><strong class="block text-slate-700">${escapeHtml(report.nama_gedung)}</strong><span class="text-xs text-slate-400">${escapeHtml(report.jenis_fasilitas)}</span></td>
                <td><span class="rounded-full px-2.5 py-1 text-xs font-semibold ${urgencyClass}">${escapeHtml(report.urgensi)}</span></td>
                <td class="whitespace-nowrap text-xs">${escapeHtml(time)}</td>
                <td><span class="rounded-full px-2.5 py-1 text-xs font-semibold ${statusClass}">${escapeHtml(report.status)}</span></td>
                <td><button type="button" class="soft-btn whitespace-nowrap" data-support-report="${escapeHtml(report.id_laporan)}" ${supportDisabled ? 'disabled' : ''} aria-pressed="${hasSupported}">${supportLabel} (${report.jumlah_dukungan})</button></td>
                <td><button type="button" class="soft-btn whitespace-nowrap" data-public-report-detail="${escapeHtml(report.id_laporan)}">Detail</button></td>
            </tr>`;
        }).join('');
    }

    function updateSelectedFacility() {
        const selected = mapData.facilities.find((facility) => facility.id_fasilitas === $('#facility-select').value);
        const container = $('#selected-facility');
        if (!selected) {
            container.textContent = 'Pilih fasilitas untuk melihat gedung dan kondisi.';
            return;
        }
        container.innerHTML = `<strong class="text-slate-700">${escapeHtml(selected.nama_gedung)}</strong><span class="mx-1">·</span><span>${escapeHtml(selected.kondisi)}</span><span class="mt-1 block">${escapeHtml(selected.fakultas)}</span>`;
    }

    async function loadApp() {
        try {
            const [mapResponse, analyticsResponse] = await Promise.all([
                request('get_map_data.php'),
                request('get_analytics.php')
            ]);
            mapData = mapResponse;
            drawMap();
            updateHeatmap();
            populateSelectors();
            renderAnalytics(analyticsResponse);
            await searchRadius();
        } catch (error) {
            notify(error.message, true);
            setStatus($('#radius-summary'), error.message, true);
            $('#building-table').innerHTML = `<tr><td colspan="5" class="text-center text-red-600">${escapeHtml(error.message)}</td></tr>`;
            $('#reports-table').innerHTML = `<tr><td colspan="7" class="text-center text-red-600">${escapeHtml(error.message)}</td></tr>`;
        }
    }

    $('#radius-search').addEventListener('click', searchRadius);
    $('#building-select').addEventListener('change', searchRadius);
    $('#facility-select').addEventListener('change', updateSelectedFacility);
    document.querySelectorAll('[data-toggle-layer]').forEach((button) => {
        button.addEventListener('click', () => {
            const layers = {
                baik: goodFacilityLayer,
                rusak: damagedFacilityLayer,
                gedung: buildingLayer
            };
            const layer = layers[button.dataset.toggleLayer];
            const visible = map.hasLayer(layer);
            if (visible) map.removeLayer(layer);
            else layer.addTo(map);
            button.setAttribute('aria-pressed', String(!visible));
        });
    });
    $('[data-toggle-heatmap]').addEventListener('click', (event) => {
        const button = event.currentTarget;
        const enabled = button.getAttribute('aria-pressed') !== 'true';
        button.setAttribute('aria-pressed', String(enabled));
        updateHeatmap();
    });
    $('#report-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = $('#report-submit');
        const formData = new FormData(event.currentTarget);
        const photo = event.currentTarget.elements.foto_kerusakan.files[0];
        if (photo && (photo.size > 2 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(photo.type))) {
            notify('Foto harus JPG, PNG, atau WebP dengan ukuran maksimal 2 MB.', true);
            return;
        }
        submit.disabled = true;
        submit.textContent = 'Mengirim…';
        try {
            const result = await request('create_report.php', {
                method: 'POST',
                body: formData
            });
            event.currentTarget.reset();
            updateSelectedFacility();
            notify(`${result.message} ID: ${result.report.id_laporan}`);
            await loadApp();
        } catch (error) {
            notify(error.message, true);
        } finally {
            submit.disabled = false;
            submit.textContent = 'Kirim laporan';
        }
    });

    document.addEventListener('click', async (event) => {
        const closeDetailButton = event.target.closest('[data-close-public-detail]');
        if (closeDetailButton) {
            $('#public-report-dialog').close();
            return;
        }
        const detailButton = event.target.closest('[data-public-report-detail]');
        if (detailButton) {
            await showPublicReport(detailButton.dataset.publicReportDetail);
            return;
        }

        const reportButton = event.target.closest('[data-report-facility]');
        if (reportButton) {
            $('#facility-select').value = reportButton.dataset.reportFacility;
            updateSelectedFacility();
            $('#lapor').scrollIntoView({ behavior: 'smooth', block: 'center' });
            $('#facility-select').focus({ preventScroll: true });
            return;
        }

        const focusButton = event.target.closest('[data-focus-facility]');
        if (focusButton) {
            const facility = mapData.facilities.find((item) => item.id_fasilitas === focusButton.dataset.focusFacility);
            if (facility) {
                map.setView([facility.latitude, facility.longitude], 19);
                const layerGroup = facility.kondisi === 'Baik' ? goodFacilityLayer : damagedFacilityLayer;
                layerGroup.eachLayer((layer) => {
                    if (layer.getLatLng && layer.getLatLng().lat === facility.latitude && layer.getLatLng().lng === facility.longitude) layer.openPopup();
                });
            }
            return;
        }

        const supportButton = event.target.closest('[data-support-report]');
        if (supportButton) {
            const browserToken = getBrowserVoteToken();
            if (!browserToken) return;
            supportButton.disabled = true;
            try {
                await request('support_report.php', {
                    method: 'POST',
                    body: JSON.stringify({
                        id_laporan: supportButton.dataset.supportReport,
                        token_browser: browserToken
                    })
                });
                try {
                    const voted = supportedReports();
                    voted.add(supportButton.dataset.supportReport);
                    localStorage.setItem('smart-kampus-supported-reports', JSON.stringify([...voted]));
                } catch (storageError) {
                    notify('Dukungan tersimpan, tetapi status lokal browser tidak dapat disimpan.', true);
                }
                notify('Dukungan berhasil dikirim.');
                await loadApp();
            } catch (error) {
                notify(error.message, true);
                supportButton.disabled = false;
            }
        }
    });

    window.addEventListener('resize', () => map.invalidateSize());
    loadApp();
})();
</script>
</body>
</html>
