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
