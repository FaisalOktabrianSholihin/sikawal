<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\DemoData;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengganti sementara middleware 'auth'. Dalam mode demo, pengguna contoh dari session dipasang
 * sebagai auth()->user(), jadi Blade dan controller sudah memakai cara normal Laravel.
 * Saat login asli sudah jadi, ganti 'masuk' dengan 'auth' di routes/web.php.
 */
class Masuk
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('sikawal.demo')) {
            $data = DemoData::pengguna()->first(fn ($u) => $u->id === $request->session()->get('demo_user') && $u->aktif);
            if ($data) {
                Auth::setUser((new User)->forceFill((array) $data));
            }
        }

        if (! Auth::check()) {
            return $request->expectsJson()
                ? response()->json(['pesan' => 'Sesi berakhir. Silakan masuk kembali.'], 401)
                : redirect()->route('login');
        }

        return $next($request);
    }
}
