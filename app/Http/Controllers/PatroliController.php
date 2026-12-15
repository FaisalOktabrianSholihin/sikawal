<?php

namespace App\Http\Controllers;

use App\Support\DemoData;
use App\Support\Periode;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class PatroliController extends Controller
{
    public function index(Request $request)
    {
        $f = Periode::dari($request, today()->subDays(6), today());
        $petugas = $request->integer('petugas') ?: null;
        $status = in_array($request->query('status'), ['aman', 'temuan', 'luar'], true) ? $request->query('status') : null;

        $scan = DemoData::scan($f->dari, $f->sampai, $f->shift, $f->titik)
            ->when($petugas, fn ($c) => $c->filter(fn ($s) => $s->petugas->id === $petugas))
            ->when($status, fn ($c) => $status === 'luar' ? $c->where('gps', '!=', 'valid') : $c->where('status', $status))
            ->values();

        $hal = max(1, $request->integer('page', 1));

        return view('patroli.index', [
            'f' => $f, 'petugasId' => $petugas, 'status' => $status,
            'data' => new LengthAwarePaginator($scan->forPage($hal, 20), $scan->count(), 20, $hal, ['path' => $request->url(), 'query' => $request->query()]),
            'titik' => DemoData::titik(), 'petugas' => DemoData::pengguna()->where('peran', 'satpam'), 'shift' => DemoData::shift(),
        ]);
    }
}
