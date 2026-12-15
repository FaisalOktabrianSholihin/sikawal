{{-- Simbol SIKAWAL di atas kotak putih, untuk latar gelap. <x-logo class="h-11 w-11" /> --}}
<span {{ $attributes->merge(['class' => 'grid shrink-0 place-items-center rounded-xl bg-white p-1 shadow-lg shadow-black/20']) }}><img src="{{ asset(config('ui.logo.mark')) }}" alt="" class="h-full w-full object-contain"></span>
