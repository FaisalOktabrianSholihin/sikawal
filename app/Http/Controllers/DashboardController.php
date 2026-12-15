<?php

namespace App\Http\Controllers;

use App\Support\DemoData;

class DashboardController extends Controller
{
    public function index()
    {
        $shift = DemoData::shiftSekarang();
        $progres = DemoData::progres($shift);
        $bulan = DemoData::rekap(today()->startOfMonth(), today());
        $duaPekan = DemoData::rekap(today()->subDays(14), today()->subDay());
        $bertugas = collect(DemoData::ambil('patroli'))->where('tanggal', $shift->tanggal->toDateString())->where('shift', $shift->key)->keys()
            ->merge($progres->pluck('scan')->filter()->map(fn ($s) => $s->petugas->id))->unique();

        return view('dashboard', [
            'shift' => $shift,
            'progres' => $progres,
            'petugas' => DemoData::pengguna()->whereIn('id', $bertugas)->values(),
            'temuan' => DemoData::temuan()->where('status', '!=', 'selesai')->values(),
            'bulan' => $bulan,
            'grafik' => $duaPekan->harian->map(function ($h) {
                $target = collect($h->shift)->sum('target');
                $tercek = collect($h->shift)->sum('tercek');

                return ['label' => $h->tanggal->translatedFormat('j M'), 'target' => $target, 'tercek' => $tercek, 'persen' => $target ? round($tercek / $target * 100, 1) : 0];
            }),
        ]);
    }

    /** Dipanggil lonceng notifikasi setiap 30 detik. */
    public function notifikasi()
    {
        $baru = DemoData::temuan()->where('status', 'baru');

        return response()->json([
            'jumlah' => $baru->count(),
            'items' => $baru->take(6)->map(fn ($t) => [
                'id' => $t->id, 'titik' => $t->titik->nama, 'catatan' => $t->catatan, 'tingkat' => config("sikawal.tingkat.{$t->tingkat}.label"),
                'waktu' => $t->waktu->diffForHumans(), 'url' => route('temuan.show', $t->id),
            ])->values(),
        ]);
    }
}
