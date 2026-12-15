@if ($paginator->hasPages())
<nav class="flex items-center justify-between gap-4 text-sm" aria-label="Halaman">
    <p class="text-slate-500">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ number_format($paginator->total(), 0, ',', '.') }}</p>
    <div class="flex items-center gap-1">
        @php $b = 'grid h-9 min-w-9 place-items-center rounded-lg px-2 font-semibold'; @endphp
        @if ($paginator->onFirstPage())<span class="{{ $b }} text-slate-300">Sebelumnya</span>@else<a rel="prev" href="{{ $paginator->previousPageUrl() }}" class="{{ $b }} text-slate-600 hover:bg-slate-100">Sebelumnya</a>@endif
        @foreach ($elements as $el)
            @if (is_string($el))<span class="{{ $b }} hidden text-slate-400 sm:grid">…</span>@endif
            @if (is_array($el))@foreach ($el as $hal => $url)
                @if ($hal == $paginator->currentPage())<span aria-current="page" class="{{ $b }} bg-brand-700 text-white">{{ $hal }}</span>@else<a href="{{ $url }}" class="{{ $b }} hidden text-slate-600 hover:bg-slate-100 sm:grid">{{ $hal }}</a>@endif
            @endforeach @endif
        @endforeach
        @if ($paginator->hasMorePages())<a rel="next" href="{{ $paginator->nextPageUrl() }}" class="{{ $b }} text-slate-600 hover:bg-slate-100">Berikutnya</a>@else<span class="{{ $b }} text-slate-300">Berikutnya</span>@endif
    </div>
</nav>
@endif
