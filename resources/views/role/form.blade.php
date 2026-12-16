@extends('layouts.app')
@section('title', $role->exists ? $role->nama : 'Tambah role')
@section('subtitle', $role->exists ? "Dipakai {$role->users_count} pengguna" : 'Buat role baru dan pilih izinnya')

@section('content')
@php
    $punya = $errors->any() || session('gagal') ? (array) old('izin', []) : $role->daftarIzin();
    $saya = auth()->user();
@endphp
<a href="{{ route('role.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700"><i data-lucide="arrow-left" class="h-4 w-4"></i>Semua role</a>
@if ($role->super)<p class="mb-5 max-w-4xl rounded-xl bg-brand-50 p-4 text-sm text-brand-900">Role ini selalu punya akses penuh dan tidak bisa diubah, supaya aplikasi tidak pernah kehilangan admin.</p>
@elseif (! $bolehUbah)<p class="mb-5 max-w-4xl rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Akses role ini lebih tinggi dari akun Anda, jadi hanya bisa dilihat.</p>@endif

<form method="POST" action="{{ $role->exists ? route('role.update', $role->id) : route('role.store') }}" class="flex max-w-4xl flex-col gap-6"
      x-data="{ izin: @js(array_values($punya)), butuh: @js(config('sikawal.izin_butuh')),
        ubah(k) { const b = this.butuh[k]; if (this.izin.includes(k)) { if (b && !this.izin.includes(b)) this.izin.push(b); } else { this.izin = this.izin.filter(i => this.butuh[i] !== k); } },
        semua(daftar) { const penuh = daftar.every(k => this.izin.includes(k)); this.izin = penuh ? this.izin.filter(i => !daftar.includes(i)) : [...new Set([...this.izin, ...daftar])]; } }">
    @csrf @if ($role->exists)@method('PUT')@endif
    <fieldset @disabled(! $bolehUbah) class="contents">
        <x-ui.card>
            <div class="grid gap-4 sm:grid-cols-2"><x-ui.field label="Nama role" name="nama" required maxlength="60" :value="$role->nama" :disabled="! $bolehUbah" /><x-ui.field label="Keterangan" name="keterangan" maxlength="160" :value="$role->keterangan" :disabled="! $bolehUbah" /></div>
        </x-ui.card>
        @error('izin.*')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror

        <x-ui.card title="Permission" subtitle="Menu yang tidak diizinkan otomatis hilang dari sidebar pengguna" icon="shield-check" :flush="true">
            @foreach (config('sikawal.izin') as $grup => $isi)
                @php $bisaGrup = array_values(array_filter(array_keys($isi), fn ($k) => $saya->bolehMemberiIzin([$k]))); @endphp
                <section class="grid gap-x-6 gap-y-1 border-b border-slate-100 px-6 py-5 last:border-0 md:grid-cols-[11rem_1fr]">
                    <div class="flex items-baseline justify-between md:block"><h3 class="font-bold">{{ $grup }}</h3>
                        @if ($bolehUbah && count($bisaGrup) > 1)<button type="button" @click="semua(@js($bisaGrup))" class="mt-1 text-sm font-semibold text-brand-700 hover:underline" x-text="@js($bisaGrup).every(k => izin.includes(k)) ? 'Hapus semua' : 'Pilih semua'"></button>@endif</div>
                    <div class="grid gap-1">
                        @foreach ($isi as $k => [$nama, $ket])
                            @php $bisa = $bolehUbah && in_array($k, $bisaGrup, true); @endphp
                            <label class="flex gap-3 rounded-xl px-3 py-2.5 {{ $bisa ? 'cursor-pointer hover:bg-slate-50' : 'opacity-70' }}">
                                <input type="checkbox" name="izin[]" value="{{ $k }}" x-model="izin" @change="ubah(@js($k))" @disabled(! $bisa) class="mt-0.5 h-5 w-5 shrink-0 accent-brand-700">
                                <span class="text-sm"><span class="block font-semibold">{{ $nama }}</span><span class="text-slate-500">{{ $ket }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </x-ui.card>
    </fieldset>
    @if ($bolehUbah)<div class="flex gap-3"><x-ui.button icon="save">Simpan role</x-ui.button><x-ui.button :href="route('role.index')" variant="secondary">Batal</x-ui.button></div>@endif
</form>
@endsection
