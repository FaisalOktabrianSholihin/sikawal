<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pemakaian di rute: ->middleware('izin:laporan'). Daftar izin ada di config/sikawal.php. */
class Izin
{
    public function handle(Request $request, Closure $next, string $izin): Response
    {
        $user = $request->user();

        if ($user->bisa($izin)) {
            return $next($request);
        }
        if ($request->expectsJson() || ! $request->isMethod('GET')) {
            abort(403, 'Akun ini tidak punya akses.');
        }

        return redirect()->route(config("sikawal.peran.{$user->peran}.beranda"))->with('gagal', 'Akun Anda tidak punya akses ke halaman tersebut.');
    }
}
