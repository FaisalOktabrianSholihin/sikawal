@extends('layouts.petugas')
@section('title', 'Patroli')

@section('content')
@php
    $berikut = \App\Support\Shift::berikutnya($progres);
    $wajib = $progres->sum('wajib');
    $sudah = $progres->sum('dicek');
    $sisa = $wajib - $sudah;
@endphp
<section class="rounded-3xl p-5 text-white" style="background:linear-gradient(160deg,var(--b800),var(--b950))">
    <div class="flex items-center justify-between text-sm"><span class="font-bold">Shift {{ $shift->label }}</span><span class="text-brand-200">{{ $shift->jam }}</span></div>
    <p class="mt-1 text-sm text-brand-100">Setiap titik dicek {{ $shift->jumlah_putaran }} kali, jamnya bebas selama shift. Sudah {{ $sudah }} dari {{ $wajib }} pengecekan.</p>
    <x-radar :progres="$progres" class="mx-auto my-3 w-60" />
    @if ($berikut)
        <a href="{{ route('petugas.scan') }}" class="flex items-center gap-3 rounded-2xl bg-white p-4 text-slate-800">
            <i data-lucide="map-pin" class="h-6 w-6 shrink-0 text-brand-600"></i>
            <span class="min-w-0 flex-1"><span class="block text-xs text-slate-500">Titik berikutnya, cek ke-{{ $berikut->dicek + 1 }}</span><span class="block truncate font-bold">{{ $berikut->titik->nama }}</span></span>
            <span class="rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-bold text-white">Scan</span>
        </a>
    @else
        <p class="rounded-2xl bg-white/10 p-4 text-center font-semibold">{{ $progres->isEmpty() ? 'Belum ada titik patroli. Hubungi admin.' : "Semua titik sudah dicek {$shift->jumlah_putaran} kali." }}</p>
    @endif
</section>

<div class="mb-3 mt-7 flex items-baseline justify-between"><h2 class="font-bold">Titik patroli</h2><span class="text-xs text-slate-500">Tanda per pengecekan</span></div>
<ul class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white">
    @foreach ($progres as $p)
        <li class="flex items-center gap-3 px-4 py-3.5">
            <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $p->titik->nama }}</span>
                <span class="block truncate text-xs {{ $p->temuan ? 'font-semibold text-rose-700' : 'text-slate-500' }}">{{ $p->scan ? 'Terakhir '.$p->scan->waktu->format('H.i').', '.$p->scan->petugas->name.($p->temuan ? ', ada temuan' : '') : 'Area '.$p->titik->area }}</span></span>
            <x-putaran :p="$p" />
        </li>
    @endforeach
</ul>

<form method="POST" action="{{ route('petugas.akhiri') }}" class="mt-6" data-judul="Akhiri patroli?" data-tombol="Akhiri patroli"
      data-tipe="info" data-confirm="{{ $sisa ? "Masih ada {$sisa} pengecekan yang belum dilakukan dan akan tercatat terlewat bila tidak ada yang melanjutkan." : 'Semua pengecekan sudah selesai.' }}">@csrf
    <x-ui.button :variant="$sisa ? 'secondary' : 'primary'" class="w-full !py-3.5">Akhiri patroli</x-ui.button>
</form>
@endsection
