<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\Titik;
use App\Support\Laporan;
use App\Support\Periode;
use App\Support\Shift;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $d = $this->data($request);

        return view('laporan.index', [...$d, 'r' => $d['laporan']->rekap(), 'titik' => Titik::orderBy('urutan')->get(), 'shift' => Shift::semua()]);
    }

    /** Halaman A4 siap cetak. "Simpan sebagai PDF" lewat dialog cetak browser. */
    public function cetak(Request $request)
    {
        $d = $this->data($request);

        return view('laporan.cetak', [
            ...$d, 'r' => $d['laporan']->rekap(), 'atur' => Pengaturan::semua(),
            'scan' => $request->boolean('lampiran') ? $d['laporan']->scan()->reverse() : null,
        ]);
    }

    /** Isi setiap lembar Excel. File .xlsx disusun di browser. */
    public function excel(Request $request)
    {
        $d = $this->data($request);
        $r = $d['laporan']->rekap();

        return response()->json([
            'Ringkasan' => [
                ['LAPORAN PATROLI SIKAWAL'], ['Perusahaan', Pengaturan::semua()['perusahaan']],
                ['Periode', $d['f']->dari->translatedFormat('j F Y').' sampai '.$d['f']->sampai->translatedFormat('j F Y')], ['Shift', $d['namaShift']], ['Titik', $d['namaTitik']], [],
                ['Kelengkapan (%)', $r->persen], ['Pengecekan per shift', $d['putaranTeks']], ['Pengecekan wajib', $r->target], ['Sudah dicek', $r->tercek], ['Terlewat', $r->terlewat], ['Temuan', $r->temuan->count()], ['GPS bermasalah', $r->luar],
            ],
            'Rekap Titik' => [['Kode', 'Titik', 'Area', 'Wajib', 'Dicek', 'Terlewat', 'Kelengkapan (%)', 'Temuan'],
                ...$r->perTitik->map(fn ($b) => [$b->titik->kode, $b->titik->nama, $b->titik->area, $b->target, $b->tercek, $b->terlewat, $b->persen, $b->temuan])],
            'Rekap Petugas' => [['NIP', 'Petugas', 'Shift dijalani', 'Scan', 'Temuan', 'GPS bermasalah'],
                ...$r->perPetugas->map(fn ($b) => [$b->petugas->nip, $b->petugas->name, $b->hari, $b->scan, $b->temuan, $b->luar])],
            'Temuan' => [['Nomor', 'Waktu', 'Titik', 'Jenis', 'Bahaya', 'Uraian', 'Petugas', 'Status', 'Tindak lanjut terakhir'],
                ...$r->temuan->map(fn ($t) => [$t->kode, $t->waktu->format('Y-m-d H:i'), $t->titik->nama, $t->kategori, config("sikawal.tingkat.{$t->tingkat}.label"), $t->catatan, $t->petugas->name, config("sikawal.status_temuan.{$t->status}.label"), $t->status === 'baru' ? null : $t->riwayat->last()->catatan])],
            'Log Scan' => [['Tanggal shift', 'Waktu scan', 'Shift', 'Cek ke', 'Kode', 'Titik', 'Petugas', 'Kondisi', 'Lokasi', 'Jarak (m)', 'Catatan'],
                ...$d['laporan']->scan()->map(fn ($s) => [$s->tanggal->format('Y-m-d'), $s->waktu->format('Y-m-d H:i'), $s->shift_label, $s->putaran, $s->titik->kode, $s->titik->nama, $s->petugas->name, $s->status === 'temuan' ? 'Ada temuan' : 'Aman', config("sikawal.gps.{$s->gps}.label"), $s->jarak, $s->catatan])],
        ]);
    }

    private function data(Request $request): array
    {
        $f = Periode::dari($request, today()->startOfMonth(), today());

        return [
            'f' => $f, 'laporan' => new Laporan($f->dari, $f->sampai, $f->shift, $f->titik),
            'putaranTeks' => collect(Pengaturan::putaranSekarang())->map(fn ($n, $k) => "{$k} {$n} kali")->implode(', '),
            'namaShift' => $f->shift ? 'Shift '.Shift::semua()[$f->shift]->label : 'Semua shift',
            'namaTitik' => $f->titik ? (Titik::find($f->titik)->nama ?? '-') : 'Semua titik',
        ];
    }
}
