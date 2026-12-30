{{-- Layout HP untuk anggota satpam: header ringkas, isi satu kolom, navigasi bawah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <x-ui.head :title="trim($__env->yieldContent('title', config('ui.name')))" :charts="false" />
    @stack('head')
</head>
<body class="min-h-screen font-sans text-slate-800 antialiased">
<header class="sticky top-0 z-20 bg-brand-800 text-white">
    <div class="mx-auto flex max-w-lg items-center gap-3 px-4 py-3">
        <x-logo class="h-10 w-10" />
        <div class="min-w-0 flex-1 leading-tight">
            <div class="truncate font-bold">{{ auth()->user()->name }}</div>
            <div class="truncate text-xs text-brand-200">{{ collect([auth()->user()->regu, 'NIP '.auth()->user()->nip])->filter()->implode(', ') }}</div>
        </div>
        <x-pasang-aplikasi tampilan="ikon" />
        @if (auth()->user()->bisa('dashboard.lihat'))<a href="{{ route('dashboard') }}" class="grid h-11 w-11 place-items-center rounded-xl text-brand-100 hover:bg-white/10" aria-label="Buka dashboard"><i data-lucide="layout-dashboard" class="h-5 w-5"></i></a>@endif
        <a href="{{ route('akun.index') }}" class="grid h-11 w-11 place-items-center rounded-xl text-brand-100 hover:bg-white/10" aria-label="Ganti password"><i data-lucide="key-round" class="h-5 w-5"></i></a>
        <form method="POST" action="{{ route('logout') }}" data-judul="Keluar dari akun?" data-confirm="Progres patroli Anda tetap tersimpan." data-tombol="Keluar" data-tipe="info">@csrf
            <button class="grid h-11 w-11 place-items-center rounded-xl text-brand-100 hover:bg-white/10" aria-label="Keluar"><i data-lucide="log-out" class="h-5 w-5"></i></button>
        </form>
    </div>
</header>

<main class="mx-auto max-w-lg px-4 pb-32 pt-5">@yield('content')</main>

@unless (trim($__env->yieldContent('tanpa-nav')))
@php $kini = request()->route()->getName(); @endphp
<nav class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white" style="padding-bottom:env(safe-area-inset-bottom)">
    <div class="mx-auto grid max-w-lg grid-cols-3 items-end px-4 text-xs font-semibold">
        <a href="{{ route('petugas.beranda') }}" class="flex flex-col items-center gap-1 py-3 {{ $kini === 'petugas.beranda' ? 'text-brand-700' : 'text-slate-500' }}"><i data-lucide="house" class="h-6 w-6"></i>Beranda</a>
        <a href="{{ route('petugas.scan') }}" class="flex flex-col items-center gap-1 pb-3 text-brand-800">
            <span class="-mt-6 grid h-16 w-16 place-items-center rounded-full bg-brand-600 text-white shadow-lg shadow-brand-900/30 ring-4 ring-white"><i data-lucide="scan-qr-code" class="h-7 w-7"></i></span>Scan QR
        </a>
        <a href="{{ route('petugas.riwayat') }}" class="flex flex-col items-center gap-1 py-3 {{ $kini === 'petugas.riwayat' ? 'text-brand-700' : 'text-slate-500' }}"><i data-lucide="history" class="h-6 w-6"></i>Riwayat</a>
    </div>
</nav>
@endunless

<x-ui.dialogs />
<x-pasang-petunjuk />
<script>document.addEventListener('DOMContentLoaded', () => lucide.createIcons());</script>
@stack('scripts')
</body>
</html>
