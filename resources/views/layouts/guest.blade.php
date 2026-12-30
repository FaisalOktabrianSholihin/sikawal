{{--
  Layout halaman tamu (login / lupa password): form di kiri, panel animasi di kanan.
  Teks & chip panel kanan diatur di config/ui.php → 'hero'.
    @extends('layouts.guest')  @section('title','Masuk')  @section('content') ...form... @endsection
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <x-ui.head :title="trim($__env->yieldContent('title', config('ui.name')))" :charts="false" />
    <style>
        .hero{background:
            radial-gradient(800px 480px at 85% 8%, color-mix(in srgb,var(--b400) 22%,transparent), transparent 60%),
            radial-gradient(700px 500px at 5% 95%, rgba(163,230,53,.10), transparent 60%),
            linear-gradient(180deg,var(--b800) 0%,var(--b900) 55%,var(--b950) 100%);}
        .hero::before{content:"";position:absolute;inset:0;
            background-image:linear-gradient(rgba(255,255,255,.05) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.05) 1px,transparent 1px);
            background-size:44px 44px;mask-image:radial-gradient(circle at 50% 45%,#000 0%,transparent 70%);}
        .chip-scene{position:relative;width:min(400px,34vw)}
        .sapu{transform-origin:160px 160px;animation:sapu 9s linear infinite}
        @keyframes sapu{to{transform:rotate(360deg)}}
        .titik-cek{transform-box:fill-box;transform-origin:center;animation:cek 9s linear infinite;animation-delay:calc(var(--i)*.9s - 9s)}
        @keyframes cek{0%{transform:scale(.2);opacity:0}4%{transform:scale(1.35);opacity:1}8%,84%{transform:scale(1);opacity:1}94%,100%{transform:scale(.2);opacity:0}}
        .chip{position:absolute;display:flex;align-items:center;gap:8px;padding:9px 14px;border-radius:14px;color:#fff;font-size:12px;font-weight:600;background:rgba(255,255,255,.1);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,.22);box-shadow:0 12px 30px -12px rgba(0,0,0,.5);white-space:nowrap}
        .form-in{animation:formin .8s .2s cubic-bezier(.2,.8,.2,1) both}
        @keyframes formin{from{opacity:0;transform:translateY(18px)}}
        @media (prefers-reduced-motion:reduce){*{animation:none!important}}
    </style>
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">
<div class="min-h-screen lg:grid lg:grid-cols-[1fr_1.1fr]">

    {{-- PANEL KIRI: FORM --}}
    <main class="relative flex min-h-screen items-center justify-center px-6 py-10 sm:px-12"
          style="background:radial-gradient(600px 300px at 100% 0%,color-mix(in srgb,var(--b500) 10%,transparent),transparent 70%),radial-gradient(500px 300px at 0% 100%,rgba(16,185,129,.08),transparent 70%)">
        <div class="form-in w-full max-w-md">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <img src="{{ asset(config('ui.logo.mark')) }}" alt="" class="h-14 w-14">
                <div class="leading-tight"><div class="text-xl font-extrabold text-brand-800">{{ config('ui.name') }}</div><div class="text-xs text-slate-500">{{ config('ui.tagline') }}</div></div>
            </div>
            @yield('content')
            <p class="mt-10 text-center text-xs text-slate-400">{{ config('ui.name') }} {{ config('ui.version') }} · © {{ date('Y') }}</p>
        </div>
    </main>

    {{-- PANEL KANAN: ANIMASI --}}
    <section class="hero relative hidden flex-col justify-between overflow-hidden p-12 text-white lg:flex">
        <header class="relative z-10 flex items-center gap-3">
            <x-logo class="h-12 w-12" />
            <div class="leading-tight">
                <div class="text-xl font-extrabold tracking-wide">{{ config('ui.name') }}</div>
                <div class="text-[11px] text-brand-200">{{ config('ui.tagline') }}</div>
            </div>
        </header>

        <div class="relative z-10 flex flex-1 items-center justify-center">
            {{-- Radar patroli, mengikuti bentuk logo: garis menyapu, lalu titik tercentang satu per satu --}}
            <div class="chip-scene">
                <svg viewBox="0 0 320 320" class="w-full" aria-hidden="true">
                    <defs><linearGradient id="sapu" x1="1" y1="0" x2="0" y2="0"><stop offset="0" stop-color="var(--lime)" stop-opacity=".55"/><stop offset="1" stop-color="var(--lime)" stop-opacity="0"/></linearGradient></defs>
                    <x-radar-rangka />
                    <path class="sapu" d="M160 160 L160 52 A108 108 0 0 0 83.6 83.6 Z" fill="url(#sapu)"/>
                    @for ($i = 0; $i < 10; $i++)
                        @php $x = 160 + 108 * sin($i * M_PI / 5); $y = 160 - 108 * cos($i * M_PI / 5); @endphp
                        <circle cx="{{ round($x, 1) }}" cy="{{ round($y, 1) }}" r="11" fill="var(--b900)" stroke="rgba(255,255,255,.55)" stroke-width="2"/>
                        <g class="titik-cek" style="--i:{{ $i }}"><circle cx="{{ round($x, 1) }}" cy="{{ round($y, 1) }}" r="12" fill="var(--lime)"/><path d="m{{ round($x - 5, 1) }} {{ round($y, 1) }} 3.5 3.5 6.5-7" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></g>
                    @endfor
                </svg>
                <img src="{{ asset(config('ui.logo.pin')) }}" alt="" class="absolute left-1/2 top-1/2 h-[30%] -translate-x-1/2 -translate-y-1/2 rounded-full bg-white p-[4%] shadow-2xl">
                @foreach (config('ui.hero.chips', []) as $c)
                    <div class="chip" style="{{ $c['pos'] }}"><i data-lucide="{{ $c['icon'] }}" class="h-4 w-4 text-lime-300"></i>{{ $c['label'] }}</div>
                @endforeach
            </div>
        </div>

        <footer class="relative z-10 max-w-md">
            <h2 class="text-3xl font-extrabold leading-tight">{!! config('ui.hero.title') !!}</h2>
            <p class="mt-3 text-sm leading-relaxed text-brand-200">{{ config('ui.hero.text') }}</p>
        </footer>
    </section>
</div>
<x-ui.dialogs />
<x-pasang-petunjuk />
<script>document.addEventListener('DOMContentLoaded', () => lucide.createIcons());</script>
@stack('scripts')
</body>
</html>
