<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function form(Request $request)
    {
        return $request->user() ? redirect()->route($request->user()->beranda()) : view('auth.login');
    }

    public function masuk(Request $request)
    {
        $data = $request->validate(
            ['username' => 'required|string|max:60', 'password' => 'required|string|max:200'],
            ['username.required' => 'Isi username atau NIP.', 'password.required' => 'Isi password.'],
        );
        $salah = fn (string $pesan) => back()->withInput($request->only('username'))->withErrors(['username' => $pesan]);

        // Dibatasi per akun, bukan per IP saja, karena semua HP satpam biasanya memakai satu jaringan kantor
        $kunci = 'login:'.sha1(mb_strtolower($data['username']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            return $salah('Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.');
        }

        foreach (['username', 'nip'] as $kolom) {
            if (Auth::attempt([$kolom => $data['username'], 'password' => $data['password'], 'aktif' => true], $request->boolean('remember'))) {
                RateLimiter::clear($kunci);
                $request->session()->regenerate();

                return redirect()->route($request->user()->beranda());
            }
        }
        RateLimiter::hit($kunci, 60);

        return $salah('Username/NIP atau password salah.');
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
