<?php

namespace App\Http\Controllers;

use App\Models\Scan;
use App\Models\Titik;
use App\Models\User;
use App\Support\Periode;
use App\Support\Shift;
use Illuminate\Http\Request;

class PatroliController extends Controller
{
    public function index(Request $request)
    {
        $f = Periode::dari($request, today()->subDays(6), today());
        $petugas = $request->integer('petugas') ?: null;
        $status = in_array($request->query('status'), ['aman', 'temuan', 'luar'], true) ? $request->query('status') : null;

        return view('patroli.index', [
            'f' => $f, 'petugasId' => $petugas, 'status' => $status,
            'data' => Scan::with(['titik', 'petugas', 'temuan'])->periode($f->dari, $f->sampai, $f->shift, $f->titik)
                ->when($petugas, fn ($q) => $q->where('user_id', $petugas))
                ->when($status === 'luar', fn ($q) => $q->where('gps', '!=', 'valid'))
                ->when(in_array($status, ['aman', 'temuan'], true), fn ($q) => $q->where('status', $status))
                ->orderByDesc('waktu')->paginate(20)->withQueryString(),
            'titik' => Titik::orderBy('urutan')->get(), 'shift' => Shift::semua(),
            'petugas' => User::whereIn('id', Scan::select('user_id'))->orderBy('name')->get(),
        ]);
    }
}
