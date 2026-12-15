{{-- <x-ui.stat-card label="Total" :value="number_format($n)" icon="files" color="brand" note="Keterangan" /> --}}
@props(['label', 'value', 'icon', 'color' => 'brand', 'note' => null])
<div class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
    <div class="flex items-start justify-between">
        <div>
            <p class="text-xs font-semibold text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ $value }}</p>
        </div>
        <x-ui.icon-box :icon="$icon" :color="$color" />
    </div>
    @if ($note)<p class="mt-3 text-xs text-slate-400">{{ $note }}</p>@endif
    <div class="absolute inset-x-0 bottom-0 h-1 bg-gradient-to-r from-{{ $color }}-400 to-{{ $color }}-600 opacity-70"></div>
</div>
