<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Wajib login dengan akun aktif. Akun yang dinonaktifkan langsung keluar pada permintaan berikutnya. */
class Masuk
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $user = null;
        }
        if (! $user) {
            return $request->expectsJson()
                ? response()->json(['pesan' => 'Sesi berakhir. Silakan masuk kembali.'], 401)
                : redirect()->guest(route('login'));
        }
        if ($user->harus_ganti_password && ! $request->routeIs('akun.*')) {
            return $request->expectsJson()
                ? response()->json(['pesan' => 'Ganti password Anda dulu.'], 403)
                : redirect()->route('akun.index');
        }

        return $next($request);
    }
}
