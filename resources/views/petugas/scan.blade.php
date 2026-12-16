@extends('layouts.petugas')
@section('title', 'Scan QR')

@push('head')
<script defer src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
@endpush

@section('content')
<div x-data="pemindai({ url: @js(route('petugas.validasi')) })" x-init="mulai()">
    <div class="flex items-end justify-between gap-3">
        <div><h1 class="text-2xl font-extrabold">Scan QR</h1><p class="mt-1 text-sm text-slate-500">Arahkan kamera ke stiker QR di lokasi.</p></div>
        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold" :class="{ 'bg-amber-100 text-amber-900': gps==='cari', 'bg-brand-100 text-brand-800': gps==='siap', 'bg-rose-100 text-rose-800': gps==='gagal' }">
            <i data-lucide="locate-fixed" class="h-3.5 w-3.5"></i><span x-text="gps==='siap' ? `GPS ±${Math.round(pos.akurasi)} m` : (gps==='cari' ? 'Mencari GPS' : 'GPS mati')"></span>
        </span>
    </div>

    <div class="relative mt-4 aspect-square overflow-hidden rounded-3xl bg-brand-950 text-white">
        <video x-ref="video" playsinline muted class="h-full w-full object-cover" x-show="kamera==='nyala'"></video>
        <div x-show="kamera==='nyala' && !sibuk && !pesan" class="pointer-events-none absolute inset-0">
            <svg viewBox="0 0 320 320" class="h-full w-full p-5" aria-hidden="true"><x-radar-rangka /></svg>
        </div>
        <div x-show="kamera==='tunggu'" class="absolute inset-0 grid place-items-center p-8 text-center text-sm text-brand-100">Membuka kamera. Pilih "Izinkan" bila diminta.</div>
        <div x-show="kamera==='gagal'" x-cloak class="absolute inset-0 grid place-items-center p-7 text-center">
            <div><i data-lucide="camera-off" class="mx-auto h-9 w-9 text-brand-200"></i><p class="mt-3 text-sm" x-text="alasan"></p></div>
        </div>
        <div x-show="sibuk" x-cloak class="absolute inset-0 grid place-items-center bg-brand-950/80 text-center font-semibold"><span x-text="titik ? titik + ' ditemukan' : 'Memeriksa QR…'"></span></div>
        <div x-show="pesan" x-cloak class="absolute inset-0 grid place-items-center bg-brand-950/90 p-7 text-center" role="alert">
            <div><i data-lucide="circle-alert" class="mx-auto h-10 w-10 text-amber-300"></i><p class="mt-3 font-semibold leading-relaxed" x-text="pesan"></p>
                <button type="button" @click="lagi()" class="mt-5 rounded-xl bg-white px-6 py-3 text-sm font-bold text-brand-800">Pindai lagi</button></div>
        </div>
        <button type="button" x-show="adaSenter && kamera==='nyala'" x-cloak @click="senter()" class="absolute bottom-4 right-4 grid h-12 w-12 place-items-center rounded-full" :class="senterNyala ? 'bg-amber-300 text-slate-900' : 'bg-black/50 text-white'" aria-label="Senter"><i data-lucide="flashlight" class="h-5 w-5"></i></button>
    </div>

    <label class="mt-4 flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white py-3.5 text-sm font-semibold text-slate-700">
        <i data-lucide="image" class="h-5 w-5"></i>Kamera bermasalah? Foto QR-nya
        <input type="file" accept="image/*" capture="environment" class="sr-only" @change="dariFoto($event)">
    </label>
    <p x-show="gps==='gagal'" x-cloak class="mt-3 text-sm text-rose-700">Lokasi tidak terbaca. Nyalakan GPS dan izinkan akses lokasi untuk situs ini. <button type="button" @click="lacak()" class="font-bold underline">Coba lagi</button></p>

    @if ($simulasi->isNotEmpty())
        <div class="mt-6 rounded-2xl border border-dashed border-brand-300 bg-brand-50/60 p-4">
            <label for="simulasi" class="text-sm font-semibold text-brand-900">Uji coba: simulasi scan tanpa stiker QR</label>
            <div class="mt-3 flex gap-2">
                <select id="simulasi" x-ref="simulasi" class="field min-w-0">@foreach ($simulasi as $t)<option value="SIKAWAL:{{ $t->token }}" data-lat="{{ $t->lat }}" data-lng="{{ $t->lng }}">{{ $t->nama }}</option>@endforeach</select>
                <button type="button" @click="simulasi()" class="shrink-0 rounded-xl bg-brand-700 px-4 text-sm font-bold text-white">Simulasikan</button>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => Alpine.data('pemindai', ({ url }) => ({
    kamera: 'tunggu', alasan: '', gps: 'cari', pos: {}, sibuk: false, pesan: '', titik: '', adaSenter: false, senterNyala: false, track: null, pantau: null, tolak: '', tunggu: 0,

    mulai() { this.lacak(); this.bukaKamera(); },

    lacak() {
        if (!navigator.geolocation || !window.isSecureContext) { this.gps = 'gagal'; return; }
        if (this.pantau !== null) navigator.geolocation.clearWatch(this.pantau);
        if (this.gps !== 'siap') this.gps = 'cari';
        this.pantau = navigator.geolocation.watchPosition(
            p => { this.pos = { lat: p.coords.latitude, lng: p.coords.longitude, akurasi: p.coords.accuracy }; this.gps = 'siap'; },
            () => { if (this.gps !== 'siap') this.gps = 'gagal'; },
            { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 });
    },

    async bukaKamera() {
        if (!window.isSecureContext || !navigator.mediaDevices) {
            this.kamera = 'gagal'; this.alasan = 'Browser hanya mengizinkan kamera pada alamat https://. Buka SIKAWAL lewat https, atau pakai tombol foto di bawah.'; return;
        }
        try {
            const s = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 } }, audio: false });
            this.track = s.getVideoTracks()[0];
            this.adaSenter = !!(this.track.getCapabilities && this.track.getCapabilities().torch);
            this.$refs.video.srcObject = s; await this.$refs.video.play();
            this.kamera = 'nyala'; this.putar();
        } catch (e) {
            this.kamera = 'gagal';
            this.alasan = e.name === 'NotAllowedError' ? 'Izin kamera ditolak. Izinkan kamera untuk situs ini di pengaturan browser, lalu muat ulang halaman.' : 'Kamera tidak bisa dibuka. Tutup aplikasi lain yang memakai kamera, atau pakai tombol foto di bawah.';
        }
    },

    async senter() { try { await this.track.applyConstraints({ advanced: [{ torch: !this.senterNyala }] }); this.senterNyala = !this.senterNyala; } catch (e) { this.adaSenter = false; } },

    async putar() {
        const v = this.$refs.video;
        if (!this.sibuk && !this.pesan && v.videoWidth) {
            const isi = this.baca(v, v.videoWidth, v.videoHeight, 720);
            if (isi && !(isi === this.tolak && Date.now() < this.tunggu)) this.kirim(isi);
        }
        setTimeout(() => this.putar(), 160);
    },

    baca(sumber, w, h, maks) {
        if (!window.jsQR) return null;
        const k = Math.min(1, maks / Math.max(w, h)), c = this._c || (this._c = document.createElement('canvas'));
        c.width = Math.round(w * k); c.height = Math.round(h * k);
        const g = c.getContext('2d', { willReadFrequently: true }); g.drawImage(sumber, 0, 0, c.width, c.height);
        const hasil = jsQR(g.getImageData(0, 0, c.width, c.height).data, c.width, c.height);
        return hasil && hasil.data ? hasil.data : null;
    },

    async dariFoto(e) {
        const f = e.target.files[0]; e.target.value = ''; if (!f) return;
        try {
            const g = await createImageBitmap(f);
            const isi = this.baca(g, g.width, g.height, 1400) || this.baca(g, g.width, g.height, 700);
            isi ? this.kirim(isi) : this.pesan = 'QR tidak terbaca di foto. Ambil lebih dekat dan pastikan tidak buram.';
        } catch (err) { this.pesan = 'Foto tidak bisa dibuka. Ambil ulang fotonya.'; }
    },

    simulasi() { const o = this.$refs.simulasi.selectedOptions[0]; this.kirim(o.value, { lat: +o.dataset.lat, lng: +o.dataset.lng, akurasi: 8 }); },

    async kirim(token, pos = this.pos) {
        if (this.sibuk) return;
        this.sibuk = true; this.pesan = ''; if (navigator.vibrate) navigator.vibrate(80);
        try {
            const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ token: token.slice(0, 200), ...pos }) });
            const d = await r.json().catch(() => ({}));
            if (r.ok && d.url) { this.titik = d.titik; location.href = d.url; return; }
            this.pesan = d.pesan || (r.status === 419 ? 'Sesi berakhir. Muat ulang halaman ini.' : 'QR tidak bisa diperiksa. Coba lagi.');
        } catch (e) { this.pesan = 'Tidak ada sambungan internet. Cari sinyal, lalu pindai lagi.'; }
        this.tolak = token; this.sibuk = false;
    },

    // QR yang baru ditolak diabaikan 4 detik, memberi waktu untuk mengarahkan kamera ke QR lain
    lagi() { this.pesan = ''; this.tunggu = Date.now() + 4000; },
    destroy() { this.track && this.track.stop(); },
})));
// Kembali dengan tombol Back: muat ulang agar kamera dan status segar
window.addEventListener('pageshow', e => e.persisted && location.reload());
</script>
@endpush
