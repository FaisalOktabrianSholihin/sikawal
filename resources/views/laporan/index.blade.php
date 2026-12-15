@extends('layouts.app')
@section('title', 'Laporan')
@section('subtitle', 'Rekapitulasi patroli untuk audit internal dan eksternal')

@section('content')
@php
    $angka = fn ($n) => number_format($n, 0, ',', '.');
    $persen = fn ($n) => $n === null ? '-' : rtrim(rtrim(number_format($n, 1, ',', '.'), '0'), ',').'%';
    $rentang = $f->dari->translatedFormat('j F Y').' sampai '.$f->sampai->translatedFormat('j F Y');
    $query = array_filter(['dari' => $f->dari->toDateString(), 'sampai' => $f->sampai->toDateString(), 'shift' => $f->shift, 'titik' => $f->titik]);
    $bulanLalu = today()->startOfMonth()->subMonth();
@endphp
<div class="space-y-6" x-data="laporan()">
    <div class="space-y-3">
        <div class="flex flex-wrap gap-2 text-sm font-semibold">
            @foreach ([['Bulan ini', today()->startOfMonth(), today()], [$bulanLalu->translatedFormat('F Y'), $bulanLalu, $bulanLalu->copy()->endOfMonth()]] as [$l, $a, $b])
                @php $on = $f->dari->isSameDay($a) && $f->sampai->isSameDay($b); @endphp
                <a href="{{ route('laporan.index', ['dari' => $a->toDateString(), 'sampai' => $b->toDateString()] + array_filter(['shift' => $f->shift, 'titik' => $f->titik])) }}" class="rounded-full border px-4 py-2 {{ $on ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300' }}">{{ $l }}</a>
            @endforeach
        </div>
        <x-filter-periode :f="$f" :titik="$titik" :shift="$shift" tombol="Tampilkan" />
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-5">
            <div><h2 class="text-xl font-extrabold">{{ $rentang }}</h2><p class="mt-1 text-sm text-slate-500">{{ $namaShift }}, {{ mb_strtolower($namaTitik) === 'semua titik' ? 'semua titik' : $namaTitik }}</p></div>
            <div class="flex flex-wrap items-center gap-3">
                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600"><input type="checkbox" x-model="lampiran" class="h-4 w-4 accent-brand-700">Sertakan log tiap scan</label>
                <x-ui.button type="button" icon="file-text" @click="$store.preview.open({ url: pdf(), title: 'Laporan patroli' })">Pratinjau PDF</x-ui.button>
                <x-ui.button type="button" variant="secondary" icon="sheet" @click="excel()" ::disabled="proses"><span x-text="proses ? 'Menyiapkan…' : 'Unduh Excel'"></span></x-ui.button>
            </div>
        </div>
        <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-5 border-t border-slate-100 pt-6 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ([['Kelengkapan', $persen($r->persen)], ['Titik wajib dicek', $angka($r->target)], ['Sudah dicek', $angka($r->tercek)], ['Terlewat', $angka($r->terlewat)], ['Temuan', $angka($r->temuan->count())]] as [$l, $n])
                <div><dt class="text-sm text-slate-500">{{ $l }}</dt><dd class="mt-1 text-2xl font-extrabold tabular-nums">{{ $n }}</dd></div>
            @endforeach
        </dl>
    </section>

    <section><h3 class="mb-3 font-bold">Rekap per titik</h3>
        <x-ui.table>
            <x-slot:head><th class="px-5 py-3.5">Titik</th>@foreach (['Wajib', 'Dicek', 'Terlewat', 'Temuan'] as $h)<th class="px-5 py-3.5 text-right">{{ $h }}</th>@endforeach<th class="w-64 px-5 py-3.5">Kelengkapan</th></x-slot:head>
            @foreach ($r->perTitik as $b)
                <tr><td class="whitespace-nowrap px-5 py-3 font-semibold">{{ $b->titik->nama }}</td>
                    @foreach ([$b->target, $b->tercek, $b->terlewat, $b->temuan] as $n)<td class="px-5 py-3 text-right tabular-nums">{{ $angka($n) }}</td>@endforeach
                    <td class="px-5 py-3"><div class="flex items-center gap-3"><div class="h-2 min-w-[5rem] flex-1 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand-600" style="width:{{ $b->persen ?? 0 }}%"></div></div><span class="w-14 text-right font-semibold tabular-nums">{{ $persen($b->persen) }}</span></div></td></tr>
            @endforeach
        </x-ui.table>
    </section>

    <section><h3 class="mb-3 font-bold">Rekap per petugas</h3>
        @if ($r->perPetugas->isEmpty())<x-ui.card><x-ui.empty icon="users" title="Belum ada scan pada periode ini" /></x-ui.card>@else
        <x-ui.table>
            <x-slot:head><th class="px-5 py-3.5">Petugas</th>@foreach (['Shift dijalani', 'Scan', 'Temuan', 'GPS bermasalah'] as $h)<th class="px-5 py-3.5 text-right">{{ $h }}</th>@endforeach</x-slot:head>
            @foreach ($r->perPetugas as $b)<tr><td class="whitespace-nowrap px-5 py-3"><span class="font-semibold">{{ $b->petugas->name }}</span><span class="block text-xs text-slate-500">{{ $b->petugas->nip }}</span></td>@foreach ([$b->hari, $b->scan, $b->temuan, $b->luar] as $n)<td class="px-5 py-3 text-right tabular-nums">{{ $angka($n) }}</td>@endforeach</tr>@endforeach
        </x-ui.table>@endif
    </section>
    <p class="text-sm text-slate-500">Shift yang masih berjalan belum dihitung dalam kelengkapan.</p>
