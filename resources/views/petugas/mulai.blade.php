@extends('layouts.petugas')
@section('title', 'Mulai patroli')

@section('content')
<p class="text-sm text-slate-500">{{ now()->translatedFormat('l, j F Y') }}, pukul {{ now()->format('H.i') }}</p>
<h1 class="mt-1 text-2xl font-extrabold">Siap patroli?</h1>

<form method="POST" action="{{ route('petugas.mulai') }}" class="mt-6">@csrf
    <div class="flex items-center gap-4 rounded-2xl border-2 border-brand-600 bg-white p-5 shadow-sm">
        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-brand-600 text-white"><i data-lucide="{{ $shift->icon }}" class="h-6 w-6"></i></span>
        <span class="flex-1"><span class="block text-lg font-bold">Shift {{ $shift->label }}</span><span class="block text-sm text-slate-500">{{ $shift->jam }}, setiap titik dicek {{ $shift->jumlah_putaran }} kali</span></span>
    </div>
    <x-ui.button class="mt-4 w-full !py-4 !text-base">Mulai patroli</x-ui.button>
</form>
<p class="mt-4 text-sm text-slate-500">Shift mengikuti jam saat ini. Bila jam shift berganti saat Anda masih patroli, scan berikutnya otomatis masuk ke shift yang baru. Anda juga bisa langsung menekan Scan QR.</p>
<x-pasang-aplikasi class="mt-6" />
@endsection
