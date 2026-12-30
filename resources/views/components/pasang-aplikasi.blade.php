{{--
  Tombol pasang aplikasi (PWA). Tidak tampil bila sudah terpasang atau browser tidak mendukung.
  <x-pasang-aplikasi tampilan="kartu|menu|ikon" />
  Android/Chrome/Edge: memunculkan dialog pasang. iPhone/iPad: menampilkan petunjuk "Tambah ke Layar Utama".
--}}
@props(['tampilan' => 'kartu'])
<div x-data x-show="$store.pasang.tampil" x-cloak {{ $attributes }}>
    @if ($tampilan === 'kartu')
        <div class="flex items-center gap-3 rounded-2xl border border-brand-200 bg-white p-4 shadow-sm">
            <img src="{{ asset('images/ikon-192.png') }}" alt="" class="h-12 w-12 shrink-0 rounded-xl border border-slate-100">
            <div class="min-w-0 flex-1 text-sm"><p class="font-bold text-slate-800">Pasang SIKAWAL di HP</p><p class="text-slate-500">Buka langsung dari layar utama, tanpa mengetik alamat.</p></div>
            <button type="button" @click="$store.pasang.pasang()" class="shrink-0 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-brand-700">Pasang</button>
        </div>
    @elseif ($tampilan === 'menu')
        <button type="button" @click="$store.pasang.pasang()" class="flex w-full items-center gap-2 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="download" class="h-4 w-4"></i>Pasang aplikasi</button>
    @else
        <button type="button" @click="$store.pasang.pasang()" class="grid h-11 w-11 place-items-center rounded-xl text-brand-100 hover:bg-white/10" aria-label="Pasang aplikasi"><i data-lucide="download" class="h-5 w-5"></i></button>
    @endif
</div>
