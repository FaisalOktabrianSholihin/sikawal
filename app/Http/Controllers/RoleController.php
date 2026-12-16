<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        return view('role.index', ['role' => Role::withCount('users')->orderBy('id')->get()]);
    }

    public function form(Request $request, ?int $id = null)
    {
        $role = $id ? Role::withCount('users')->findOrFail($id) : new Role;

        return view('role.form', ['role' => $role, 'bolehUbah' => ! $role->super && $request->user()->bolehMemberi($role)]);
    }

    public function simpan(Request $request, ?int $id = null)
    {
        $role = $id ? Role::findOrFail($id) : new Role;
        abort_if($role->super, 403, 'Role ini tidak bisa diubah.');

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60', Rule::unique('roles')->ignore($id)],
            'keterangan' => 'nullable|string|max:160',
            'izin' => 'nullable|array', 'izin.*' => ['string', Rule::in(Role::semuaIzin())],
        ], ['nama.required' => 'Isi nama role.', 'nama.unique' => 'Nama role ini sudah ada.', 'max' => 'Maksimal :max karakter.', 'izin.*' => 'Ada izin yang tidak dikenal. Muat ulang halaman.']);

        $izin = Role::rapikan($data['izin'] ?? []);
        if (! $request->user()->bolehMemberi($role) || ! $request->user()->bolehMemberiIzin($izin)) {
            return back()->withInput()->with('gagal', 'Anda hanya bisa memberi izin yang juga dimiliki akun Anda.');
        }
        if ($id === $request->user()->role_id && ! in_array('role.kelola', $izin, true)) {
            return back()->withInput()->with('gagal', 'Izin mengelola role tidak bisa dicabut dari role Anda sendiri.');
        }
        $role->fill(['nama' => $data['nama'], 'keterangan' => $data['keterangan'] ?? null, 'izin' => $izin])->save();

        return redirect()->route('role.index')->with('sukses', $id ? "Role {$role->nama} diperbarui. Berlaku langsung untuk semua penggunanya." : "Role {$role->nama} dibuat.");
    }

    public function hapus(Request $request, int $id)
    {
        $role = Role::withCount('users')->findOrFail($id);
        if ($role->super || ! $request->user()->bolehMemberi($role)) {
            return back()->with('gagal', 'Role ini tidak bisa dihapus.');
        }
        if ($role->users_count) {
            return back()->with('gagal', "Role {$role->nama} masih dipakai {$role->users_count} pengguna. Pindahkan mereka ke role lain dulu.");
        }
        $role->delete();

        return redirect()->route('role.index')->with('sukses', "Role {$role->nama} dihapus.");
    }
}
