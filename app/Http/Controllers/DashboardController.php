<?php

namespace App\Http\Controllers;

use App\Models\Patroli;
use App\Models\Temuan;
use App\Models\User;
use App\Support\Laporan;
use App\Support\Shift;

class DashboardController extends Controller
{
    public function index()
    {
        $shift = Shift::sekarang();
        $progres = Shift::progres($shift);
        $laporan = new Laporan(today()->startOfMonth(), today());
        $belum = Temuan::where('status', '!=', 'selesai');

        $petugas = Patroli::where('tanggal', $shift->tanggal->toDateString())->where('shift', $shift->key)->pluck('user_id');

        return view('dashboard', [
            'shift' => $shift,
            'progres' => $progres,
            'petugas' => User::whereIn('id', $petugas)->orderBy('name')->get(),
            'temuan' => (clone $belum)->lengkap()->take(5)->get(),
            'jumlahTemuan' => $belum->count(),
            'bulan' => $laporan->kelengkapan(),
            'bulanTemuan' => $laporan->jumlahTemuan(),
            'bulanLuar' => $laporan->jumlahGpsBermasalah(),
            'grafik' => (new Laporan(today()->subDays(14), today()->subDay()))->kelengkapan()->harian->map(function ($h) {
                $target = collect($h->shift)->sum('target');
                $tercek = collect($h->shift)->sum('tercek');

                return ['label' => $h->tanggal->translatedFormat('j M'), 'target' => $target, 'tercek' => $tercek, 'persen' => $target ? round($tercek / $target * 100, 1) : null];
            }),
        ]);
    }

    /** Dipanggil lonceng notifikasi setiap 30 detik. */
    public function notifikasi()
    {
        $baru = Temuan::where('status', 'baru');

        return response()->json([
            'jumlah' => (clone $baru)->count(),
            'items' => $baru->lengkap()->take(6)->get()->map(fn ($t) => [
                'id' => $t->id, 'titik' => $t->titik->nama, 'catatan' => $t->catatan,
                'waktu' => $t->waktu->diffForHumans(), 'url' => route('temuan.show', $t->id),
            ]),
        ]);
    }
}