</div>
@endsection

@push('scripts')
@php
    $lembar = [
        'Ringkasan' => [['LAPORAN PATROLI SIKAWAL'], ['Periode', $rentang], ['Shift', $namaShift], ['Titik', $namaTitik], [], ['Kelengkapan (%)', $r->persen], ['Titik wajib dicek', $r->target], ['Sudah dicek', $r->tercek], ['Terlewat', $r->terlewat], ['Temuan', $r->temuan->count()], ['GPS bermasalah', $r->luar]],
        'Rekap Titik' => [['Kode', 'Titik', 'Area', 'Wajib', 'Dicek', 'Terlewat', 'Kelengkapan (%)', 'Temuan'], ...$r->perTitik->map(fn ($b) => [$b->titik->kode, $b->titik->nama, $b->titik->area, $b->target, $b->tercek, $b->terlewat, $b->persen, $b->temuan])],
        'Rekap Petugas' => [['NIP', 'Petugas', 'Shift dijalani', 'Scan', 'Temuan', 'GPS bermasalah'], ...$r->perPetugas->map(fn ($b) => [$b->petugas->nip, $b->petugas->name, $b->hari, $b->scan, $b->temuan, $b->luar])],
        'Temuan' => [['Nomor', 'Waktu', 'Titik', 'Jenis', 'Bahaya', 'Uraian', 'Petugas', 'Status', 'Tindak lanjut terakhir'], ...$r->temuan->map(fn ($t) => [$t->kode, $t->waktu->format('Y-m-d H:i'), $t->titik->nama, $t->kategori, config("sikawal.tingkat.{$t->tingkat}.label"), $t->catatan, $t->petugas->name, config("sikawal.status_temuan.{$t->status}.label"), $t->riwayat->last()->catatan])],
        'Log Scan' => [['Tanggal shift', 'Waktu scan', 'Shift', 'Kode', 'Titik', 'Petugas', 'Kondisi', 'Lokasi', 'Jarak (m)', 'Catatan'], ...$r->scan->map(fn ($s) => [$s->tanggal->format('Y-m-d'), $s->waktu->format('Y-m-d H:i'), $s->shift_label, $s->titik->kode, $s->titik->nama, $s->petugas->name, $s->status === 'temuan' ? 'Ada temuan' : 'Aman', config("sikawal.gps.{$s->gps}.label"), $s->jarak, $s->catatan])],
    ];
@endphp
<script>
document.addEventListener('alpine:init', () => Alpine.data('laporan', () => ({
    lampiran: false, proses: false,
    pdf() { return @js(route('laporan.cetak', $query)) + (this.lampiran ? '&lampiran=1' : ''); },
    async excel() {
        this.proses = true;
        try {
            if (!window.XLSX) await new Promise((ok, gagal) => { const s = document.createElement('script'); s.src = 'https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.mini.min.js'; s.onload = ok; s.onerror = gagal; document.head.append(s); });
            const isi = @json($lembar), wb = XLSX.utils.book_new();
            for (const [nama, baris] of Object.entries(isi)) {
                const ws = XLSX.utils.aoa_to_sheet(baris);
                ws['!cols'] = (baris[nama === 'Ringkasan' ? 5 : 0]).map((_, i) => ({ wch: Math.min(60, Math.max(...baris.map(b => String(b[i] ?? '').length)) + 2) }));
                if (nama !== 'Ringkasan') ws['!autofilter'] = { ref: ws['!ref'] };
                XLSX.utils.book_append_sheet(wb, ws, nama);
            }
            XLSX.writeFile(wb, @js("Laporan Patroli {$f->dari->format('Y-m-d')} sd {$f->sampai->format('Y-m-d')}.xlsx"));
        } catch (e) { this.$store.toast.push('Excel gagal dibuat. Periksa sambungan internet, lalu coba lagi.', 'gagal'); }
        this.proses = false;
    },
})));
</script>
@endpush
