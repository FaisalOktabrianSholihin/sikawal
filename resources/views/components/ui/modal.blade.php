{{--
  Modal umum (form/detail). Buka:  @click="$dispatch('open-modal','nama')"   Tutup: $dispatch('close-modal','nama')
  <x-ui.modal name="tambah" title="Tambah Data" subtitle="Isi form berikut" icon="plus" size="max-w-lg">
      isi...
      <x-slot:footer> tombol-tombol </x-slot:footer>
  </x-ui.modal>
--}}
@props(['name', 'title' => null, 'subtitle' => null, 'icon' => null, 'size' => 'max-w-lg'])
<div x-data="{ open:false }" x-cloak x-show="open" x-transition.opacity
     @open-modal.window="if ($event.detail==='{{ $name }}') open=true"
     @close-modal.window="if ($event.detail==='{{ $name }}') open=false"
     @keydown.escape.window="open=false"
     class="!m-0 fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
    <div @click.outside="open=false" class="w-full {{ $size }} overflow-hidden rounded-2xl bg-white shadow-2xl">
        @if ($title)
            <div class="flex items-center gap-3 border-b border-slate-100 px-6 py-4">
                @if ($icon)<x-ui.icon-box :icon="$icon" size="h-10 w-10" />@endif
                <div class="min-w-0 flex-1">
                    <h3 class="truncate font-bold text-slate-900">{{ $title }}</h3>
                    @if ($subtitle)<p class="text-xs text-slate-500">{{ $subtitle }}</p>@endif
                </div>
                <button type="button" @click="open=false" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100">✕</button>
            </div>
        @endif
        <div class="max-h-[70vh] overflow-y-auto px-6 py-5">{{ $slot }}</div>
        @isset($footer)
            <div class="flex justify-end gap-3 border-t border-slate-100 bg-slate-50/60 px-6 py-4">{{ $footer }}</div>
        @endisset
    </div>
</div>
