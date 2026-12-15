<?php

namespace App\Http\Controllers;

use App\Support\DemoData;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class TemuanController extends Controller
{
    public function index(Request $request)
    {
        $semua = DemoData::temuan();
        $status = array_key_exists((string) $request->query('status'), config('sikawal.status_temuan')) ? $request->query('status') : null;
        $q = trim((string) $request->query('q'));

        $tampil = $semua->when($status, fn ($c) => $c->where('status', $status))
            ->when($q !== '', fn ($c) => $c->filter(fn ($t) => str_contains(mb_strtolower("{$t->kode} {$t->titik->nama} {$t->catatan} {$t->petugas->name}"), mb_strtolower($q))))
            ->values();
        $hal = max(1, $request->integer('page', 1));

        return view('temuan.index', [
            'data' => new LengthAwarePaginator($tampil->forPage($hal, 12), $tampil->count(), 12, $hal, ['path' => $request->url(), 'query' => $request->query()]),
            'status' => $status, 'jumlah' => $semua->countBy('status'), 'total' => $semua->count(),
        ]);
    }

    public function show(int $id)
    {
        return view('temuan.show', ['t' => $this->cari($id)]);
    }

    public function tindakLanjut(Request $request, int $id)
    {
        $t = $this->cari($id);
        abort_if($t->status === 'selesai', 422, 'Temuan ini sudah selesai.');
        $data = $request->validate(
            ['status' => 'required|in:diproses,selesai', 'catatan' => 'required|string|max:1000'],
            ['catatan.required' => 'Tulis tindakan yang dilakukan.', 'status.*' => 'Pilih status.'],
        );
        DemoData::tindakLanjut($id, $data['status'], $data['catatan'], $request->user()->name);

        return redirect()->route('temuan.show', $id)->with('sukses', $data['status'] === 'selesai' ? 'Temuan ditandai selesai.' : 'Tindak lanjut disimpan.');
    }

    private function cari(int $id): object
    {
        return DemoData::temuan()->firstWhere('id', $id) ?? abort(404);
    }
}
