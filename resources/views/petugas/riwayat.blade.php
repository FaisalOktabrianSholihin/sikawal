@extends('layouts.petugas')
@section('title', 'Riwayat saya')

@section('content')
<h1 class="text-2xl font-extrabold">Riwayat saya</h1>
<p class="mt-1 text-sm text-slate-500">{{ $jumlah }} scan dalam 14 hari terakhir</p>
@forelse ($hari as $daftar)
    <section class="mt-6">
        <div class="mb-2 flex justify-between text-sm"><h2 class="font-bold">{{ $daftar[0]->tanggal->translatedFormat('l, j F') }}</h2><span class="text-slate-500">Shift {{ $daftar[0]->shift_label }}, {{ $daftar->count() }} scan</span></div>
        <ul class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            @foreach ($daftar as $s)
                <li class="px-4 py-3">
                    <div class="flex items-center gap-3"><span class="w-16 shrink-0 text-sm tabular-nums text-slate-500">{{ $s->waktu->format('H.i') }}<span class="block text-[11px]">Cek ke-{{ $s->putaran }}</span></span><span class="min-w-0 flex-1 truncate font-semibold">{{ $s->titik->nama }}</span><x-status-scan :scan="$s" /></div>
                    @if ($s->catatan)<p class="ml-[4.75rem] mt-1 text-sm text-slate-500">{{ $s->catatan }}</p>@endif
                    @if ($s->foto)<a href="{{ route('foto', $s->foto) }}" target="_blank" class="ml-[4.75rem] mt-1 inline-block text-sm font-semibold text-brand-700 underline">Lihat foto</a>@endif
                </li>
            @endforeach
        </ul>
    </section>
@empty
    <x-ui.empty icon="footprints" title="Belum ada scan" text="Titik yang Anda pindai akan muncul di sini." />
@endforelse
@endsection
