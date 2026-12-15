{{-- <x-ui.badge color="emerald" dot>Aktif</x-ui.badge>   color: emerald | amber | rose | teal | slate | brand | ... --}}
@props(['color' => 'slate', 'dot' => false])
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-{$color}-50 px-2.5 py-1 text-xs font-semibold text-{$color}-700 ring-1 ring-inset ring-{$color}-200"]) }}>
    @if ($dot)<span class="h-1.5 w-1.5 rounded-full bg-current"></span>@endif{{ $slot }}
</span>
