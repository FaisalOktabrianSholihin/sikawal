{{-- <x-ui.button icon="plus" href="{{ route('x.create') }}">Tambah</x-ui.button>
     variant: primary | secondary | dark | danger.  Tanpa href = <button type="submit"> --}}
@props(['variant' => 'primary', 'icon' => null, 'href' => null, 'type' => 'submit'])
@php
    $accent = config('ui.accent', 'green');
    $v = [
        'primary'   => "bg-gradient-to-r from-brand-600 to-{$accent}-600 px-5 py-2.5 font-bold text-white shadow-lg shadow-brand-500/30 hover:shadow-xl",
        'secondary' => 'border border-slate-200 bg-white px-5 py-2.5 font-semibold text-slate-600 hover:bg-slate-50',
        'dark'      => 'bg-slate-900 px-5 py-2.5 font-semibold text-white hover:bg-slate-700',
        'danger'    => 'bg-rose-600 px-5 py-2.5 font-bold text-white shadow-lg shadow-rose-500/30 hover:bg-rose-700',
    ][$variant] ?? '';
    $tag = $href ? 'a' : 'button';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @else type="{{ $type }}" @endif {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 rounded-xl text-sm transition $v"]) }}>
    @if ($icon)<i data-lucide="{{ $icon }}" class="h-4 w-4"></i>@endif{{ $slot }}
</{{ $tag }}>
