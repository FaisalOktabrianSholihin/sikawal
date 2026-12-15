@extends('layouts.app')
@section('title', 'Temuan')
@section('subtitle', 'Laporan kondisi tidak normal dari lapangan')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="flex max-w-full gap-1 overflow-x-auto rounded-xl border border-slate-200 bg-white p-1 text-sm font-semibold" aria-label="Filter status">
            @foreach ([null => ['label' => 'Semua']] + config('sikawal.status_temuan') as $k => $s)
                @php $k = $k ?: null; $on = $status === $k; @endphp
                <a href="{{ route('temuan.index', array_filter(['status' => $k, 'q' => request('q')])) }}" @if ($on) aria-current="page" @endif class="whitespace-nowrap rounded-lg px-4 py-2 {{ $on ? 'bg-brand-700 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $s['label'] }} <span class="{{ $on ? 'text-brand-100' : 'text-slate-400' }}">{{ $k ? $jumlah[$k] ?? 0 : $total }}</span></a>
            @endforeach
        </nav>
        <form method="GET" class="relative w-full max-w-sm">
            @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input name="q" value="{{ request('q') }}" placeholder="Cari titik, petugas, atau nomor temuan" aria-label="Cari temuan" class="field !pl-10">
        </form>
    </div>

    @if ($data->isEmpty())
        <x-ui.card><x-ui.empty icon="shield-check" title="Tidak ada temuan di sini" text="Coba status lain atau kata kunci yang berbeda." /></x-ui.card>
    @else
        <x-ui.table :pagination="$data">
            <x-slot:head>@foreach (['Temuan', 'Titik', 'Jenis', 'Bahaya', 'Dilaporkan', 'Status', ''] as $h)<th class="px-5 py-3.5">{{ $h }}</th>@endforeach</x-slot:head>
            @foreach ($data as $t)
                @php $st = config("sikawal.status_temuan.{$t->status}"); $tk = config("sikawal.tingkat.{$t->tingkat}"); @endphp
                <tr class="hover:bg-slate-50/70">
                    <td class="min-w-[16rem] px-5 py-3.5"><a href="{{ route('temuan.show', $t->id) }}" class="font-semibold hover:text-brand-700 hover:underline">{{ $t->catatan }}</a><span class="block text-xs text-slate-500">{{ $t->kode }}</span></td>
                    <td class="whitespace-nowrap px-5 py-3.5">{{ $t->titik->nama }}</td><td class="px-5 py-3.5">{{ $t->kategori }}</td>
                    <td class="px-5 py-3.5"><x-ui.badge :color="$tk['warna']">{{ $tk['label'] }}</x-ui.badge></td>
                    <td class="whitespace-nowrap px-5 py-3.5">{{ $t->waktu->translatedFormat('j M Y') }}, {{ $t->waktu->format('H.i') }}<span class="block text-xs text-slate-500">{{ $t->petugas->name }}</span></td>
                    <td class="px-5 py-3.5"><x-ui.badge :color="$st['warna']" dot>{{ $st['label'] }}</x-ui.badge></td>
                    <td class="px-5 py-3.5 text-right"><x-ui.icon-button icon="chevron-right" :href="route('temuan.show', $t->id)" :title="'Buka '.$t->kode" /></td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</div>
@endsection
