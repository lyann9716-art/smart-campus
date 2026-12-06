(() => {
    'use strict';
    const body = document.body;
    const toolbar = document.querySelector('.accessibility-toolbar');
    if (!toolbar) return;

    const contrastButton = toolbar.querySelector('[data-accessibility-contrast]');
    const scaleButtons = [...toolbar.querySelectorAll('[data-text-scale]')];
    const status = toolbar.querySelector('[data-accessibility-status]');
    const scaleKey = 'smart-kampus-text-scale';
    const contrastKey = 'smart-kampus-high-contrast';

    function announceStorageError() {
        status.textContent = 'Preferensi diterapkan, tetapi tidak dapat disimpan di browser ini.';
    }

    function readPreference(key, fallback) {
        try {
            return localStorage.getItem(key) || fallback;
        } catch (error) {
            announceStorageError();
            return fallback;
        }
    }

    function applyScale(value) {
        const validScale = ['90', '100', '125'].includes(value) ? value : '100';
        document.documentElement.style.fontSize = `${validScale}%`;
        scaleButtons.forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.textScale === validScale));
        });
    }

    function applyContrast(enabled) {
        body.classList.toggle('high-contrast', enabled);
        contrastButton.setAttribute('aria-pressed', String(enabled));
    }

    const storedContrast = readPreference(contrastKey, 'false') === 'true';
    const storedScale = readPreference(scaleKey, '100');
    applyContrast(storedContrast);
    applyScale(storedScale);

    contrastButton.addEventListener('click', () => {
        const enabled = !body.classList.contains('high-contrast');
        applyContrast(enabled);
        try {
            localStorage.setItem(contrastKey, String(enabled));
            status.textContent = enabled ? 'Kontras tinggi aktif.' : 'Kontras tinggi nonaktif.';
        } catch (error) {
            announceStorageError();
        }
    });

    scaleButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const scale = button.dataset.textScale;
            applyScale(scale);
            try {
                localStorage.setItem(scaleKey, scale);
                status.textContent = `Ukuran teks ${scale} persen.`;
            } catch (error) {
                announceStorageError();
            }
        });
    });
})();
