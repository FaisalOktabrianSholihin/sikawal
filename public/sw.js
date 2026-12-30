/*
 * Service worker SIKAWAL: membuat aplikasi bisa di-install dan tetap terbuka saat sinyal hilang.
 * Halaman selalu diambil dari server (data patroli harus terbaru); bila tidak ada sinyal, tampil offline.html.
 * Naikkan VERSI setiap kali file ini atau offline.html diubah.
 */
const VERSI = 'sikawal-v2';
const AWAL = ['offline.html', 'images/ikon-192.png'];
const CDN = ['cdn.tailwindcss.com', 'unpkg.com', 'cdn.jsdelivr.net', 'fonts.googleapis.com', 'fonts.gstatic.com'];

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(VERSI).then((c) => c.addAll(AWAL.map((u) => new URL(u, self.registration.scope)))));
    self.skipWaiting();
});

self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((k) => Promise.all(k.filter((n) => n !== VERSI).map((n) => caches.delete(n)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
    const req = e.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);

    // Halaman: selalu dari server; tanpa sinyal tampilkan halaman offline
    if (req.mode === 'navigate') {
        e.respondWith(fetch(req).catch(() => caches.match(new URL('offline.html', self.registration.scope))));
        return;
    }

    // Pustaka dan font dari CDN: pakai simpanan, perbarui diam-diam di belakang
    if (CDN.includes(url.hostname)) {
        e.respondWith(caches.open(VERSI).then(async (c) => {
            const lama = await c.match(req);
            const baru = fetch(req).then((r) => { if (r.ok || r.type === 'opaque') c.put(req, r.clone()); return r; }).catch(() => lama);
            return lama || baru;
        }));
        return;
    }

    // Logo dan ikon milik aplikasi
    if (url.origin === self.location.origin && url.pathname.includes('/images/')) {
        e.respondWith(caches.open(VERSI).then(async (c) => (await c.match(req)) || fetch(req).then((r) => { if (r.ok) c.put(req, r.clone()); return r; })));
    }
    // Selain itu (foto bukti, data, notifikasi) tidak disimpan di HP
});
