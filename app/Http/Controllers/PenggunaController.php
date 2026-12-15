<?php

namespace App\Http\Controllers;

use App\Support\DemoData;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    public function index(Request $request)
    {
        $q = mb_strtolower(trim((string) $request->query('q')));

        return view('pengguna.index', [
            'pengguna' => DemoData::pengguna()->when($q !== '', fn ($c) => $c->filter(fn ($u) => str_contains(mb_strtolower("{$u->name} {$u->username} {$u->nip} {$u->regu}"), $q)))->values(),
        ]);
    }

    public function simpan(Request $request, ?int $id = null)
    {
        $semua = DemoData::ambil('pengguna');
        abort_if($id && ! isset($semua[$id]), 404);
        $lain = collect($semua)->except($id ? [$id] : []);

        // Password belum dipakai di mode demo; aturannya disiapkan untuk backend.
        $data = $request->validate([
            'name' => 'required|string|max:80', 'nip' => ['required', 'string', 'max:30', Rule::notIn($lain->pluck('nip')->all())],
            'username' => ['required', 'alpha_dash', 'max:30', Rule::notIn($lain->pluck('username')->all())],
            'peran' => ['required', Rule::in(array_keys(config('sikawal.peran')))], 'regu' => 'nullable|string|max:30',
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8'],
        ], [
            'required' => 'Wajib diisi.', 'alpha_dash' => 'Hanya huruf, angka, strip, dan garis bawah.', 'not_in' => 'Sudah dipakai pengguna lain.',
            'password.min' => 'Password minimal 8 karakter.', 'max' => 'Maksimal :max karakter.',
        ]);
        unset($data['password']);

        $aktif = $request->boolean('aktif');
        if ($id === $request->user()->id && (! $aktif || $data['peran'] !== 'admin')) {
            return back()->with('gagal', 'Anda tidak bisa menonaktifkan atau mengubah peran akun sendiri.');
        }
        $baru = ! $id;
        $id ??= max([0, ...array_keys($semua)]) + 1;
        $semua[$id] = ['id' => $id, 'email' => "{$data['username']}@contoh.id", ...$data, 'regu' => $data['regu'] ?? null, 'aktif' => $aktif];
        DemoData::simpan('pengguna', $semua);

        return redirect()->route('pengguna.index')->with('sukses', $baru ? "{$data['name']} ditambahkan." : "{$data['name']} diperbarui.");
    }
}
