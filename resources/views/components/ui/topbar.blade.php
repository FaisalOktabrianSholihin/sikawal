{{-- Topbar sticky. Slot default = aksi tambahan di sebelah kiri menu user (mis. tombol notifikasi). --}}
@php
    $u    = auth()->user();
    $name = data_get($u, 'name', 'Demo User');
    $ini  = data_get($u, 'inisial') ?: collect(preg_split('/\s+/', trim($name)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $role = data_get($u, config('ui.user.role', 'role.nama'));
    $sub  = data_get($u, config('ui.user.sub', 'divisi.nama_divisi'), config('ui.user.sub_default', ''));
    $logout = \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : '#';
@endphp
<header class="sticky top-0 z-20 flex items-center gap-4 border-b border-slate-200/70 bg-white/80 px-4 py-3 backdrop-blur-xl sm:px-8">
    <button @click="sidebar=true" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"><i data-lucide="menu" class="h-5 w-5"></i></button>
    <div class="min-w-0 flex-1">
        <h1 class="truncate text-base font-bold text-slate-900 sm:text-lg">@yield('title', config('ui.name'))</h1>
        <p class="hidden truncate text-xs text-slate-500 sm:block">@yield('subtitle')</p>
    </div>

    {{ $slot }}

    <div class="relative ml-auto shrink-0" x-data="{ userMenu:false }" @click.outside="userMenu=false">
        <button @click="userMenu=!userMenu" class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white py-1.5 pl-1.5 pr-3 shadow-sm hover:border-brand-300">
            <span class="grid h-8 w-8 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-{{ config('ui.accent', 'green') }}-500 text-xs font-bold text-white">{{ $ini }}</span>
            <span class="hidden text-left leading-tight sm:block">
                <span class="block text-sm font-semibold">{{ $name }}</span>
                @if ($sub)<span class="block text-[11px] text-slate-500">{{ $sub }}</span>@endif
            </span>
            <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>
        </button>
        <div x-show="userMenu" x-cloak x-transition class="absolute right-0 mt-2 w-60 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
            <div class="border-b border-slate-100 px-4 py-3">
                <div class="text-sm font-semibold">{{ $name }}</div>
                <div class="truncate text-xs text-slate-500">{{ data_get($u, 'username') }}</div>
                @if ($role)<span class="mt-2 inline-block rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-600">{{ $role }}</span>@endif
            </div>
            <x-pasang-aplikasi tampilan="menu" />
            <a href="{{ route('akun.index') }}" class="flex items-center gap-2 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="key-round" class="h-4 w-4"></i>Ganti password</a>
            <form method="POST" action="{{ $logout }}">@csrf
                <button class="flex w-full items-center gap-2 px-4 py-3 text-sm font-medium text-rose-600 hover:bg-rose-50"><i data-lucide="log-out" class="h-4 w-4"></i>Keluar</button>
            </form>
        </div>
    </div>
</header>
