{{-- Kotak ikon berwarna. <x-ui.icon-box icon="files" color="amber" size="h-11 w-11" /> (color = nama warna Tailwind atau "brand") --}}
@props(['icon', 'color' => 'brand', 'size' => 'h-11 w-11'])
<div {{ $attributes->merge(['class' => "grid $size shrink-0 place-items-center rounded-xl bg-{$color}-50 text-{$color}-600 ring-1 ring-{$color}-100"]) }}><i data-lucide="{{ $icon }}" class="h-5 w-5"></i></div>
