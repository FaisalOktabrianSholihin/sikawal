@extends('layouts.petugas')
@section('title', 'Mulai patroli')

@section('content')
<h1 class="text-2xl font-extrabold">Pilih shift Anda</h1>
<p class="mt-1 text-sm text-slate-500">{{ now()->translatedFormat('l, j F Y') }}, pukul {{ now()->format('H.i') }}</p>

<div class="mt-6 space-y-3">
    @foreach ($shift as $s)
        <form method="POST" action="{{ route('petugas.mulai') }}">@csrf<input type="hidden" name="shift" value="{{ $s->key }}">
            <button @disabled(! $s->bisa) class="flex w-full items-center gap-4 rounded-2xl border-2 p-5 text-left transition {{ $s->bisa ? 'border-brand-600 bg-white shadow-sm active:bg-brand-50' : 'border-slate-200 bg-slate-50 text-slate-400' }}">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl {{ $s->bisa ? 'bg-brand-600 text-white' : 'bg-slate-200 text-slate-400' }}"><i data-lucide="{{ $s->icon }}" class="h-6 w-6"></i></span>
                <span class="flex-1"><span class="block text-lg font-bold">Shift {{ $s->label }}</span><span class="block text-sm {{ $s->bisa ? 'text-slate-500' : '' }}">{{ $s->jam }}</span></span>
                @if ($s->bisa)<span class="text-sm font-bold text-brand-700">Mulai</span>@else<span class="text-right text-xs">Mulai {{ $s->mulai_pada->isToday() ? '' : 'besok ' }}<br>pukul {{ $s->mulai_pada->format('H.i') }}</span>@endif
            </button>
        </form>
    @endforeach
</div>
<p class="mt-6 text-sm text-slate-500">Shift bisa dimulai {{ config('sikawal.toleransi_menit') }} menit sebelum jamnya. Nyalakan GPS di HP Anda sebelum berangkat.</p>
@endsection
