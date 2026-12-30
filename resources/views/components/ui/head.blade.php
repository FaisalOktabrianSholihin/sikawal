@props(['title' => null, 'charts' => true])
@php
    $brand = config('ui.brand');
    $font  = config('ui.font', 'Plus Jakarta Sans');
    $vars  = collect($brand)->map(fn ($v, $k) => "--b{$k}:{$v}")->implode(';') . ';--lime:' . config('ui.lime');
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ?: config('ui.name') }}</title>
<meta name="theme-color" content="{{ $brand[800] }}">
<link rel="icon" type="image/png" href="{{ asset(config('ui.logo.pin')) }}">
<link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ config('ui.name') }}">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<script>
    // Aplikasi bisa di-install (PWA). Butuh https, kecuali di localhost.
    if ('serviceWorker' in navigator) addEventListener('load', () => navigator.serviceWorker.register(@js(asset('sw.js'))).catch(() => {}));
    addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); window.__pasang = e; document.dispatchEvent(new Event('pasang-siap')); });
    document.addEventListener('alpine:init', () => {
        const mandiri = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
        const ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        Alpine.store('pasang', {
            bisa: !!window.__pasang, ios: ios && !mandiri, mandiri, petunjuk: false,
            get tampil() { return !this.mandiri && (this.bisa || this.ios); },
            async pasang() {
                if (window.__pasang) {
                    window.__pasang.prompt();
                    const { outcome } = await window.__pasang.userChoice;
                    window.__pasang = null; this.bisa = false;
                    if (outcome === 'accepted') this.mandiri = true;
                } else if (this.ios) { this.petunjuk = true; setTimeout(() => lucide.createIcons(), 0); }
            },
        });
        document.addEventListener('pasang-siap', () => { Alpine.store('pasang').bisa = true; });
        addEventListener('appinstalled', () => { Alpine.store('pasang').mandiri = true; });
    });
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family={{ str_replace(' ', '+', $font) }}:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config = { theme: { extend: { fontFamily: { sans: [@js($font), 'ui-sans-serif', 'system-ui', 'sans-serif'] }, colors: { brand: @js($brand), lime2: @js(config('ui.lime')) } } } }</script>
<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
@if ($charts)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endif
<script>
    document.addEventListener('alpine:init', () => {
        // Dialog konfirmasi: <form data-confirm="..." data-judul="..." data-tombol="..." data-tipe="bahaya|info">
        Alpine.store('dialog', {
            show: false, judul: '', pesan: '', tombol: 'Ya, lanjutkan', tipe: 'bahaya', form: null,
            buka(form) {
                this.form = form;
                this.judul = form.dataset.judul || 'Konfirmasi';
                this.pesan = form.dataset.confirm || 'Yakin ingin melanjutkan?';
                this.tombol = form.dataset.tombol || 'Ya, lanjutkan';
                this.tipe = form.dataset.tipe || 'bahaya';
                this.show = true;
            },
            batal() { this.show = false; this.form = null; },
            ya() { const f = this.form; this.show = false; this.form = null; if (f) { f.dataset.confirmed = '1'; f.requestSubmit ? f.requestSubmit() : f.submit(); } }
        });
        // Pratinjau (iframe): $store.preview.open({url, raw, title, ping})  ping = URL POST opsional (mis. catat log)
        Alpine.store('preview', {
            show: false, url: '', raw: '', title: '', loading: false,
            open(o) {
                this.url = o.url; this.raw = o.raw || o.url; this.title = o.title || ''; this.show = true; this.loading = true;
                if (o.ping) fetch(o.ping, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } }).catch(() => {});
            },
            close() { this.show = false; this.url = ''; }
        });
        // Toast dari JS: $store.toast.push('Tersimpan', 'sukses' | 'gagal' | 'info')
        Alpine.store('toast', {
            items: [],
            push(pesan, tipe = 'sukses') { const id = Date.now() + Math.random(); this.items.push({ id, pesan, tipe }); setTimeout(() => this.hapus(id), 4500); },
            hapus(id) { this.items = this.items.filter(i => i.id !== id); }
        });
    });
</script>
<script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.14.8/dist/cdn.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
<style>
    :root{ {!! $vars !!} }
    [x-cloak]{display:none!important}
    body{background:color-mix(in srgb,var(--b50) 55%,white)}
    .nav-link{display:flex;align-items:center;gap:.75rem;border-radius:.75rem;padding:.55rem .75rem;font-size:.875rem;font-weight:500;color:var(--b200);transition:.15s}
    .nav-link:hover{background:rgba(255,255,255,.08);color:#fff}
    .nav-link.active{background:linear-gradient(90deg,rgba(255,255,255,.20),rgba(255,255,255,.07));color:#fff;box-shadow:inset 3px 0 0 var(--b400)}
    .nav-label{padding:.25rem .75rem;margin:1.1rem 0 .35rem;font-size:.65rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--b300)}
    .field{width:100%;min-height:2.875rem;border-radius:.75rem;border:1px solid #e2e8f0;background:#fff;padding:.65rem .9rem;font-size:.875rem;outline:none;transition:.15s}
    .field:focus{border-color:var(--b500);box-shadow:0 0 0 4px color-mix(in srgb,var(--b500) 14%,transparent)}
    .field.err{border-color:#fb7185}
    .lbl{display:block;margin-bottom:.35rem;font-size:.8rem;font-weight:600;color:#334155}
    a:focus-visible,button:focus-visible,summary:focus-visible{outline:3px solid var(--lime);outline-offset:2px}
    .sidebar-scroll::-webkit-scrollbar{width:6px}.sidebar-scroll::-webkit-scrollbar-thumb{background:rgba(255,255,255,.15);border-radius:9px}
</style>
