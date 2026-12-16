<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AkunController extends Controller
{
    public function index(Request $request)
    {
        $hp = $request->user()->bisa('patroli.scan') && ! $request->user()->bisa('dashboard.lihat');

        return view('akun.index', ['u' => $request->user(), 'layout' => $hp ? 'layouts.petugas' : 'layouts.app']);
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'password_lama' => 'required|current_password',
            'password' => 'required|string|min:8|max:200|confirmed|different:password_lama',
        ], [
            'password_lama.required' => 'Isi password lama.', 'password_lama.current_password' => 'Password lama salah.',
            'password.required' => 'Isi password baru.', 'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Ulangi password baru dengan tulisan yang sama.', 'password.different' => 'Password baru harus berbeda dari yang lama.',
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $data['password'], 'harus_ganti_password' => false])->save();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->beranda())->with('sukses', 'Password diganti.');
    }
}
