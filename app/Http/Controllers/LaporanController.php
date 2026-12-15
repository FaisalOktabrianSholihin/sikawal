<?php

namespace App\Http\Controllers;

use App\Support\DemoData;
use App\Support\Periode;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        return view('laporan.index', [...$this->data($request), 'titik' => DemoData::titik(), 'shift' => DemoData::shift()]);
    }

    /** Halaman A4 siap cetak. "Simpan sebagai PDF" lewat dialog cetak browser. */
    public function cetak(Request $request)
    {
        return view('laporan.cetak', [...$this->data($request), 'lampiran' => $request->boolean('lampiran'), 'atur' => DemoData::pengaturan()]);
    }

    private function data(Request $request): array
    {
        $f = Periode::dari($request, today()->startOfMonth(), today());

        return [
            'f' => $f, 'r' => DemoData::rekap($f->dari, $f->sampai, $f->shift, $f->titik),
            'namaShift' => $f->shift ? DemoData::shift()[$f->shift]->label : 'Semua shift',
            'namaTitik' => $f->titik ? (DemoData::titik()->firstWhere('id', $f->titik)->nama ?? '-') : 'Semua titik',
        ];
    }
}
