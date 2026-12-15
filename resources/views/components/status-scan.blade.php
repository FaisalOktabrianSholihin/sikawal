{{-- <x-status-scan :scan="$scan" />  scan null = belum dicek --}}
@props(['scan'])
@if (! $scan)<x-ui.badge color="slate">Belum</x-ui.badge>
@elseif ($scan->status === 'temuan' || isset($scan->kode))<x-ui.badge color="rose" dot>Temuan</x-ui.badge>
@else<x-ui.badge color="emerald" dot>Aman</x-ui.badge>@endif
