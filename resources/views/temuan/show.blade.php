@extends('layouts.app')
@section('title', 'Temuan di '.$t->titik->nama)
@section('subtitle', $t->kode)

@section('content')
@php $st = config("sikawal.status_temuan.{$t->status}"); $tk = config("sikawal.tingkat.{$t->tingkat}"); $g = config("sikawal.gps.{$t->gps}"); @endphp
<a href="{{ route('temuan.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700"><i data-lucide="arrow-left" class="h-4 w-4"></i>Semua temuan</a>
<div class="grid items-start gap-6 lg:grid-cols-5">
    <x-ui.card class="lg:col-span-3">
        <div class="flex flex-wrap gap-2"><x-ui.badge :color="$st['warna']" dot>{{ $st['label'] }}</x-ui.badge><x-ui.badge :color="$tk['warna']">Bahaya {{ mb_strtolower($tk['label']) }}</x-ui.badge></div>
        <h2 class="mt-4 text-2xl font-extrabold leading-snug">{{ $t->catatan }}</h2>
        @if ($t->foto)
            <a href="{{ route('foto', $t->foto) }}" target="_blank"><img src="{{ route('foto', $t->foto) }}" alt="Foto bukti temuan" class="mt-5 w-full rounded-xl"></a>
        @else
            <div class="mt-5 grid place-items-center rounded-xl bg-slate-100 py-14 text-sm text-slate-500"><span class="flex items-center gap-2"><i data-lucide="image-off" class="h-5 w-5"></i>Tidak ada foto</span></div>
        @endif
        <dl class="mt-6 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
            @foreach (['Jenis' => $t->kategori, 'Titik' => "{$t->titik->nama} ({$t->titik->kode})", 'Petugas' => $t->petugas->name, 'Shift' => $t->shift_putaran, 'Waktu' => $t->waktu->translatedFormat('l, j F Y').' pukul '.$t->waktu->format('H.i'), 'Lokasi' => $g['label'].($t->jarak !== null ? ', '.number_format($t->jarak, 0, ',', '.').' m dari titik' : '')] as $l => $v)
                <div><dt class="text-slate-500">{{ $l }}</dt><dd class="mt-0.5 font-semibold">{{ $v }}</dd></div>
            @endforeach
        </dl>
    </x-ui.card>

    <div class="space-y-6 lg:col-span-2">
        @if ($t->status !== 'selesai' && auth()->user()->bisa('temuan.tindak'))
            <x-ui.card title="Catat tindak lanjut" icon="wrench">
                <form method="POST" action="{{ route('temuan.tindak', $t->id) }}" class="flex flex-col gap-4">@csrf
                    <x-ui.field label="Tindakan" name="catatan"><textarea id="catatan" name="catatan" rows="3" maxlength="1000" required class="field" placeholder="Contoh: sudah diteruskan ke teknisi, dijadwalkan sore ini.">{{ old('catatan') }}</textarea></x-ui.field>
                    <fieldset><legend class="lbl">Status setelah ini</legend>
                        <div class="grid grid-cols-2 gap-2">@foreach (['diproses' => 'Masih diproses', 'selesai' => 'Selesai'] as $k => $l)<label class="cursor-pointer"><input type="radio" name="status" value="{{ $k }}" class="peer sr-only" @checked(old('status', 'diproses') === $k)><span class="block rounded-xl border border-slate-200 py-2.5 text-center text-sm font-semibold peer-checked:border-brand-700 peer-checked:bg-brand-700 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-brand-200">{{ $l }}</span></label>@endforeach</div>
                    </fieldset>
                    <x-ui.button class="w-full">Simpan tindak lanjut</x-ui.button>
                </form>
            </x-ui.card>
        @endif
        <x-ui.card title="Riwayat penanganan" icon="history">
            <ol class="space-y-5">
                @foreach ($t->riwayat->reverse() as $r)
                    @php $s = config("sikawal.status_temuan.{$r->status}"); @endphp
                    <li class="flex gap-3"><x-ui.icon-box :icon="$s['icon']" :color="$s['warna']" size="h-9 w-9" />
                        <div class="min-w-0 text-sm"><p class="font-semibold">{{ $s['label'] }}</p><p class="break-words text-slate-600">{{ $r->catatan }}</p><p class="mt-0.5 text-xs text-slate-500">{{ $r->oleh }}, {{ $r->waktu->translatedFormat('j M Y') }} pukul {{ $r->waktu->format('H.i') }}</p></div></li>
                @endforeach
            </ol>
        </x-ui.card>
    </div>
</div>
@endsection
