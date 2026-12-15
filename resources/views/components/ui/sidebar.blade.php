{{-- Sidebar berbasis config('ui.menu'). Butuh state Alpine `sidebar` dari <body> (sudah ada di layouts.app). --}}
@props(['menu' => null])
@php
    $menu ??= config('ui.menu', []);
    $u     = auth()->user();
    $name  = data_get($u, 'name', 'Demo User');
    $ini   = data_get($u, 'inisial') ?: collect(preg_split('/\s+/', trim($name)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $role  = data_get($u, config('ui.user.role', 'role.nama'));
    $izin  = fn ($k) => blank($k) || ! $u || ! method_exists($u, 'bisa') || $u->bisa($k);
    $href  = fn ($i) => (isset($i['route']) && \Illuminate\Support\Facades\Route::has($i['route'])) ? route($i['route'], $i['params'] ?? []) : ($i['url'] ?? '#');
    $on    = fn ($i) => ! empty($i['active']) && request()->routeIs(...(array) $i['active']);
@endphp
<aside class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col text-white transition-transform duration-200 lg:translate-x-0"
       :class="sidebar && '!translate-x-0'"
       style="background:linear-gradient(180deg,var(--b800) 0%,var(--b950) 100%)">
    <div class="flex items-center gap-3 px-6 py-5">
        <x-logo class="h-11 w-11" />
        <div class="leading-tight">
            <div class="text-lg font-extrabold tracking-wide">{{ config('ui.name') }}</div>
            <div class="text-[11px] text-brand-200">{{ config('ui.tagline') }}</div>
        </div>
        <span class="ml-auto rounded-full bg-emerald-400/15 px-2 py-0.5 text-[10px] font-bold text-emerald-300 ring-1 ring-emerald-300/40">{{ config('ui.version') }}</span>
    </div>

    <nav class="sidebar-scroll flex-1 overflow-y-auto px-4 pb-6">
        @foreach ($menu as $item)
            @php $type = $item['type'] ?? 'link'; @endphp
            @continue(! $izin($item['can'] ?? null))

            @if ($type === 'label')
                <div class="nav-label">{{ $item['label'] }}</div>

            @elseif ($type === 'group')
                @php
                    $kids = collect($item['children'] ?? [])->filter(fn ($c) => $izin($c['can'] ?? null));
                    $open = $kids->contains(fn ($c) => $on($c));
                @endphp
                @continue($kids->isEmpty())
                <div x-data="{ open: {{ $open ? 'true' : 'false' }} }">
                    <button type="button" @click="open=!open" class="nav-link w-full {{ $open ? 'text-white' : '' }}">
                        <i data-lucide="{{ $item['icon'] ?? 'folder' }}" class="h-[18px] w-[18px]"></i>{{ $item['label'] }}
                        <i data-lucide="chevron-down" class="ml-auto h-4 w-4 transition" :class="open && 'rotate-180'"></i>
                    </button>
                    <div x-show="open" x-collapse x-cloak class="ml-5 mt-1 space-y-1 border-l border-white/10 pl-3">
                        @foreach ($kids as $c)
                            <a href="{{ $href($c) }}" class="nav-link {{ $on($c) ? 'active' : '' }}"><i data-lucide="{{ $c['icon'] ?? 'circle' }}" class="h-4 w-4"></i>{{ $c['label'] }}</a>
                        @endforeach
                    </div>
                </div>

            @else
                <a href="{{ $href($item) }}" class="nav-link {{ $on($item) ? 'active' : '' }}"><i data-lucide="{{ $item['icon'] ?? 'circle' }}" class="h-[18px] w-[18px]"></i>{{ $item['label'] }}</a>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-white/10 p-4">
        <div class="flex items-center gap-3 rounded-xl bg-white/5 p-3">
            <div class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-400 to-{{ config('ui.accent', 'green') }}-500 text-sm font-bold">{{ $ini }}</div>
            <div class="min-w-0 leading-tight">
                <div class="truncate text-sm font-semibold">{{ $name }}</div>
                <div class="truncate text-[11px] text-brand-300">{{ $role ?: '—' }}</div>
            </div>
        </div>
    </div>
</aside>
