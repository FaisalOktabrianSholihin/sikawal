{{-- Tombol ikon untuk kolom Aksi tabel. <x-ui.icon-button icon="pencil" color="teal" href="..." title="Ubah" />
     Tanpa href = <button>. color: slate | teal | rose | brand --}}
@props(['icon', 'color' => 'slate', 'href' => null, 'title' => null])
@php
    $c = ['slate' => 'text-slate-500 hover:bg-slate-100', 'teal' => 'text-teal-600 hover:bg-teal-50', 'rose' => 'text-rose-500 hover:bg-rose-50', 'brand' => 'text-brand-600 hover:bg-brand-50'][$color] ?? '';
    $tag = $href ? 'a' : 'button';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @else type="button" @endif title="{{ $title }}" {{ $attributes->merge(['class' => "rounded-lg p-2 $c"]) }}><i data-lucide="{{ $icon }}" class="h-4 w-4"></i></{{ $tag }}>
