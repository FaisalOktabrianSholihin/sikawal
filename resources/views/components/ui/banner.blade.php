{{-- Banner sambutan dashboard. Slot default = sisi kiri; slot `aside` = sisi kanan (mis. kotak angka).
     <x-ui.banner icon="scale"> <h2>..</h2> <x-slot:aside>..</x-slot:aside> </x-ui.banner> --}}
@props(['icon' => null])
<section class="relative overflow-hidden rounded-3xl p-6 text-white shadow-xl shadow-brand-500/20 sm:p-8"
         style="background:radial-gradient(600px 300px at 90% 0%,rgba(16,185,129,.35),transparent 60%),linear-gradient(120deg,var(--b950),var(--b800) 55%,var(--b600))">
    <div class="pointer-events-none absolute -right-8 -top-8 opacity-10"><i data-lucide="{{ $icon ?? config('ui.icon') }}" class="h-56 w-56"></i></div>
    <div class="relative flex flex-wrap items-end justify-between gap-6">
        <div>{{ $slot }}</div>
        @isset($aside)<div class="flex gap-3">{{ $aside }}</div>@endisset
    </div>
</section>
