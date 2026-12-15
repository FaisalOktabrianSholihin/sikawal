@extends('layouts.app')
@section('title', 'Pengaturan')
@section('subtitle', 'Jam shift, aturan scan, dan identitas laporan')

@section('content')
<form method="POST" action="{{ route('pengaturan.update') }}" class="max-w-4xl flex flex-col gap-6">@csrf @method('PUT')
    <x-ui.card title="Jam shift" icon="clock">
        <div class="space-y-4">
            @foreach ($shift as $s)
                <div class="grid grid-cols-[5rem_1fr_1fr] items-center gap-4"><span class="flex items-center gap-2 font-semibold"><i data-lucide="{{ $s->icon }}" class="h-4 w-4 text-brand-600"></i>{{ $s->label }}</span>
                    @foreach (['mulai' => 'Mulai', 'selesai' => 'Selesai'] as $k => $l)<div><input type="time" name="shift[{{ $s->key }}][{{ $k }}]" value="{{ old("shift.{$s->key}.{$k}", $s->{$k}) }}" required aria-label="{{ $l }} shift {{ $s->label }}" class="field">@error("shift.{$s->key}.{$k}")<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror</div>@endforeach</div>
            @endforeach
        </div>
    </x-ui.card>

    <x-ui.card title="Aturan scan" icon="scan-qr-code">
        <div class="space-y-5">
            <fieldset><legend class="lbl">Bila petugas di luar radius atau GPS tidak terbaca</legend>
                <div class="grid gap-3 sm:grid-cols-2">@foreach (['tandai' => ['Simpan dan beri tanda', 'Scan tetap tercatat, Danru bisa memeriksanya.'], 'tolak' => ['Tolak scan', 'Petugas harus berada di dalam radius.']] as $k => [$l, $ket])
                    <label class="cursor-pointer"><input type="radio" name="mode_gps" value="{{ $k }}" @checked(old('mode_gps', $atur['mode_gps']) === $k) class="peer sr-only"><span class="block rounded-xl border-2 border-slate-200 p-4 text-sm peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-200"><b class="block">{{ $l }}</b><span class="text-slate-600">{{ $ket }}</span></span></label>@endforeach</div></fieldset>
            <x-ui.field label="Radius bawaan untuk titik baru (meter)" name="radius" type="number" min="5" max="500" required :value="$atur['radius']" class="max-w-xs" />
            <label class="flex items-center gap-2.5 text-sm font-semibold"><input type="checkbox" name="foto_wajib" value="1" @checked(old('_token') ? old('foto_wajib') : $atur['foto_wajib']) class="h-4 w-4 accent-brand-700">Foto wajib juga saat kondisi aman</label>
        </div>
    </x-ui.card>

    <x-ui.card title="Identitas laporan" subtitle="Muncul di kop dan kolom tanda tangan laporan PDF" icon="file-signature">
        <div class="space-y-5"><div class="grid gap-4 sm:grid-cols-2"><x-ui.field label="Nama perusahaan" name="perusahaan" required maxlength="100" :value="$atur['perusahaan']" /><x-ui.field label="Alamat" name="alamat" maxlength="200" :value="$atur['alamat']" /></div>
            @foreach ($atur['ttd'] as $i => $t)
                <fieldset class="grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-3"><legend class="sr-only">Penanda tangan {{ $i + 1 }}</legend>
                    @foreach (['peran' => 'Keterangan', 'nama' => 'Nama', 'jabatan' => 'Jabatan'] as $k => $l)<div><label class="lbl" for="ttd{{ $i }}{{ $k }}">{{ $l }}</label><input id="ttd{{ $i }}{{ $k }}" name="ttd[{{ $i }}][{{ $k }}]" value="{{ old("ttd.{$i}.{$k}", $t[$k]) }}" maxlength="80" class="field" @required($k !== 'nama')>@error("ttd.{$i}.{$k}")<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror</div>@endforeach</fieldset>
            @endforeach</div>
    </x-ui.card>
    <x-ui.button icon="save">Simpan pengaturan</x-ui.button>
</form>

@if (config('sikawal.demo'))
    <form method="POST" action="{{ route('pengaturan.reset') }}" class="mt-10 flex max-w-4xl flex-wrap items-center justify-between gap-4 rounded-2xl border border-dashed border-slate-300 p-5" data-judul="Reset data contoh?" data-confirm="Semua scan, temuan, titik, pengguna, dan pengaturan yang Anda ubah selama demo akan hilang." data-tombol="Reset">@csrf
        <div class="text-sm"><b>Mode demo</b><p class="text-slate-600">Kembalikan semua data contoh ke keadaan awal.</p></div><x-ui.button variant="secondary" icon="rotate-ccw">Reset data contoh</x-ui.button>
    </form>
@endif
@endsection
