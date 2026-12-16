<?php

namespace App\Http\Controllers;

use App\Models\Temuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TemuanController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $status = is_string($status) && array_key_exists($status, config('sikawal.status_temuan')) ? $status : null;
        $q = trim($request->string('q'));
        $cari = '%'.addcslashes($q, '%_\\').'%';
        $jumlah = Temuan::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('temuan.index', [
            'data' => Temuan::lengkap()
                ->when($status, fn ($x) => $x->where('status', $status))
                ->when($q !== '', fn ($x) => $x->where(fn ($x) => $x->where('kode', 'like', $cari)
                    ->orWhereHas('scan', fn ($s) => $s->where('catatan', 'like', $cari)
                        ->orWhereHas('titik', fn ($t) => $t->where('nama', 'like', $cari))
                        ->orWhereHas('petugas', fn ($u) => $u->where('name', 'like', $cari)))))
                ->paginate(12)->withQueryString(),
            'status' => $status, 'jumlah' => $jumlah, 'total' => $jumlah->sum(),
        ]);
    }

    public function show(int $id)
    {
        return view('temuan.show', ['t' => Temuan::lengkap()->with('riwayat.user')->findOrFail($id)]);
    }

    public function tindakLanjut(Request $request, int $id)
    {
        $data = $request->validate(
            ['status' => 'required|in:diproses,selesai', 'catatan' => 'required|string|max:1000'],
            ['catatan.required' => 'Tulis tindakan yang dilakukan.', 'catatan.max' => 'Maksimal 1000 karakter.', 'status.*' => 'Pilih status.'],
        );

        $tersimpan = DB::transaction(function () use ($request, $id, $data) {
            $t = Temuan::lockForUpdate()->findOrFail($id);
            if ($t->status === 'selesai') {
                return false;
            }
            $t->update(['status' => $data['status']]);
            $t->riwayat()->create([...$data, 'user_id' => $request->user()->id, 'waktu' => now()]);

            return true;
        });

        return redirect()->route('temuan.show', $id)->with(...($tersimpan
            ? ['sukses', $data['status'] === 'selesai' ? 'Temuan ditandai selesai.' : 'Tindak lanjut disimpan.']
            : ['gagal', 'Temuan ini sudah diselesaikan oleh orang lain.']));
    }
}
