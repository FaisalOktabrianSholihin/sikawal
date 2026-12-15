{{-- Keadaan kosong. <x-ui.empty icon="inbox" title="Belum ada data" text="Klik Tambah untuk memulai" /> --}}
@props(['icon' => 'inbox', 'title' => 'Belum ada data', 'text' => null])
<div class="py-16 text-center">
    <div class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="{{ $icon }}" class="h-7 w-7"></i></div>
    <p class="font-semibold text-slate-600">{{ $title }}</p>
    @if ($text)<p class="mt-1 text-sm text-slate-400">{{ $text }}</p>@endif
    {{ $slot }}
</div>
