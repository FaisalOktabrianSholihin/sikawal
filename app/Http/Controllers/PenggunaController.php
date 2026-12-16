<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->string('q'));
        $cari = '%'.addcslashes($q, '%_\\').'%';

        return view('pengguna.index', [
            'pengguna' => User::with('role')
                ->when($q !== '', fn ($x) => $x->where(fn ($x) => $x->whereAny(['name', 'username', 'nip', 'regu'], 'like', $cari)))
                ->orderByDesc('aktif')->orderBy('name')->paginate(20)->withQueryString(),
            'role' => Role::orderBy('id')->get()->filter(fn ($r) => $request->user()->bolehMemberi($r))->values(),
        ]);
    }

    public function simpan(Request $request, ?int $id = null)
    {
        $saya = $request->user();
        $user = $id ? User::with('role')->findOrFail($id) : new User;
        if ($id && ! $saya->bolehMemberi($user->role)) {
            return back()->with('gagal', "Akses {$user->name} lebih tinggi dari akses Anda, jadi tidak bisa diubah dari akun ini.");
        }

        $request->merge(['username' => Str::lower((string) $request->string('username'))]);
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'nip' => ['required', 'string', 'max:30', Rule::unique('users')->ignore($id)],
            'username' => ['required', 'alpha_dash:ascii', 'max:30', Rule::unique('users')->ignore($id)],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')], 'regu' => 'nullable|string|max:30',
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8', 'max:200'],
        ], [
            'required' => 'Wajib diisi.', 'alpha_dash' => 'Hanya huruf, angka, strip, dan garis bawah.', 'unique' => 'Sudah dipakai pengguna lain.',
            'password.min' => 'Password minimal 8 karakter.', 'max' => 'Maksimal :max karakter.', 'role_id.*' => 'Pilih role.',
        ]);

        $role = Role::findOrFail($data['role_id']);
        $aktif = $request->boolean('aktif');
        if (! $saya->bolehMemberi($role)) {
            return back()->with('gagal', "Anda tidak bisa memberi role {$role->nama}, karena aksesnya lebih tinggi dari akun Anda.");
        }
        if ($id === $saya->id && (! $aktif || $role->id !== $saya->role_id)) {
            return back()->with('gagal', 'Anda tidak bisa menonaktifkan atau mengganti role akun sendiri.');
        }

        $user->fill(collect($data)->only(['name', 'nip', 'username', 'regu'])->all());
        $user->forceFill(['role_id' => $role->id, 'aktif' => $aktif]);
        if (filled($data['password'] ?? null)) {
            // Password dari admin hanya sementara; pemiliknya wajib mengganti saat masuk.
            $user->forceFill(['password' => $data['password'], 'harus_ganti_password' => $id !== $saya->id, 'remember_token' => Str::random(60)]);
        }
        $user->save();
        if ($id && $id !== $saya->id && filled($data['password'] ?? null) && config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $id)->delete();   // keluarkan dari semua perangkat
        }

        return redirect()->route('pengguna.index')->with('sukses', $id ? "{$user->name} diperbarui." : "{$user->name} ditambahkan.");
    }
}
