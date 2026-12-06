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
    <meta name="theme-color" content="#f5f7fb">
    <?php if (is_admin_authenticated()): ?>
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <?php endif; ?>
    <title>Admin | Smart Kampus UBB</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { color-scheme: light; --ink: #172a3a; --muted: #748394; --line: #e7edf1; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f5f7fb; color: var(--ink); font-family: "DM Sans", sans-serif; }
        h1, h2, .brand { font-family: Manrope, sans-serif; }
        .shell { width: 100%; max-width: 1540px; margin: auto; padding: 28px 34px 52px; }
        .brand-mark { display: grid; place-items: center; width: 42px; height: 42px; border-radius: 14px; color: white; background: #087e78; }
        .card { border: 1px solid var(--line); border-radius: 18px; background: #fff; box-shadow: 0 5px 20px #1c34440a; }
        .muted { color: var(--muted); }
        .form-control { width: 100%; border: 1px solid #dfe7ec; border-radius: 10px; padding: 10px 12px; color: #263a4b; background: #fff; outline: none; }
        .form-control:focus { border-color: #52aaa5; box-shadow: 0 0 0 3px #087e7818; }
        .primary-btn { border-radius: 10px; padding: 10px 15px; color: #fff; background: #087e78; font-weight: 700; }
        .primary-btn:hover { background: #066660; }
        .soft-btn { border: 1px solid #dce8e7; border-radius: 9px; padding: 7px 10px; color: #087e78; background: #f3fbfa; font-size: 12px; font-weight: 700; }
        .table-scroll { width: 100%; overflow-x: auto; }
        table { width: 100%; min-width: 860px; table-layout: fixed; border-collapse: collapse; text-align: left; }
        th { padding: 9px 7px; color: #748394; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        td { overflow-wrap: anywhere; border-top: 1px solid #edf1f4; padding: 9px 7px; color: #405365; font-size: 12px; vertical-align: middle; }
        .table-action { max-width: 100%; padding: 6px 7px; line-height: 1.2; white-space: normal; }
        dialog { width: min(620px, calc(100% - 24px)); max-height: 90vh; overflow: auto; border: 0; border-radius: 18px; padding: 0; box-shadow: 0 20px 70px #15293850; }
        dialog::backdrop { background: #142b3b80; }
        .toast { position: fixed; right: 22px; bottom: 22px; z-index: 9999; max-width: 360px; border-radius: 12px; padding: 13px 17px; color: white; background: #203647; box-shadow: 0 12px 30px #15293830; }
        .toast.error { background: #b43e3e; }
        @media (max-width: 640px) { .shell { padding: 18px 13px 32px; } }
    </style>
</head>
<body>
<div class="shell">
    <header class="mb-8 flex flex-wrap items-center justify-between gap-5">
        <div class="flex items-center gap-3">
            <div class="brand-mark" aria-hidden="true">⌂</div>
            <div>
                <div class="brand text-lg font-extrabold tracking-tight">Smart Kampus</div>
                <div class="muted text-xs">Panel pengelola · Universitas Bangka Belitung</div>
            </div>
        </div>
        <a href="index.php" class="soft-btn no-underline">Kembali ke halaman publik</a>
    </header>

    <?php if (!is_admin_authenticated()): ?>
    <main class="mx-auto max-w-md">
        <section class="card p-6 sm:p-8">
            <div class="mb-5">
                <div class="text-xs font-bold uppercase tracking-widest text-teal-700">Akses terbatas</div>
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
        <section class="mb-6 flex flex-wrap items-end justify-between gap-4">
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

        <section class="card p-4 sm:p-5">
            <div class="mb-4 flex flex-wrap gap-3">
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
            </div>
            <div class="table-scroll">
                <table>
                    <colgroup>
                        <col style="width:23%"><col style="width:18%"><col style="width:14%">
                        <col style="width:13%"><col style="width:8%"><col style="width:11%"><col style="width:13%">
                    </colgroup>
                    <thead><tr><th>Laporan</th><th>Gedung / fasilitas</th><th>Prioritas</th><th>Waktu</th><th>Foto</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody id="reports-table"><tr><td colspan="7" class="text-center text-slate-400">Memuat laporan…</td></tr></tbody>
                </table>
            </div>
        </section>
    </main>

    <dialog id="complete-dialog">
        <form id="complete-form" class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div><div class="text-xs font-bold uppercase tracking-widest text-teal-700">Penyelesaian laporan</div><h2 class="mt-1 text-xl font-bold">Tandai selesai</h2></div>
                <button class="soft-btn" type="button" data-close-dialog="complete-dialog" aria-label="Tutup">Tutup</button>
            </div>
            <p class="muted mt-2 text-sm">Foto perbaikan opsional. Jika diunggah, foto akan ditampilkan bersama foto kerusakan.</p>
            <label class="mt-4 block text-sm font-semibold text-slate-600">Foto perbaikan
                <input class="form-control mt-1.5" type="file" name="foto_perbaikan" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
                <span class="muted mt-1 block text-xs">JPG, PNG, atau WebP · maksimal 2 MB</span>
            </label>
            <input type="hidden" name="id_laporan">
            <input type="hidden" name="status" value="Selesai">
            <div class="mt-5 flex justify-end gap-2">
                <button class="soft-btn" type="button" data-close-dialog="complete-dialog">Batal</button>
                <button id="complete-submit" class="primary-btn" type="submit">Selesaikan laporan</button>
            </div>
        </form>
    </dialog>

    <dialog id="details-dialog">
        <div class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div><div class="text-xs font-bold uppercase tracking-widest text-teal-700">Detail laporan</div><h2 id="detail-title" class="mt-1 text-xl font-bold">Laporan</h2></div>
                <button class="soft-btn" type="button" data-close-dialog="details-dialog">Tutup</button>
            </div>
            <p id="detail-description" class="mt-3 whitespace-pre-wrap text-sm text-slate-600"></p>
            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <section><h3 class="mb-2 text-sm font-bold">Sebelum · kerusakan</h3><div id="detail-before" class="rounded-xl bg-slate-50 p-3 text-sm text-slate-400">Tidak ada foto.</div></section>
                <section><h3 class="mb-2 text-sm font-bold">Sesudah · perbaikan</h3><div id="detail-after" class="rounded-xl bg-slate-50 p-3 text-sm text-slate-400">Belum ada foto.</div></section>
            </div>
        </div>
    </dialog>
    <div id="toast" class="toast hidden" role="status" aria-live="polite"></div>
    <?php endif; ?>
</div>
<?php if (is_admin_authenticated()): ?>
<script>
(() => {
    'use strict';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const $ = (selector) => document.querySelector(selector);
    const toast = $('#toast');
    let reports = [];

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

    function renderReports() {
        const search = $('#report-search').value.trim().toLocaleLowerCase('id');
        const status = $('#status-filter').value;
        const filtered = reports.filter((report) => {
            const matchesSearch = [report.id_laporan, report.nama_gedung, report.deskripsi]
                .some((value) => String(value).toLocaleLowerCase('id').includes(search));
            return matchesSearch && (!status || report.status === status);
        });
        const tbody = $('#reports-table');
        if (!filtered.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-slate-400">Tidak ada laporan yang cocok.</td></tr>';
            return;
        }
        tbody.innerHTML = filtered.map((report) => {
            const time = new Date(report.waktu_lapor.replace(' ', 'T')).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
            const nextStatus = report.status === 'Menunggu' ? 'Diproses' : (report.status === 'Diproses' ? 'Selesai' : '');
            const hasPhotos = report.foto_kerusakan || report.foto_perbaikan;
            return `<tr>
                <td><strong class="block text-slate-700">${escapeHtml(report.id_laporan)}</strong><span class="block max-w-[220px] truncate text-xs text-slate-400" title="${escapeHtml(report.deskripsi)}">${escapeHtml(report.deskripsi)}</span></td>
                <td><strong class="block text-slate-700">${escapeHtml(report.nama_gedung)}</strong><span class="text-xs text-slate-400">${escapeHtml(report.jenis_fasilitas)}</span></td>
                <td><div class="space-y-1">${urgencyBadge(report.urgensi)}<span class="block text-xs text-slate-500">${report.jumlah_dukungan} dukungan</span></div></td>
                <td class="text-xs">${escapeHtml(time)}</td>
                <td><button class="soft-btn" type="button" data-view-report="${escapeHtml(report.id_laporan)}">${hasPhotos ? 'Lihat foto' : 'Detail'}</button></td>
                <td>${statusBadge(report.status)}</td>
                <td>${nextStatus ? `<button type="button" class="soft-btn table-action" data-update-report="${escapeHtml(report.id_laporan)}" data-next-status="${nextStatus}">Tandai ${nextStatus}</button>` : '<span class="text-xs text-emerald-700">Selesai</span>'}</td>
            </tr>`;
        }).join('');
    }

    async function loadReports() {
        try {
            const data = await request('get_analytics.php');
            reports = data.reports;
            renderReports();
        } catch (error) {
            $('#reports-table').innerHTML = `<tr><td colspan="7" class="text-center text-red-600">${escapeHtml(error.message)}</td></tr>`;
        }
    }

    function displayPhoto(container, path, emptyMessage) {
        container.innerHTML = path
            ? `<a href="${escapeHtml(path)}" target="_blank" rel="noopener noreferrer"><img class="max-h-72 w-full rounded-lg object-contain" src="${escapeHtml(path)}" alt="Bukti foto laporan"></a>`
            : escapeHtml(emptyMessage);
    }

    function showDetails(reportId) {
        const report = reports.find((item) => item.id_laporan === reportId);
        if (!report) return;
        $('#detail-title').textContent = `${report.id_laporan} · ${report.nama_gedung}`;
        $('#detail-description').textContent = report.deskripsi;
        displayPhoto($('#detail-before'), report.foto_kerusakan, 'Tidak ada foto kerusakan.');
        displayPhoto($('#detail-after'), report.foto_perbaikan, 'Belum ada foto perbaikan.');
        $('#details-dialog').showModal();
    }

    async function updateStatus(reportId, status, formData = null) {
        const options = {
            method: 'POST',
            body: formData || JSON.stringify({ id_laporan: reportId, status })
        };
        if (formData) {
            formData.set('id_laporan', reportId);
            formData.set('status', status);
        }
        await request('update_status.php', options);
        notify(`Status diperbarui menjadi ${status}.`);
        await loadReports();
    }

    $('#report-search').addEventListener('input', renderReports);
    $('#status-filter').addEventListener('change', renderReports);
    $('#complete-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const file = form.elements.foto_perbaikan.files[0];
        if (file && (file.size > 2 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type))) {
            notify('Foto harus JPG, PNG, atau WebP dengan ukuran maksimal 2 MB.', true);
            return;
        }
        const submit = $('#complete-submit');
        submit.disabled = true;
        try {
            const reportId = form.elements.id_laporan.value;
            await updateStatus(reportId, 'Selesai', new FormData(form));
            $('#complete-dialog').close();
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
        const detailsButton = event.target.closest('[data-view-report]');
        if (detailsButton) {
            showDetails(detailsButton.dataset.viewReport);
            return;
        }
        const updateButton = event.target.closest('[data-update-report]');
        if (!updateButton) return;
        const reportId = updateButton.dataset.updateReport;
        if (updateButton.dataset.nextStatus === 'Selesai') {
            $('#complete-form').elements.id_laporan.value = reportId;
            $('#complete-dialog').showModal();
            return;
        }
        updateButton.disabled = true;
        try {
            await updateStatus(reportId, updateButton.dataset.nextStatus);
        } catch (error) {
            notify(error.message, true);
            updateButton.disabled = false;
        }
    });

    loadReports();
})();
</script>
<?php endif; ?>
</body>
</html>
