'use strict';

const STATIC_CACHE = 'smart-kampus-static-v2';
const CORE_ASSETS = [
    './manifest.json',
    './assets/css/public.css',
    './assets/css/admin.css',
    './assets/js/public.js',
    './assets/js/admin.js',
    './assets/accessibility.css?v=4',
    './assets/accessibility.js',
    './assets/img/ubb-favicon-32.png?v=3',
    './assets/img/ubb-apple-touch-icon.png?v=3',
    './assets/img/logo-smart-kampus-ubb.png',
    './assets/img/ubb-pwa-icon-192.png',
    './assets/img/ubb-pwa-icon-512.png'
];

function offlinePage() {
    return new Response(
        '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#1B3B6F"><title>Offline · Smart Kampus UBB</title><body style="margin:0;min-height:100vh;display:grid;place-items:center;background:#F6F8FB;color:#0F172A;font:16px system-ui,sans-serif"><main style="max-width:440px;padding:32px;text-align:center;background:#fff;border:1px solid #D8E0EB;border-radius:16px"><h1 style="color:#1B3B6F">Anda sedang offline</h1><p>Smart Kampus memerlukan koneksi internet untuk memuat peta dan data terbaru.</p><a style="color:#1B3B6F;font-weight:700" href="./index.php">Coba lagi</a></main></body></html>',
        { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' } }
    );
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => cache.addAll(CORE_ASSETS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys
                .filter((key) => key.startsWith('smart-kampus-') && key !== STATIC_CACHE)
                .map((key) => caches.delete(key))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin || request.method !== 'GET') return;

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => offlinePage()));
        return;
    }

    if (url.pathname.toLowerCase().endsWith('.php')) {
        event.respondWith(
            fetch(request).catch(() => new Response(
                JSON.stringify({ error: 'Koneksi internet tidak tersedia. Data kampus memerlukan koneksi.' }),
                { status: 503, headers: { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store' } }
            ))
        );
        return;
    }

    const appPath = new URL(self.registration.scope).pathname;
    const manifestPath = `${appPath}manifest.json`;
    if (!url.pathname.startsWith(`${appPath}assets/`) && url.pathname !== manifestPath) return;

    event.respondWith((async () => {
        const cache = await caches.open(STATIC_CACHE);
        const cached = await cache.match(request);
        if (cached) return cached;
        try {
            const response = await fetch(request);
            if (response.ok && response.type === 'basic') {
                await cache.put(request, response.clone());
            }
            return response;
        } catch (error) {
            return new Response('Aset ini tidak tersedia saat offline.', {
                status: 503,
                headers: { 'Content-Type': 'text/plain; charset=utf-8', 'Cache-Control': 'no-store' }
            });
        }
    })());
});
