@extends('layouts.app')
@section('title', 'Titik Patroli & QR')
@section('subtitle', 'Lokasi yang wajib dicek setiap shift')

@section('content')
@php
    $kelola = auth()->user()->bisa('titik.kelola');
    $lama = $errors->any() ? ['id' => old('_id'), 'nama' => old('nama'), 'area' => old('area'), 'urutan' => old('urutan'), 'lat' => old('lat'), 'lng' => old('lng'), 'radius' => old('radius'), 'aktif' => (bool) old('aktif')] : null;
    $kosong = ['id' => null, 'nama' => '', 'area' => '', 'urutan' => ($titik->max('urutan') ?? 0) + 1, 'lat' => '', 'lng' => '', 'radius' => $radius, 'aktif' => true];
@endphp
<div class="space-y-5" x-data="titik(@js($kosong), @js($lama))">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">{{ $titik->where('aktif', true)->count() }} titik aktif dari {{ $titik->count() }} titik</p>
        <div class="flex flex-wrap gap-3"><x-ui.button :href="route('titik.cetak')" target="_blank" variant="secondary" icon="printer">Cetak semua QR</x-ui.button>@if ($kelola)<x-ui.button type="button" icon="plus" @click="buka(kosong)">Tambah titik</x-ui.button>@endif</div>
    </div>
    @if ($titik->isEmpty())<x-ui.card><x-ui.empty icon="map-pin" title="Belum ada titik patroli" text="Tambahkan lokasi yang wajib dicek, lalu cetak QR-nya." /></x-ui.card>@else
    <x-ui.table>
        <x-slot:head>@foreach (['Urutan', 'Titik', 'Area', 'Koordinat', 'Radius', 'Status', ''] as $h)<th class="px-5 py-3.5">{{ $h }}</th>@endforeach</x-slot:head>
        @foreach ($titik as $t)
            @php
                $qr = ['id' => $t->id, 'nama' => $t->nama, 'kode' => $t->kode, 'isi' => 'SIKAWAL:'.$t->token, 'aktif' => $t->aktif, 'ganti' => route('titik.qr', $t->id), 'cetak' => route('titik.cetak', ['id' => $t->id, 'per' => 1])];
                $isi = $t->only(['id', 'nama', 'area', 'urutan', 'lat', 'lng', 'radius', 'aktif']);
            @endphp
            <tr class="hover:bg-slate-50/70">
                <td class="px-5 py-3 tabular-nums">{{ $t->urutan }}</td>
                <td class="px-5 py-3"><span class="whitespace-nowrap font-semibold">{{ $t->nama }}</span><span class="block text-xs text-slate-500">{{ $t->kode }}</span></td>
                <td class="px-5 py-3">{{ $t->area }}</td>
                <td class="whitespace-nowrap px-5 py-3"><a href="https://www.google.com/maps?q={{ $t->lat }},{{ $t->lng }}" target="_blank" rel="noopener" class="tabular-nums text-brand-700 hover:underline">{{ $t->lat }}, {{ $t->lng }}</a></td>
                <td class="whitespace-nowrap px-5 py-3 tabular-nums">{{ $t->radius }} m</td>
                <td class="px-5 py-3"><x-ui.badge :color="$t->aktif ? 'emerald' : 'slate'" dot>{{ $t->aktif ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></td>
                <td class="px-5 py-3"><div class="flex justify-end gap-1">
                    <x-ui.icon-button icon="qr-code" color="brand" :title="'Lihat QR '.$t->nama" @click="lihat({{ \Illuminate\Support\Js::from($qr) }})" />
                    @if ($kelola)<x-ui.icon-button icon="pencil" color="teal" :title="'Ubah '.$t->nama" @click="buka({{ \Illuminate\Support\Js::from($isi) }})" />@endif
                </div></td>
            </tr>
        @endforeach
    </x-ui.table>@endif

    <x-ui.modal name="form" title="Data titik patroli" icon="map-pin">
        <form id="form-titik" method="POST" :action="f.id ? @js(url('/titik')) + '/' + f.id : @js(route('titik.store'))" class="flex flex-col gap-4">@csrf
            <input type="hidden" name="_method" value="PUT" :disabled="!f.id"><input type="hidden" name="_id" :value="f.id">
            <x-ui.field label="Nama titik" name="nama" required maxlength="80" x-model="f.nama" placeholder="Contoh: Ruang Panel Listrik" />
            <div class="grid grid-cols-2 gap-4"><x-ui.field label="Area" name="area" required maxlength="60" x-model="f.area" /><x-ui.field label="Urutan patroli" name="urutan" type="number" min="1" required x-model="f.urutan" /></div>
            <div class="grid grid-cols-2 gap-4"><x-ui.field label="Latitude" name="lat" inputmode="text" required x-model="f.lat" /><x-ui.field label="Longitude" name="lng" inputmode="text" required x-model="f.lng" /></div>
            <button type="button" @click="lokasi()" class="inline-flex items-center gap-2 text-sm font-semibold text-brand-700 hover:underline"><i data-lucide="locate-fixed" class="h-4 w-4"></i><span x-text="cari ? 'Membaca lokasi…' : 'Ambil dari lokasi saya sekarang'"></span></button>
            <x-ui.field label="Radius yang diizinkan (meter)" name="radius" type="number" min="5" max="500" required x-model="f.radius" hint="Di dalam ruangan GPS bisa meleset 20 sampai 50 m, jadi jangan terlalu kecil." />
            <label class="flex items-center gap-2.5 text-sm font-semibold"><input type="checkbox" name="aktif" value="1" x-model="f.aktif" class="h-4 w-4 accent-brand-700">Wajib dicek setiap shift</label>
        </form>
        <x-slot:footer><x-ui.button type="button" variant="secondary" @click="$dispatch('close-modal','form')">Batal</x-ui.button><x-ui.button form="form-titik">Simpan</x-ui.button></x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="qr" title="QR titik" icon="qr-code" size="max-w-sm">
        <div class="text-center"><div class="mx-auto w-56 [&_svg]:h-auto [&_svg]:w-full" x-html="svg"></div><p class="mt-3 text-lg font-extrabold" x-text="q.nama"></p><p class="text-sm text-slate-500" x-text="q.kode"></p>
            <a :href="q.cetak" x-show="q.aktif" target="_blank" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 py-3 text-sm font-bold text-white hover:bg-brand-700"><i data-lucide="printer" class="h-4 w-4"></i>Cetak QR ini</a>
            @if ($kelola)<form method="POST" :action="q.ganti" class="mt-3" data-judul="Ganti QR?" data-confirm="QR lama langsung tidak berlaku. Stiker di lokasi harus diganti dengan yang baru." data-tombol="Ganti QR">@csrf<button class="w-full py-2 text-sm font-semibold text-rose-700 hover:underline">Ganti dengan QR baru</button></form>@endif</div>
    </x-ui.modal>
</div>
@endsection

@push('head')<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>@endpush
@push('scripts')
<script>
document.addEventListener('alpine:init', () => Alpine.data('titik', (kosong, lama) => ({
    kosong, f: lama || { ...kosong }, q: {}, svg: '', cari: false,
    init() { if (lama) this.$nextTick(() => this.$dispatch('open-modal', 'form')); },
    buka(d) { this.f = { ...d }; this.$dispatch('open-modal', 'form'); },
    lihat(d) { this.q = d; const k = qrcode(0, 'Q'); k.addData(d.isi); k.make(); this.svg = k.createSvgTag({ scalable: true, margin: 2 }); this.$dispatch('open-modal', 'qr'); },
    lokasi() {
        const gagal = () => { this.cari = false; this.$store.toast.push('Lokasi tidak terbaca. Izinkan akses lokasi dan buka lewat https.', 'gagal'); };
        if (!navigator.geolocation || !window.isSecureContext) return gagal();
        this.cari = true;
        navigator.geolocation.getCurrentPosition(p => { this.f.lat = p.coords.latitude.toFixed(6); this.f.lng = p.coords.longitude.toFixed(6); this.cari = false; }, gagal, { enableHighAccuracy: true, timeout: 15000 });
    },
})));
</script>
@endpush
