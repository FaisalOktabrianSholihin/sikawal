{{-- Header kolom yang bisa diurutkan via query ?sort=&dir= --}}
@props(['label', 'col', 'sort' => null, 'dir' => 'asc', 'class' => 'px-4 py-3.5'])
@php
    $aktif = $sort === $col;
    $arah  = $aktif ? $dir : null;
    $next  = $aktif && $arah === 'asc' ? 'desc' : 'asc';
@endphp
<th class="{{ $class }}" aria-sort="{{ $aktif ? ($arah === 'asc' ? 'ascending' : 'descending') : 'none' }}">
    <a href="{{ request()->fullUrlWithQuery(['sort' => $col, 'dir' => $next, 'page' => null]) }}"
       class="group inline-flex items-center gap-1.5 whitespace-nowrap uppercase tracking-wide transition {{ $aktif ? 'text-brand-700' : 'hover:text-slate-800' }}">
        {{ $label }}
        <span class="inline-flex flex-col leading-none">
            <svg class="h-2.5 w-2.5 {{ $arah === 'asc' ? 'text-brand-600' : 'text-slate-300 group-hover:text-slate-400' }}" viewBox="0 0 10 6" fill="currentColor"><path d="M5 0 10 6H0z"/></svg>
            <svg class="mt-px h-2.5 w-2.5 {{ $arah === 'desc' ? 'text-brand-600' : 'text-slate-300 group-hover:text-slate-400' }}" viewBox="0 0 10 6" fill="currentColor"><path d="M5 6 0 0h10z"/></svg>
        </span>
    </a>
</th>
