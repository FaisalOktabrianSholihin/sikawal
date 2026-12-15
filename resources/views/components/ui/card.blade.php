{{-- Kartu putih standar. <x-ui.card title="Judul" subtitle="Keterangan" icon="bell-ring" color="amber"> ... <x-slot:actions>..</x-slot:actions></x-ui.card>
     Tanpa title = kartu polos ber-padding. Tambah  :flush="true"  untuk menghapus padding isi (mis. tabel/list). --}}
@props(['title' => null, 'subtitle' => null, 'icon' => null, 'color' => 'brand', 'flush' => false])
<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm']) }}>
    @if ($title)
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
            <div class="flex min-w-0 items-center gap-3">
                @if ($icon)<x-ui.icon-box :icon="$icon" :color="$color" size="h-10 w-10" />@endif
                <div class="min-w-0"><h3 class="truncate font-bold">{{ $title }}</h3>@if ($subtitle)<p class="text-xs text-slate-500">{{ $subtitle }}</p>@endif</div>
            </div>
            @isset($actions)<div class="shrink-0">{{ $actions }}</div>@endisset
        </div>
    @endif
    <div class="{{ $flush ? '' : 'p-6' }}">{{ $slot }}</div>
</section>
