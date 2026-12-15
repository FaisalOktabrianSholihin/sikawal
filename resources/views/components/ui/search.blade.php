{{-- Kotak pencarian (form GET). <x-ui.search placeholder="Cari nama / email…" /> --}}
@props(['name' => 'q', 'placeholder' => 'Cari…'])
<form method="GET" {{ $attributes->merge(['class' => 'relative w-full max-w-sm']) }}>
    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
    <input name="{{ $name }}" value="{{ request($name) }}" placeholder="{{ $placeholder }}" class="field pl-10">
</form>
