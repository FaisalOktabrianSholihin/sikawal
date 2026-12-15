<?php

namespace App\Http\Controllers;

use App\Support\DemoData;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TitikController extends Controller
{
    public function index()
    {
        return view('titik.index', ['titik' => DemoData::titik(), 'radius' => DemoData::pengaturan()['radius']]);
    }

    public function simpan(Request $request, ?int $id = null)
    {
        $semua = DemoData::ambil('titik');
        abort_if($id && ! isset($semua[$id]), 404);

        $data = $request->validate([
            'nama' => 'required|string|max:80', 'area' => 'required|string|max:60', 'urutan' => 'required|integer|min:1|max:999',
            'lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180', 'radius' => 'required|integer|min:5|max:500',
        ], [
            'required' => 'Wajib diisi.', 'numeric' => 'Isi dengan angka.', 'integer' => 'Isi dengan bilangan bulat.',
            'between' => 'Harus antara :min dan :max.', 'min' => 'Minimal :min.', 'radius.max' => 'Maksimal :max meter.', 'max' => 'Maksimal :max.',
        ]);
        $baru = ! $id;
        $id ??= max([0, ...array_keys($semua)]) + 1;
        $lama = $semua[$id] ?? ['id' => $id, 'kode' => sprintf('TTK-%02d', $id), 'token' => Str::upper(Str::random(20)), 'dibuat' => today()->toDateString()];

        $semua[$id] = [...$lama, ...$data, 'urutan' => (int) $data['urutan'], 'radius' => (int) $data['radius'], 'lat' => (float) $data['lat'], 'lng' => (float) $data['lng'], 'aktif' => $request->boolean('aktif')];
        DemoData::simpan('titik', $semua);

        return redirect()->route('titik.index')->with('sukses', $baru ? "{$data['nama']} ditambahkan. QR siap dicetak." : "{$data['nama']} diperbarui.");
    }

    /** Ganti token bila stiker QR hilang atau disalin orang. QR lama langsung tidak berlaku. */
    public function qrBaru(int $id)
    {
        $semua = DemoData::ambil('titik');
        abort_unless(isset($semua[$id]), 404);
        $semua[$id]['token'] = Str::upper(Str::random(20));
        DemoData::simpan('titik', $semua);

        return redirect()->route('titik.index')->with('sukses', "QR {$semua[$id]['nama']} diganti. Cetak dan tempel stiker yang baru.");
    }

    public function cetakQr(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('id')))->map(fn ($i) => (int) $i)->filter();

        return view('titik.cetak-qr', [
            'titik' => DemoData::titik(true)->when($ids->isNotEmpty(), fn ($c) => $c->whereIn('id', $ids))->values(),
            'per' => $request->query('per') === '1' ? 1 : 4, 'perusahaan' => DemoData::pengaturan()['perusahaan'],
        ]);
    }
}
