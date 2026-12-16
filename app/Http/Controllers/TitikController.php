<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\Titik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TitikController extends Controller
{
    public function index()
    {
        return view('titik.index', ['titik' => Titik::orderBy('urutan')->orderBy('id')->get(), 'radius' => Pengaturan::semua()['radius']]);
    }

    public function simpan(Request $request, ?int $id = null)
    {
        $titik = $id ? Titik::findOrFail($id) : new Titik;

        $data = $request->validate([
            'nama' => 'required|string|max:80', 'area' => 'required|string|max:60', 'urutan' => 'required|integer|min:1|max:999',
            'lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180', 'radius' => 'required|integer|min:5|max:500',
        ], [
            'required' => 'Wajib diisi.', 'numeric' => 'Isi dengan angka.', 'integer' => 'Isi dengan bilangan bulat.',
            'between' => 'Harus antara :min dan :max.', 'min' => 'Minimal :min.', 'radius.max' => 'Maksimal :max meter.', 'max' => 'Maksimal :max.',
        ]);

        DB::transaction(function () use ($titik, $data, $request) {
            $titik->fill($data)->save();
            $titik->aturAktif($request->boolean('aktif'));
        });

        return redirect()->route('titik.index')->with('sukses', $id ? "{$titik->nama} diperbarui." : "{$titik->nama} ditambahkan. QR siap dicetak.");
    }

    /** Ganti token bila stiker QR hilang atau disalin orang. QR lama langsung tidak berlaku. */
    public function qrBaru(int $id)
    {
        $titik = Titik::findOrFail($id);
        $titik->forceFill(['token' => Titik::tokenBaru()])->save();

        return redirect()->route('titik.index')->with('sukses', "QR {$titik->nama} diganti. Cetak dan tempel stiker yang baru.");
    }

    public function cetakQr(Request $request)
    {
        $ids = collect(explode(',', (string) $request->string('id')))->map(fn ($i) => (int) $i)->filter();

        return view('titik.cetak-qr', [
            'titik' => Titik::where('aktif', true)->when($ids->isNotEmpty(), fn ($q) => $q->whereIn('id', $ids))->orderBy('urutan')->orderBy('id')->get(),
            'per' => $request->query('per') === '1' ? 1 : 4, 'perusahaan' => Pengaturan::semua()['perusahaan'],
        ]);
    }
}
