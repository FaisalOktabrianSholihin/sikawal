@extends('layouts.app')
@section('title', 'Role & Permission')
@section('subtitle', 'Menentukan menu dan tindakan yang boleh dilakukan setiap role')

@section('content')
@php $semua = count(\App\Models\Role::semuaIzin()); @endphp
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3"><p class="text-sm text-slate-500">{{ $role->count() }} role</p><x-ui.button :href="route('role.create')" icon="plus">Tambah role</x-ui.button></div>
    <x-ui.table>
        <x-slot:head><th class="px-5 py-3.5">Role</th><th class="px-5 py-3.5">Akses</th><th class="px-5 py-3.5 text-right">Pengguna</th><th></th></x-slot:head>
        @foreach ($role as $r)
            @php $izin = $r->daftarIzin(); $boleh = ! $r->super && auth()->user()->bolehMemberi($r); @endphp
            <tr class="align-top hover:bg-slate-50/70">
                <td class="min-w-[13rem] px-5 py-4"><a href="{{ route('role.edit', $r->id) }}" class="font-semibold hover:text-brand-700 hover:underline">{{ $r->nama }}</a><span class="mt-0.5 block text-xs text-slate-500">{{ $r->keterangan }}</span></td>
                <td class="min-w-[18rem] px-5 py-4">
                    @if ($r->super)<x-ui.badge color="brand">Akses penuh</x-ui.badge>
                    @else<div class="flex flex-wrap gap-1.5">@forelse (config('sikawal.izin') as $grup => $isi)@php $n = count(array_intersect(array_keys($isi), $izin)); @endphp @if ($n)<x-ui.badge color="slate">{{ $grup }}{{ count($isi) > 1 ? " {$n}/".count($isi) : '' }}</x-ui.badge>@endif @empty @endforelse @if (! $izin)<span class="text-sm text-slate-500">Belum ada izin</span>@endif</div>@endif
                </td>
                <td class="px-5 py-4 text-right tabular-nums">{{ $r->users_count }}</td>
                <td class="px-5 py-4"><div class="flex justify-end gap-1">
                    <x-ui.icon-button :icon="$boleh ? 'pencil' : 'eye'" :color="$boleh ? 'teal' : 'slate'" :href="route('role.edit', $r->id)" :title="($boleh ? 'Ubah ' : 'Lihat ').$r->nama" />
                    @if ($boleh && ! $r->users_count)<form method="POST" action="{{ route('role.destroy', $r->id) }}" data-judul="Hapus role?" data-confirm="Role {{ $r->nama }} akan dihapus." data-tombol="Hapus">@csrf @method('DELETE')<button title="Hapus {{ $r->nama }}" class="rounded-lg p-2 text-rose-600 hover:bg-rose-50"><i data-lucide="trash-2" class="h-4 w-4"></i></button></form>@endif
                </div></td>
            </tr>
        @endforeach
    </x-ui.table>
</div>
@endsection
