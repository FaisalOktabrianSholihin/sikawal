@extends('layouts.app')
@section('title', 'Pengguna')
@section('subtitle', 'Akun admin, Danru, dan anggota satpam')

@section('content')
@php
    $kolom = ['name', 'nip', 'username', 'role_id', 'regu'];
    $saya = auth()->user();
    $kelola = $saya->bisa('pengguna.kelola');
    $kosong = ['id' => null, 'name' => '', 'nip' => '', 'username' => '', 'role_id' => '', 'regu' => '', 'aktif' => true];
    $lama = $errors->any() ? ['id' => old('_id'), 'aktif' => (bool) old('aktif')] + collect($kolom)->mapWithKeys(fn ($k) => [$k => old($k)])->all() : null;
@endphp
<div class="space-y-5" x-data="{ f: @js($lama ?? $kosong), kosong: @js($kosong), buka(d) { this.f = { ...d }; this.$dispatch('open-modal', 'form') } }" @if ($lama) x-init="$nextTick(() => $dispatch('open-modal', 'form'))" @endif>
    <div class="flex flex-wrap items-center justify-between gap-3"><x-ui.search placeholder="Cari nama, NIP, atau regu" aria-label="Cari pengguna" />@if ($kelola)<x-ui.button type="button" icon="user-plus" @click="buka(kosong)">Tambah pengguna</x-ui.button>@endif</div>
    @if ($pengguna->isEmpty())<x-ui.card><x-ui.empty icon="users" title="Pengguna tidak ditemukan" text="Periksa ejaan atau kosongkan pencarian." /></x-ui.card>@else
    <x-ui.table :pagination="$pengguna">
        <x-slot:head>@foreach (['Nama', 'Username', 'Role', 'Regu', 'Status', ''] as $h)<th class="px-5 py-3.5">{{ $h }}</th>@endforeach</x-slot:head>
        @foreach ($pengguna as $u)
            @php $isi = $u->only(['id', ...$kolom, 'aktif']); @endphp
            <tr class="hover:bg-slate-50/70"><td class="whitespace-nowrap px-5 py-3"><span class="font-semibold">{{ $u->name }}</span><span class="block text-xs text-slate-500">{{ $u->nip }}</span></td><td class="px-5 py-3">{{ $u->username }}</td>
                <td class="px-5 py-3"><x-ui.badge color="brand">{{ $u->role->nama }}</x-ui.badge></td><td class="whitespace-nowrap px-5 py-3">{{ $u->regu ?: '-' }}</td>
                <td class="px-5 py-3"><x-ui.badge :color="$u->aktif ? 'emerald' : 'slate'" dot>{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></td>
                <td class="px-5 py-3 text-right">@if ($kelola && $saya->bolehMemberi($u->role))<x-ui.icon-button icon="pencil" color="teal" :title="'Ubah '.$u->name" @click="buka({{ \Illuminate\Support\Js::from($isi) }})" />@endif</td></tr>
        @endforeach
    </x-ui.table>@endif

    <x-ui.modal name="form" title="Data pengguna" icon="user">
        <form id="form-pengguna" method="POST" :action="f.id ? @js(url('/pengguna')) + '/' + f.id : @js(route('pengguna.store'))" class="flex flex-col gap-4" autocomplete="off">@csrf
            <input type="hidden" name="_method" value="PUT" :disabled="!f.id"><input type="hidden" name="_id" :value="f.id">
            <x-ui.field label="Nama lengkap" name="name" required maxlength="80" x-model="f.name" />
            <div class="grid grid-cols-2 gap-4"><x-ui.field label="NIP" name="nip" required maxlength="30" x-model="f.nip" /><x-ui.field label="Username" name="username" required maxlength="30" autocapitalize="none" x-model="f.username" /></div>
            <div class="grid grid-cols-2 gap-4"><x-ui.field label="Role" name="role_id" required><select id="role_id" name="role_id" x-model="f.role_id" required class="field"><option value="">Pilih role</option>@foreach ($role as $r)<option value="{{ $r->id }}">{{ $r->nama }}</option>@endforeach</select></x-ui.field><x-ui.field label="Regu" name="regu" maxlength="30" x-model="f.regu" /></div>
            <div><label class="lbl" for="password" x-text="f.id ? 'Password baru (kosongkan bila tidak diganti)' : 'Password *'"></label><input id="password" type="password" name="password" minlength="8" :required="!f.id" autocomplete="new-password" class="field">@error('password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                <p class="mt-1 text-xs text-slate-500">Password ini sementara. Pemilik akun diminta menggantinya saat masuk.</p></div>
            <label class="flex items-center gap-2.5 text-sm font-semibold"><input type="checkbox" name="aktif" value="1" x-model="f.aktif" class="h-4 w-4 accent-brand-700">Akun bisa dipakai masuk</label>
        </form>
        <x-slot:footer><x-ui.button type="button" variant="secondary" @click="$dispatch('close-modal','form')">Batal</x-ui.button><x-ui.button form="form-pengguna">Simpan</x-ui.button></x-slot:footer>
    </x-ui.modal>
</div>
@endsection
