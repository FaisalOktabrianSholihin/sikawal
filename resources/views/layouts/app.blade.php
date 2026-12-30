{{--
  Layout utama (sidebar + topbar). Pemakaian di halaman:
    @extends('layouts.app')
    @section('title', 'Judul Halaman')
    @section('subtitle', 'Keterangan singkat')    (opsional)
    @section('content') ... @endsection
    @push('scripts') ... @endpush                 (opsional)
    @push('modals')  ... @endpush                 (opsional, untuk <x-ui.modal>)
--}}
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <x-ui.head :title="trim($__env->yieldContent('title', config('ui.name')))" />
    @stack('head')
</head>
<body class="h-full font-sans text-slate-800 antialiased" x-data="{ sidebar:false }">

<div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar=false" class="fixed inset-0 z-30 bg-slate-900/50 backdrop-blur-sm lg:hidden"></div>

<x-ui.sidebar />

<div class="min-w-0 lg:pl-72">
    <x-ui.topbar>@stack('topbar')@if (auth()->user()->bisa('temuan.lihat') && ! auth()->user()->harus_ganti_password)<x-notifikasi />@endif</x-ui.topbar>
    <main class="min-w-0 px-4 py-6 sm:px-8">
        @yield('content')
        <p class="mt-10 text-center text-xs text-slate-400">{{ config('ui.name') }} {{ config('ui.version') }} · © {{ date('Y') }}</p>
    </main>
</div>

<x-ui.dialogs />
<x-pasang-petunjuk />
<x-ui.preview-modal />
@stack('modals')

<script>document.addEventListener('DOMContentLoaded', () => lucide.createIcons());</script>
@stack('scripts')
</body>
</html>
