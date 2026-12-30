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
            @if (auth()->user()->bisa('laporan.ekspor'))<div class="flex flex-wrap items-center gap-3">
                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600"><input type="checkbox" x-model="lampiran" class="h-4 w-4 accent-brand-700">Sertakan log tiap scan</label>
                <x-ui.button type="button" icon="file-text" @click="$store.preview.open({ url: pdf(), title: 'Laporan patroli' })">Pratinjau PDF</x-ui.button>
                <x-ui.button type="button" variant="secondary" icon="sheet" @click="excel()" ::disabled="proses"><span x-text="proses ? 'Menyiapkan…' : 'Unduh Excel'"></span></x-ui.button>
            </div>@endif
        </div>
        <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-5 border-t border-slate-100 pt-6 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ([['Kelengkapan', $persen($r->persen)], ['Pengecekan wajib', $angka($r->target)], ['Sudah dicek', $angka($r->tercek)], ['Terlewat', $angka($r->terlewat)], ['Temuan', $angka($r->temuan->count())]] as [$l, $n])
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
    <p class="text-sm text-slate-500">Pengecekan wajib = jumlah titik × jumlah cek tiap shift ({{ $putaranTeks }}). Shift yang masih berjalan belum dihitung.</p>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => Alpine.data('laporan', () => ({
    lampiran: false, proses: false,
    pdf() { return @js(route('laporan.cetak', $query)) + (this.lampiran ? '&lampiran=1' : ''); },
    async excel() {
        this.proses = true;
        try {
            const jawab = await fetch(@js(route('laporan.excel', $query)), { headers: { Accept: 'application/json' } });
            if (!jawab.ok) throw new Error(jawab.status);
            if (!window.XLSX) await new Promise((ok, gagal) => { const s = document.createElement('script'); s.src = 'https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.mini.min.js'; s.onload = ok; s.onerror = gagal; document.head.append(s); });
            const isi = await jawab.json(), wb = XLSX.utils.book_new();
            for (const [nama, baris] of Object.entries(isi)) {
                const ws = XLSX.utils.aoa_to_sheet(baris);
                ws['!cols'] = (baris[nama === 'Ringkasan' ? 6 : 0]).map((_, i) => ({ wch: Math.min(60, Math.max(...baris.map(b => String(b[i] ?? '').length)) + 2) }));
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
