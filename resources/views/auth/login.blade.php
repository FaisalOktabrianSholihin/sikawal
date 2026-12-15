@extends('layouts.guest')
@section('title', 'Masuk')

@section('content')
<div x-data="{ show:false, loading:false }">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Masuk ke SIKAWAL</h1>
        <p class="mt-2 text-sm text-slate-500">Gunakan akun yang diberikan oleh admin.</p>
    </div>

    <form x-ref="form" method="POST" action="{{ route('login.proses') }}" @submit="loading=true" class="space-y-5">
        @csrf
        <div>
            <label for="username" class="mb-1.5 block text-sm font-semibold text-slate-700">Username atau NIP</label>
            <div class="relative">
                <i data-lucide="user" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                <input id="username" x-ref="username" type="text" autocapitalize="none" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                       class="w-full rounded-xl border bg-white py-3 pl-10 text-base sm:text-sm pr-4 shadow-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100 {{ $errors->has('username') ? 'border-rose-400' : 'border-slate-200' }}"
                       placeholder="Username atau NIP">
            </div>
            @error('username')<p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-rose-600"><i data-lucide="circle-alert" class="h-3.5 w-3.5"></i>{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-700">Password</label>
            <div class="relative">
                <i data-lucide="lock" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                <input id="password" x-ref="password" :type="show ? 'text' : 'password'" name="password" required autocomplete="current-password"
                       class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 text-base sm:text-sm pr-11 shadow-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100" placeholder="••••••••">
                <button type="button" @click="show=!show" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1 text-xs font-semibold text-slate-400 hover:text-brand-600" x-text="show ? 'Sembunyi' : 'Lihat'"></button>
            </div>
        </div>

        <button type="submit" :disabled="loading"
                class="group relative flex w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-r from-brand-700 to-brand-500 py-3.5 text-sm font-bold text-white shadow-lg shadow-brand-500/30 transition hover:shadow-xl hover:shadow-brand-500/40 active:scale-[.99] disabled:opacity-70">
            <span x-show="!loading" class="flex items-center gap-2">Masuk</span>
            <span x-show="loading" x-cloak class="flex items-center gap-2">
                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" opacity=".25"/><path d="M4 12a8 8 0 018-8" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>Memverifikasi…
            </span>
        </button>
    </form>

    @if ($contoh->isNotEmpty())
        <div class="mt-8 rounded-2xl border border-dashed border-brand-300 bg-brand-50/60 p-4">
            <p class="text-sm font-semibold text-brand-900">Mode demo: masuk sebagai</p>
            <div class="mt-3 grid gap-2">
                @foreach ($contoh as $u)
                    <button type="button" @click="$refs.username.value=@js($u->username); $refs.password.value=@js(config('sikawal.demo_password')); $refs.form.requestSubmit()"
                            class="flex items-center justify-between rounded-xl border border-brand-200 bg-white px-4 py-2.5 text-left text-sm hover:border-brand-500">
                        <span class="font-semibold">{{ config("sikawal.peran.{$u->peran}.label") }}</span><span class="text-slate-500">{{ $u->username }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
