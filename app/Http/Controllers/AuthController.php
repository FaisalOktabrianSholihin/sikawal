<?php

namespace App\Http\Controllers;

use App\Support\DemoData;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function form(Request $request)
    {
        $demo = config('sikawal.demo');
        $aktif = $demo ? DemoData::pengguna()->firstWhere('id', $request->session()->get('demo_user')) : null;
        if ($aktif && $aktif->aktif) {
            return redirect()->route(config("sikawal.peran.{$aktif->peran}.beranda"));
        }

        return view('auth.login', [
            'contoh' => $demo ? collect(['satpam', 'danru', 'admin'])->map(fn ($p) => DemoData::pengguna()->where('aktif', true)->firstWhere('peran', $p))->filter() : collect(),
        ]);
    }

    public function masuk(Request $request)
    {
        $data = $request->validate(
            ['username' => 'required|string|max:60', 'password' => 'required|string|max:200'],
            ['username.required' => 'Isi username atau NIP.', 'password.required' => 'Isi password.'],
        );

        // TODO backend: ganti blok ini dengan Auth::attempt().
        $user = config('sikawal.demo')
            ? DemoData::pengguna()->first(fn ($u) => $u->aktif && in_array(strtolower($data['username']), [strtolower($u->username), strtolower($u->nip)], true))
            : null;

        if (! $user || ! hash_equals(config('sikawal.demo_password'), $data['password'])) {
            return back()->withInput($request->only('username'))->withErrors(['username' => 'Username/NIP atau password salah.']);
        }

        $request->session()->regenerate();
        $request->session()->put('demo_user', $user->id);

        return redirect()->route(config("sikawal.peran.{$user->peran}.beranda"));
    }

    public function keluar(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
