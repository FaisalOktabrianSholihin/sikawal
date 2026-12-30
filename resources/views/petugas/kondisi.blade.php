@extends('layouts.petugas')
@section('title', 'Kondisi '.$titik->nama)
@section('tanpa-nav', '1')

@section('content')
@php $g = config("sikawal.gps.{$scan->gps}"); $waktu = \Illuminate\Support\Carbon::parse($scan->waktu); @endphp
<form method="POST" action="{{ route('petugas.simpan') }}" enctype="multipart/form-data" @submit="kirim($event)"
      x-data="kondisi({ status: @js(old('status', '')), cap: @js([$titik->nama, $waktu->translatedFormat('j M Y').' '.$waktu->format('H.i').', '.auth()->user()->name, $scan->lat ? round($scan->lat, 6).', '.round($scan->lng, 6) : 'Tanpa GPS']) })">
    @csrf
    <p class="text-sm font-semibold text-brand-700">QR terverifikasi pukul {{ $waktu->format('H.i') }}, shift {{ $patroli->shift_label }}, cek ke-{{ $scan->cek ?? 1 }}</p>
    <h1 class="mt-1 text-2xl font-extrabold">{{ $titik->nama }}</h1>
    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">
        <x-ui.badge :color="$g['warna']" dot>{{ $g['label'] }}</x-ui.badge>
        @if ($scan->jarak !== null){{ number_format($scan->jarak, 0, ',', '.') }} m dari titik @endif
    </div>
    @if ($scan->gps !== 'valid')
        <p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">{{ $scan->gps === 'luar' ? "Posisi Anda di luar radius {$titik->radius} m." : 'Lokasi HP tidak terbaca.' }} Scan tetap disimpan dan diberi tanda untuk diperiksa Danru.</p>
    @endif

    <fieldset class="mt-6"><legend class="mb-3 font-bold">Bagaimana kondisinya?</legend>
        <div class="grid grid-cols-2 gap-3">
            @foreach ([['aman', 'Aman', 'shield-check', 'peer-checked:border-brand-600 peer-checked:bg-brand-600'], ['temuan', 'Ada temuan', 'triangle-alert', 'peer-checked:border-rose-600 peer-checked:bg-rose-600']] as [$v, $l, $ic, $k])
                <label class="cursor-pointer"><input type="radio" name="status" value="{{ $v }}" x-model="status" required class="peer sr-only">
                    <span class="flex flex-col items-center gap-2 rounded-2xl border-2 border-slate-200 bg-white py-6 text-lg font-bold peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-brand-200 {{ $k }}"><i data-lucide="{{ $ic }}" class="h-9 w-9"></i>{{ $l }}</span></label>
            @endforeach
        </div>
        @error('status')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
    </fieldset>

    <div x-show="status" x-cloak class="mt-6 space-y-5">
        <div x-show="status==='temuan'" class="space-y-5">
            <x-ui.field label="Jenis temuan" name="kategori">
                <select id="kategori" name="kategori" class="field !text-base" :disabled="status!=='temuan'" :required="status==='temuan'"><option value="">Pilih jenis</option>@foreach (config('sikawal.kategori') as $k)<option @selected(old('kategori') === $k)>{{ $k }}</option>@endforeach</select>
            </x-ui.field>
            <fieldset><legend class="lbl">Tingkat bahaya</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (config('sikawal.tingkat') as $k => $t)
                        <label class="cursor-pointer"><input type="radio" name="tingkat" value="{{ $k }}" @checked(old('tingkat') === $k) :disabled="status!=='temuan'" :required="status==='temuan'" class="peer sr-only">
                            <span class="block rounded-xl border border-slate-200 bg-white py-3 text-center text-sm font-semibold peer-checked:border-slate-900 peer-checked:bg-slate-900 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-brand-200">{{ $t['label'] }}</span></label>
                    @endforeach
                </div>
                @error('tingkat')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </fieldset>
        </div>

        <div>
            <label for="catatan" class="lbl" x-text="status==='temuan' ? 'Apa yang Anda temukan? *' : 'Catatan (boleh dikosongkan)'"></label>
            <textarea id="catatan" name="catatan" rows="3" maxlength="500" class="field !text-base" :required="status==='temuan'">{{ old('catatan') }}</textarea>
            @error('catatan')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <span class="lbl">Foto bukti <span x-text="wajib() ? '*' : '(boleh dikosongkan)'"></span></span>
            <label class="block cursor-pointer overflow-hidden rounded-2xl border-2 border-dashed border-slate-300 bg-white text-center">
                <img x-show="pratinjau" x-cloak :src="pratinjau" alt="Foto bukti" class="w-full">
                <span class="flex items-center justify-center gap-2 py-5 text-sm font-semibold text-slate-600"><i data-lucide="camera" class="h-5 w-5"></i><span x-text="proses ? 'Menyiapkan foto…' : (pratinjau ? 'Ambil ulang foto' : 'Ambil foto')"></span></span>
                <input type="file" x-ref="foto" name="foto" accept="image/*" capture="environment" class="sr-only" @change="siapkan()">
            </label>
            <p x-show="kurangFoto" x-cloak class="mt-1 text-xs text-rose-700">Ambil foto bukti dulu.</p>
            @error('foto')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
        </div>

        <button :disabled="proses || terkirim" class="w-full rounded-2xl py-4 text-base font-bold text-white disabled:opacity-60" :class="status==='temuan' ? 'bg-rose-600' : 'bg-brand-600'" x-text="terkirim ? 'Mengirim…' : (status==='temuan' ? 'Kirim temuan' : 'Simpan, titik aman')"></button>
    </div>
    <a href="{{ route('petugas.beranda') }}" class="mt-4 block py-3 text-center text-sm font-semibold text-slate-500">Batal</a>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => Alpine.data('kondisi', ({ status, cap }) => ({
    status, pratinjau: '', proses: false, terkirim: false, kurangFoto: false, fotoWajib: @js($fotoWajib),
    wajib() { return this.fotoWajib || this.status === 'temuan'; },
    kirim(e) {
        if (this.proses || (this.wajib() && !this.$refs.foto.files.length)) { e.preventDefault(); this.kurangFoto = !this.proses; return; }
        this.terkirim = true;
    },
    // Kecilkan foto (hemat kuota) dan bubuhkan titik, waktu, petugas, serta koordinat di bagian bawah.
    async siapkan() {
        const f = this.$refs.foto.files[0]; this.kurangFoto = false;
        if (!f) { this.pratinjau = ''; return; }
        this.proses = true;
        try {
            const g = await createImageBitmap(f, { imageOrientation: 'from-image' }), k = Math.min(1, 1280 / Math.max(g.width, g.height));
            const c = document.createElement('canvas'); c.width = Math.round(g.width * k); c.height = Math.round(g.height * k);
            const x = c.getContext('2d'); x.drawImage(g, 0, 0, c.width, c.height);
            const u = Math.max(13, Math.round(c.width / 38)), t = u * 5.2;
            x.fillStyle = 'rgba(10,44,19,.78)'; x.fillRect(0, c.height - t, c.width, t);
            x.fillStyle = '#fff'; x.textBaseline = 'top';
            cap.forEach((b, i) => { x.font = `${i ? 500 : 800} ${u}px "Plus Jakarta Sans",sans-serif`; x.fillText(b, u, c.height - t + u * (.7 + i * 1.4), c.width - u * 2); });
            const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', .82));
            const d = new DataTransfer(); d.items.add(new File([blob], 'bukti.jpg', { type: 'image/jpeg' })); this.$refs.foto.files = d.files;
            this.pratinjau = URL.createObjectURL(blob);
        } catch (e) { this.pratinjau = URL.createObjectURL(f); }   // browser lama: kirim foto asli
        this.proses = false;
    },
})));
</script>
@endpush
