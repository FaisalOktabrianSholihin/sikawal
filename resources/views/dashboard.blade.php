@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', 'Kondisi patroli saat ini, diperbarui otomatis setiap 30 detik')

@section('content')
@php $cek = $progres->where('lengkap', true)->count(); $sisa = $progres->count() - $cek; $desimal = fn ($n) => $n === null ? '-' : rtrim(rtrim(number_format($n, 1, ',', '.'), '0'), ','); @endphp
<div class="space-y-6">
    {{-- Isi #live diganti otomatis oleh skrip di bawah --}}
    <div id="live" class="space-y-6">
        <section class="relative overflow-hidden rounded-3xl p-6 text-white sm:p-8" style="background:linear-gradient(120deg,var(--b950),var(--b800))">
            <div class="flex flex-col items-center gap-8 md:flex-row md:justify-between">
                <div class="w-full min-w-0 flex-1">
                    <p class="text-brand-200">{{ $shift->tanggal->translatedFormat('l, j F Y') }}</p>
                    <h2 class="mt-1 text-3xl font-extrabold sm:text-4xl">Shift {{ $shift->label }}, <span class="whitespace-nowrap">{{ $shift->jam }}</span></h2>
                    <p class="mt-3 max-w-md text-brand-100">
                        @if ($progres->isEmpty())<strong class="text-white">Belum ada titik patroli.</strong> Tambahkan lewat menu Titik Patroli & QR.
                        @elseif ($sisa)<strong class="text-white">{{ $sisa }} titik belum lengkap.</strong> Sudah {{ $progres->sum('dicek') }} dari {{ $progres->sum('wajib') }} pengecekan (tiap titik {{ $shift->jumlah_putaran }} kali). Shift berakhir {{ $shift->selesai_pada->diffForHumans(now(), ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2, 'minimumUnit' => 'minute', 'join' => ' ']) }} lagi.
                        @else <strong class="text-white">Semua titik sudah dicek {{ $shift->jumlah_putaran }} kali</strong> pada shift ini.@endif
                    </p>
                    <dl class="mt-6 text-sm"><dt class="text-brand-200">Petugas shift ini</dt>
                        <dd class="mt-2 flex flex-wrap gap-2">
                            @forelse ($petugas as $p)<span class="rounded-full bg-white/10 px-3 py-1.5 font-semibold ring-1 ring-white/20">{{ $p->name }}</span>@empty<span>Belum ada yang memulai patroli</span>@endforelse
                        </dd>
                    </dl>
                </div>
                <x-radar :progres="$progres" class="w-64 shrink-0 sm:w-72" />
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-5">
            <x-ui.card title="Titik patroli shift ini" :subtitle="$cek.' dari '.$progres->count().' titik sudah dicek '.$shift->jumlah_putaran.' kali'" icon="map-pinned" :flush="true" class="xl:col-span-3">
                <ul class="grid sm:grid-cols-2">
                    @foreach ($progres as $p)
                        <li class="flex items-center gap-3 border-b border-slate-100 px-6 py-3.5">
                            <span class="w-10 shrink-0 text-sm font-semibold tabular-nums {{ $p->scan ? 'text-slate-700' : 'text-slate-400' }}">{{ $p->scan ? $p->scan->waktu->format('H.i') : '--.--' }}</span>
                            <span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold">{{ $p->titik->nama }}</span><span class="block truncate text-xs text-slate-500">{{ $p->scan->petugas->name ?? 'Area '.$p->titik->area }}</span></span>
                            <x-putaran :p="$p" />
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>

            <x-ui.card title="Perlu ditindaklanjuti" :subtitle="$jumlahTemuan.' temuan belum selesai'" icon="siren" color="rose" :flush="true" class="xl:col-span-2">
                @forelse ($temuan as $t)
                    @php $st = config("sikawal.status_temuan.{$t->status}"); @endphp
                    <a @if (auth()->user()->bisa('temuan.lihat')) href="{{ route('temuan.show', $t->id) }}" @endif class="block border-b border-slate-100 px-6 py-4 hover:bg-slate-50">
                        <div class="flex items-center justify-between gap-3"><span class="truncate text-sm font-semibold">{{ $t->titik->nama }}</span><x-ui.badge :color="$st['warna']" dot>{{ $st['label'] }}</x-ui.badge></div>
                        <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $t->catatan }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $t->petugas->name }}, {{ $t->waktu->diffForHumans() }}</p>
                    </a>
                @empty
                    <x-ui.empty icon="shield-check" title="Tidak ada temuan yang menunggu" />
                @endforelse
                @if ($jumlahTemuan > 5 && auth()->user()->bisa('temuan.lihat'))<a href="{{ route('temuan.index') }}" class="block px-6 py-3.5 text-center text-sm font-semibold text-brand-700 hover:bg-brand-50">Lihat semua</a>@endif
            </x-ui.card>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-5">
        <x-ui.card title="Kelengkapan patroli 14 hari terakhir" subtitle="Persentase pengecekan yang dilakukan dari semua pengecekan wajib (titik × jumlah cek)" icon="chart-column" class="xl:col-span-3">
            <div class="h-64"><canvas id="grafik" role="img" aria-label="Grafik batang kelengkapan patroli per hari"></canvas></div>
            <details class="mt-4 text-sm"><summary class="cursor-pointer font-semibold text-brand-700">Lihat sebagai tabel</summary>
                <table class="mt-3 w-full text-left"><thead class="text-slate-500"><tr><th class="py-1 font-medium">Tanggal</th><th class="text-right font-medium">Dicek</th><th class="text-right font-medium">Wajib</th><th class="text-right font-medium">Kelengkapan</th></tr></thead>
                    <tbody>@foreach ($grafik as $g)<tr class="border-t border-slate-100 tabular-nums"><td class="py-1.5">{{ $g['label'] }}</td><td class="text-right">{{ $g['tercek'] }}</td><td class="text-right">{{ $g['target'] }}</td><td class="text-right">{{ $desimal($g['persen']) }}%</td></tr>@endforeach</tbody></table>
            </details>
        </x-ui.card>
        <x-ui.card title="Bulan ini" :subtitle="now()->translatedFormat('F Y').', shift yang sudah selesai'" icon="calendar-check" class="xl:col-span-2">
            <dl class="divide-y divide-slate-100 text-sm">
                @foreach ([['Kelengkapan patroli', $desimal($bulan->persen).'%'], ['Pengecekan dilakukan', number_format($bulan->tercek, 0, ',', '.').' dari '.number_format($bulan->target, 0, ',', '.')], ['Pengecekan terlewat', number_format($bulan->terlewat, 0, ',', '.')], ['Temuan dilaporkan', $bulanTemuan], ['Scan di luar radius atau tanpa GPS', $bulanLuar]] as [$l, $n])
                    <div class="flex items-baseline justify-between gap-4 py-3.5 first:pt-0"><dt class="text-slate-600">{{ $l }}</dt><dd class="{{ $loop->first ? 'text-2xl' : 'text-base' }} font-extrabold tabular-nums">{{ $n }}</dd></div>
                @endforeach
            </dl>
            @if (auth()->user()->bisa('laporan.lihat'))<x-ui.button :href="route('laporan.index')" variant="secondary" icon="file-chart-column" class="mt-3 w-full">Buka laporan bulan ini</x-ui.button>@endif
        </x-ui.card>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const grafik = @json($grafik), gaya = getComputedStyle(document.documentElement);
    Chart.defaults.font.family = @js(config('ui.font')) + ', sans-serif';
    new Chart(document.getElementById('grafik'), {
        type: 'bar',
        data: { labels: grafik.map(g => g.label), datasets: [{ data: grafik.map(g => g.persen), backgroundColor: gaya.getPropertyValue('--b600'), hoverBackgroundColor: gaya.getPropertyValue('--b800'), borderRadius: { topLeft: 4, topRight: 4 }, maxBarThickness: 24 }] },
        options: {
            maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false }, tooltip: { displayColors: false, callbacks: { label: c => `${String(c.raw).replace('.', ',')}% (${grafik[c.dataIndex].tercek} dari ${grafik[c.dataIndex].target} pengecekan)` } } },
            scales: { y: { min: 0, max: 100, ticks: { stepSize: 25, callback: v => v + '%', color: '#64748b' }, grid: { color: '#eef2f0' }, border: { display: false } }, x: { grid: { display: false }, ticks: { color: '#64748b', maxRotation: 0, autoSkipPadding: 12 } } },
        },
    });
    setInterval(async () => {
        if (document.hidden) return;
        try {
            const r = await fetch(location.href);
            if (!r.ok || r.redirected) return;
            const baru = new DOMParser().parseFromString(await r.text(), 'text/html').getElementById('live');
            if (baru) { document.getElementById('live').innerHTML = baru.innerHTML; lucide.createIcons(); }
        } catch (e) { /* coba lagi pada putaran berikutnya */ }
    }, 30000);
</script>
@endpush
