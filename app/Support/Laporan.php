<?php

namespace App\Support;

use App\Models\Scan;
use App\Models\Temuan;
use App\Models\Titik;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Perhitungan rekap untuk dashboard, laporan, PDF, dan Excel. Semuanya memakai angka yang sama. */
class Laporan
{
    public function __construct(
        private Carbon $dari, private Carbon $sampai, private ?string $shift = null, private ?int $titik = null,
    ) {}

    /** Kelengkapan per hari, per titik, dan total. Shift yang belum selesai tidak ikut dihitung. */
    public function kelengkapan(): object
    {
        $titik = Titik::with('periode')->when($this->titik, fn ($q) => $q->whereKey($this->titik))->orderBy('urutan')->orderBy('id')->get();
        // Putaran yang sudah dicek untuk tiap titik pada tiap shift
        $ada = Scan::periode($this->dari, $this->sampai, $this->shift, $this->titik)->toBase()->get(['tanggal', 'shift', 'titik_id', 'putaran'])
            ->groupBy(fn ($s) => substr($s->tanggal, 0, 10)."|{$s->shift}|{$s->titik_id}")->map(fn ($g) => $g->pluck('putaran')->unique()->all());

        $target = $tercek = [];
        $harian = collect();
        for ($tgl = $this->dari->copy()->startOfDay(); $tgl <= $this->sampai; $tgl->addDay()) {
            $baris = [];
            foreach ($this->shift ? [$this->shift] : Shift::semua()->keys() as $key) {
                $jadwal = Shift::jadwal($key, $tgl);
                $wajib = $jadwal->selesai_pada <= now() ? $titik->filter(fn ($t) => $t->wajibPada($jadwal)) : collect();
                $n = 0;
                $kali = $jadwal->jumlah_putaran;
                foreach ($wajib as $t) {
                    $dicek = count(array_filter($ada[$tgl->toDateString()."|{$key}|{$t->id}"] ?? [], fn ($p) => $p <= $kali));
                    $target[$t->id] = ($target[$t->id] ?? 0) + $kali;
                    $tercek[$t->id] = ($tercek[$t->id] ?? 0) + $dicek;
                    $n += $dicek;
                }
                $baris[$key] = (object) ['selesai' => $wajib->isNotEmpty(), 'target' => $wajib->count() * $kali, 'tercek' => $n];
            }
            $harian->push((object) ['tanggal' => $tgl->copy(), 'shift' => $baris]);
        }

        $w = array_sum($target);
        $n = array_sum($tercek);

        return (object) [
            'harian' => $harian, 'target' => $w, 'tercek' => $n, 'terlewat' => $w - $n, 'persen' => self::persen($n, $w),
            'perTitik' => $titik->filter(fn ($t) => $t->aktif || isset($target[$t->id]))->map(fn ($t) => (object) [
                'titik' => $t, 'target' => $target[$t->id] ?? 0, 'tercek' => $tercek[$t->id] ?? 0,
                'terlewat' => ($target[$t->id] ?? 0) - ($tercek[$t->id] ?? 0), 'persen' => self::persen($tercek[$t->id] ?? 0, $target[$t->id] ?? 0),
            ])->values(),
        ];
    }

    /** Rekap lengkap untuk halaman laporan dan cetak. */
    public function rekap(): object
    {
        $r = $this->kelengkapan();
        $r->temuan = $this->temuan();
        $perTitik = $r->temuan->countBy(fn ($t) => $t->titik->id);
        $r->perTitik->each(fn ($b) => $b->temuan = $perTitik[$b->titik->id] ?? 0);
        $r->perPetugas = $this->perPetugas();
        $r->luar = $r->perPetugas->sum('luar');

        return $r;
    }

    public function temuan(): Collection
    {
        return Temuan::lengkap()->with('riwayat')->whereHas('scan', fn ($q) => $q->periode($this->dari, $this->sampai, $this->shift, $this->titik))->get();
    }

    public function scan(): Collection
    {
        return Scan::with(['titik', 'petugas'])->periode($this->dari, $this->sampai, $this->shift, $this->titik)->orderByDesc('waktu')->get();
    }

    /** Scan yang lokasinya perlu diperiksa: di luar radius atau tanpa GPS. */
    public function jumlahGpsBermasalah(): int
    {
        return Scan::periode($this->dari, $this->sampai, $this->shift, $this->titik)->where('gps', '!=', 'valid')->count();
    }

    public function jumlahTemuan(): int
    {
        return Scan::periode($this->dari, $this->sampai, $this->shift, $this->titik)->where('status', 'temuan')->count();
    }

    private function perPetugas(): Collection
    {
        $baris = Scan::periode($this->dari, $this->sampai, $this->shift, $this->titik)->toBase()
            ->selectRaw("user_id, count(*) as scan, count(distinct patroli_id) as hari, sum(case when status = 'temuan' then 1 else 0 end) as temuan, sum(case when gps <> 'valid' then 1 else 0 end) as luar")
            ->groupBy('user_id')->orderByDesc('scan')->get();
        $user = User::findMany($baris->pluck('user_id'))->keyBy('id');

        return $baris->map(fn ($b) => (object) ['petugas' => $user[$b->user_id], 'hari' => (int) $b->hari, 'scan' => (int) $b->scan, 'temuan' => (int) $b->temuan, 'luar' => (int) $b->luar]);
    }

    private static function persen(int $a, int $b): ?float
    {
        // Dibulatkan ke bawah: 100% hanya muncul bila benar-benar tidak ada yang terlewat
        return $b ? floor($a / $b * 1000) / 10 : null;
    }
}
