@extends($layout)
@section('title', 'Ganti password')
@section('subtitle', $u->name.', '.$u->role->nama)
@if ($u->harus_ganti_password)@section('tanpa-nav', '1')@endif

@section('content')
<div class="max-w-md">
    @if ($layout === 'layouts.petugas')<h1 class="mb-4 text-2xl font-extrabold">Ganti password</h1>@endif
    @if ($u->harus_ganti_password)<p class="mb-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Password Anda masih sementara. Buat password sendiri dulu untuk melanjutkan.</p>@endif
    <x-ui.card>
        <form method="POST" action="{{ route('akun.password') }}" class="flex flex-col gap-4">@csrf @method('PUT')
            <input type="text" name="username" value="{{ $u->username }}" autocomplete="username" class="hidden" aria-hidden="true" tabindex="-1">
            @foreach ([['password_lama', 'Password lama', 'current-password'], ['password', 'Password baru', 'new-password'], ['password_confirmation', 'Ulangi password baru', 'new-password']] as [$n, $l, $a])
                <div><label class="lbl" for="{{ $n }}">{{ $l }}</label><input id="{{ $n }}" type="password" name="{{ $n }}" required autocomplete="{{ $a }}" class="field !text-base sm:!text-sm {{ $errors->has($n) ? 'err' : '' }}">
                    @error($n)<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror @if ($n === 'password')<p class="mt-1 text-xs text-slate-500">Minimal 8 karakter.</p>@endif</div>
            @endforeach
            <x-ui.button class="mt-1 w-full !py-3">Simpan password baru</x-ui.button>
        </form>
    </x-ui.card>
</div>
@endsection
