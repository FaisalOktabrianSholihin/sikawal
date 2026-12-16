@extends('layouts.petugas')
@section('title', 'Patroli')

@section('content')
@php $sisa = $progres->whereNull('scan')->count(); $berikut = $progres->firstWhere('scan', null); @endphp
<section class="rounded-3xl p-5 text-white" style="background:linear-gradient(160deg,var(--b800),var(--b950))">
    <div class="flex items-center justify-between text-sm"><span class="font-bold">Shift {{ $shift->label }}</span><span class="text-brand-200">{{ $shift->jam }}</span></div>
    <x-radar :progres="$progres" class="mx-auto my-3 w-60" />
    @if ($berikut)
        <a href="{{ route('petugas.scan') }}" class="flex items-center gap-3 rounded-2xl bg-white p-4 text-slate-800">
            <i data-lucide="map-pin" class="h-6 w-6 shrink-0 text-brand-600"></i>
            <span class="min-w-0 flex-1"><span class="block text-xs text-slate-500">Titik berikutnya</span><span class="block truncate font-bold">{{ $berikut->titik->nama }}</span></span>
            <span class="rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-bold text-white">Scan</span>
        </a>
    @else
        <p class="rounded-2xl bg-white/10 p-4 text-center font-semibold">{{ $progres->isEmpty() ? 'Belum ada titik patroli. Hubungi admin.' : 'Semua titik sudah dicek.' }}</p>
    @endif
</section>

<h2 class="mb-3 mt-7 font-bold">Titik patroli</h2>
<ul class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white">
    @foreach ($progres as $p)
        <li class="flex items-center gap-3 px-4 py-3.5">
            @php $st = $p->scan?->status; @endphp
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full {{ $st === 'temuan' ? 'bg-rose-600 text-white' : ($st ? 'bg-brand-500 text-white' : 'border-2 border-slate-300 text-slate-500') }}">
                @if ($st)<i data-lucide="{{ $st === 'temuan' ? 'triangle-alert' : 'check' }}" class="h-4 w-4"></i>@else<span class="text-xs font-bold">{{ $loop->iteration }}</span>@endif
            </span>
            <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $p->titik->nama }}</span><span class="block truncate text-xs text-slate-500">{{ $p->scan ? $p->scan->petugas->name : 'Area '.$p->titik->area }}</span></span>
            <span class="text-right text-xs {{ $st === 'temuan' ? 'font-semibold text-rose-700' : 'text-slate-500' }}">{{ $p->scan ? $p->scan->waktu->format('H.i') : 'Belum' }}@if ($st === 'temuan')<br>Temuan @endif</span>
        </li>
    @endforeach
</ul>

<form method="POST" action="{{ route('petugas.akhiri') }}" class="mt-6" data-judul="Akhiri patroli?" data-tombol="Akhiri patroli"
      data-tipe="info" data-confirm="{{ $sisa ? "Masih ada {$sisa} titik yang belum dicek dan akan tercatat terlewat bila tidak ada yang melanjutkan." : 'Semua titik sudah dicek.' }}">@csrf
    <x-ui.button :variant="$sisa ? 'secondary' : 'primary'" class="w-full !py-3.5">Akhiri patroli</x-ui.button>
</form>
@endsection
