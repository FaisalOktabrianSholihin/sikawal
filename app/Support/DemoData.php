<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

/**
 * Sumber data sementara untuk tahap front-end.
 *
 * Semua controller mengambil data dari sini, dan bentuk objeknya sengaja dibuat mirip model
 * Eloquent ($titik->nama, $scan->petugas->name, $scan->waktu->format(...)). Saat backend dibuat,
 * ganti isi method ini dengan query; file Blade tidak perlu diubah.
 *
 * Riwayat dibuat dengan pola tetap (bukan acak), jadi angkanya sama setiap kali halaman dibuka.
 * Perubahan dari pengguna disimpan di storage/app/private/sikawal-demo.json, sehingga scan dari HP langsung terlihat di laptop.
 */
class DemoData
{
    private const HARI_RIWAYAT = 75;

    /* ---------------------------------------------------------------- penyimpanan */

    public static function ambil(string $bagian): array
    {
        return self::isi()[$bagian] ?? self::bawaan($bagian);
    }

    public static function simpan(string $bagian, array $isi): void
    {
        $semua = self::isi();
        $semua[$bagian] = $isi;
        File::ensureDirectoryExists(dirname(config('sikawal.demo_file')));
        File::replace(config('sikawal.demo_file'), json_encode($semua, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
    }

    public static function reset(): void
    {
        File::delete(config('sikawal.demo_file'));
    }

    private static function isi(): array
    {
        $file = config('sikawal.demo_file');

        return File::exists($file) ? (json_decode(File::get($file), true) ?: []) : [];
    }

    private static function bawaan(string $bagian): array
    {
        return match ($bagian) {
            'titik' => self::titikAwal(),
            'pengguna' => self::penggunaAwal(),
            'pengaturan' => [
                'perusahaan' => 'Nama Perusahaan',
                'alamat' => 'Alamat perusahaan',
                'shift' => [
                    'pagi' => ['mulai' => '06:00', 'selesai' => '14:00'],
                    'siang' => ['mulai' => '14:00', 'selesai' => '22:00'],
                    'malam' => ['mulai' => '22:00', 'selesai' => '06:00'],
                ],
                'radius' => 30,
                'mode_gps' => 'tandai',
                'foto_wajib' => false,
                'ttd' => [
                    ['peran' => 'Dibuat oleh', 'nama' => 'Hendra Gunawan', 'jabatan' => 'Danru'],
                    ['peran' => 'Diperiksa oleh', 'nama' => '', 'jabatan' => 'Koordinator Keamanan'],
                    ['peran' => 'Disetujui oleh', 'nama' => '', 'jabatan' => 'Kepala Bagian Umum'],
                ],
            ],
            default => [],   // scan, temuan, patroli
        };
    }

    private static function titikAwal(): array
    {
        $baris = [
            ['Pos Gerbang Utama', 'Depan', 0.0, 0.0], ['Parkir Karyawan', 'Depan', 0.0003, 0.0004],
            ['Kantor Utama', 'Depan', 0.0006, 0.0002], ['Gudang Bahan Baku', 'Tengah', 0.0010, 0.0006],
            ['Area Produksi', 'Tengah', 0.0013, 0.0003], ['Ruang Panel Listrik', 'Tengah', 0.0015, 0.0008],
            ['Gudang Barang Jadi', 'Tengah', 0.0018, 0.0005], ['Ruang Genset', 'Belakang', 0.0021, 0.0009],
            ['Area IPAL', 'Belakang', 0.0025, 0.0007], ['Pos Gerbang Belakang', 'Belakang', 0.0028, 0.0002],
        ];

        $hasil = [];
        foreach ($baris as $i => [$nama, $area, $dLat, $dLng]) {
            $id = $i + 1;
            $hasil[$id] = [
                'id' => $id, 'kode' => sprintf('TTK-%02d', $id), 'nama' => $nama, 'area' => $area, 'urutan' => $id,
                'token' => strtoupper(substr(hash('sha256', "sikawal-contoh-{$id}"), 0, 20)),
                'lat' => round(-6.2 - $dLat, 6), 'lng' => round(106.816 + $dLng, 6), 'radius' => 30,
                'aktif' => true, 'dibuat' => '2026-01-05',
            ];
        }

        return $hasil;
    }

    private static function penggunaAwal(): array
    {
        $baris = [
            ['Admin IT', 'admin', 'admin', null], ['Hendra Gunawan', 'danru', 'danru', null],
            ['Agus Setiawan', 'satpam', 'satpam', 'Regu A'], ['Bambang Irawan', 'bambang', 'satpam', 'Regu A'],
            ['Dedi Kurniawan', 'dedi', 'satpam', 'Regu B'], ['Eko Prasetyo', 'eko', 'satpam', 'Regu B'],
            ['Fajar Nugroho', 'fajar', 'satpam', 'Regu C'], ['Rudi Hartono', 'rudi', 'satpam', 'Regu C'],
        ];

        $hasil = [];
        foreach ($baris as $i => [$nama, $username, $peran, $regu]) {
            $id = $i + 1;
            $hasil[$id] = [
                'id' => $id, 'name' => $nama, 'username' => $username, 'nip' => sprintf('K%04d', 1200 + $id * 7),
                'email' => "{$username}@contoh.id", 'peran' => $peran, 'regu' => $regu, 'aktif' => true,
            ];
        }

        return $hasil;
    }

    /* ---------------------------------------------------------------- master */

    public static function titik(bool $hanyaAktif = false): Collection
    {
        return collect(self::ambil('titik'))->map(fn ($t) => (object) $t)
            ->when($hanyaAktif, fn ($c) => $c->where('aktif', true))->sortBy('urutan')->values();
    }

    public static function pengguna(): Collection
    {
        return collect(self::ambil('pengguna'))->map(fn ($u) => (object) $u)->values();
    }

    public static function pengaturan(): array
    {
        return self::ambil('pengaturan');
    }

    /* ---------------------------------------------------------------- shift */

    /** Semua shift: key => {key, label, icon, mulai, selesai, jam}. */
    public static function shift(): Collection
    {
        $icon = ['pagi' => 'sunrise', 'siang' => 'sun', 'malam' => 'moon'];

        return collect(self::pengaturan()['shift'])->map(fn ($s, $k) => (object) [
            'key' => $k, 'label' => ucfirst($k), 'icon' => $icon[$k], 'mulai' => $s['mulai'], 'selesai' => $s['selesai'],
            'jam' => str_replace(':', '.', $s['mulai']).'–'.str_replace(':', '.', $s['selesai']),
        ]);
    }

    /** Jadwal nyata satu shift pada satu tanggal. Shift yang melewati tengah malam ikut tanggal mulainya. */
    public static function jadwal(string $key, Carbon $tanggal): object
    {
        $s = self::shift()[$key];
        $mulai = $tanggal->copy()->setTimeFromTimeString($s->mulai);
        $selesai = $tanggal->copy()->setTimeFromTimeString($s->selesai);
        if ($selesai <= $mulai) {
            $selesai->addDay();
        }

        return (object) [...(array) $s, 'tanggal' => $tanggal->copy()->startOfDay(), 'mulai_pada' => $mulai, 'selesai_pada' => $selesai];
    }

    /** Shift yang sedang berjalan sekarang. */
    public static function shiftSekarang(): object
    {
        foreach ([today(), today()->subDay()] as $tgl) {
            foreach (self::shift()->keys() as $key) {
                $j = self::jadwal($key, $tgl);
                if (now() >= $j->mulai_pada && now() < $j->selesai_pada) {
                    return $j;
                }
            }
        }

        return self::jadwal('pagi', today());   // ada celah di jam shift
    }

    /* ---------------------------------------------------------------- scan */

    /** Semua scan pada rentang tanggal shift, terbaru di atas. */
    public static function scan(Carbon $dari, Carbon $sampai, ?string $shift = null, ?int $titikId = null): Collection
    {
        $awal = today()->subDays(self::HARI_RIWAYAT);
        $dari = $dari->copy()->startOfDay()->max($awal);
        $sampai = $sampai->copy()->startOfDay()->min(today());

        $titik = self::titik(true);
        $pengguna = self::pengguna()->keyBy('id');
        $satpam = $pengguna->where('peran', 'satpam')->whereBetween('id', [1, 8])->values();
        $asli = self::ambil('scan');
        $kini = self::shiftSekarang();
        $hasil = [];

        for ($tgl = $dari->copy(); $tgl <= $sampai; $tgl->addDay()) {
            foreach (self::shift()->keys()->values() as $si => $key) {
                if ($shift && $shift !== $key) {
                    continue;
                }
                $j = self::jadwal($key, $tgl);
                $berjalan = $kini->key === $key && $kini->tanggal->equalTo($tgl);
                if ($j->mulai_pada > now()) {
                    continue;
                }
                $petugas = $satpam->isEmpty() ? null : $satpam[($tgl->dayOfYear + $si * 2 + 1) % $satpam->count()];

                foreach ($titik as $urut => $t) {
                    if ($titikId && $titikId !== $t->id) {
                        continue;
                    }
                    $id = (int) ($tgl->format('ymd').$si.sprintf('%03d', $t->id));
                    if (isset($asli[$id])) {
                        continue;
                    }
                    $acak = crc32("{$id}-sikawal") % 1000;
                    // Shift berjalan: 6 titik pertama sudah dicek, sisanya menunggu dipindai.
                    if (! $petugas || $t->dibuat > $tgl->toDateString() || ($berjalan ? $urut >= 6 : $acak < 35)) {
                        continue;
                    }
                    $lama = $berjalan ? $j->mulai_pada->diffInSeconds(now()) : 5 * 3600;
                    $waktu = $j->mulai_pada->copy()->addSeconds((int) ($lama * ($urut + 1) / ($berjalan ? 7 : count($titik) + 1)) + ($berjalan ? 0 : $acak));
                    $temuan = $berjalan ? $urut === 3 : $acak >= 978;
                    $luar = ! $temuan && $acak >= 955;

                    $hasil[] = self::bentuk([
                        'id' => $id, 'shift' => $key, 'tanggal' => $tgl->toDateString(), 'waktu' => $waktu->toDateTimeString(),
                        'status' => $temuan ? 'temuan' : 'aman', 'jarak' => $luar ? 40 + $acak % 60 : 2 + $acak % 20, 'akurasi' => 5 + $acak % 9,
                        'gps' => $luar ? 'luar' : 'valid', 'foto' => null, 'catatan' => null,
                        ...($temuan ? self::contohTemuan($acak, $t) : []),
                    ], $t, $petugas);
                }
            }
        }

        $semuaTitik = self::titik()->keyBy('id');
        foreach ($asli as $s) {
            $cocok = $s['tanggal'] >= $dari->toDateString() && $s['tanggal'] <= $sampai->toDateString()
                && (! $shift || $shift === $s['shift']) && (! $titikId || $titikId === $s['titik_id']);
            if ($cocok && isset($semuaTitik[$s['titik_id']], $pengguna[$s['petugas_id']])) {
                $hasil[] = self::bentuk($s, $semuaTitik[$s['titik_id']], $pengguna[$s['petugas_id']]);
            }
        }

        return collect($hasil)->sortByDesc(fn ($s) => $s->waktu->timestamp)->values();
    }

    private static function bentuk(array $s, object $titik, object $petugas): object
    {
        return (object) [
            'kategori' => null, 'tingkat' => null, ...$s,
            'titik' => $titik, 'petugas' => $petugas,
            'tanggal' => Carbon::parse($s['tanggal']), 'waktu' => Carbon::parse($s['waktu']),
            'shift_label' => ucfirst($s['shift']),
        ];
    }

    private static function contohTemuan(int $acak, object $t): array
    {
        $contoh = [
            ['Kelistrikan', 'sedang', 'Lampu penerangan mati, area gelap saat dilewati.'],
            ['Keamanan', 'tinggi', 'Pintu ditemukan tidak terkunci. Sudah dikunci kembali.'],
            ['Kebakaran', 'sedang', 'Jarum tekanan APAR berada di zona merah.'],
            ['Fasilitas', 'rendah', 'Engsel pintu longgar dan sulit ditutup rapat.'],
            ['Lingkungan', 'sedang', 'Ada genangan air di lantai dekat pintu masuk.'],
        ];
        [$kategori, $tingkat, $catatan] = $contoh[$acak % count($contoh)];

        return compact('kategori', 'tingkat', 'catatan');
    }

    /** Simpan scan baru dari petugas. */
    public static function tambahScan(array $s): int
    {
        $si = self::shift()->keys()->search($s['shift']);
        $s['id'] = (int) (Carbon::parse($s['tanggal'])->format('ymd').$si.sprintf('%03d', $s['titik_id']));
        $semua = self::ambil('scan');
        $semua[$s['id']] = $s;
        self::simpan('scan', $semua);

        return $s['id'];
    }

    /** Kondisi setiap titik aktif pada satu shift: [{titik, scan|null}]. */
    public static function progres(object $jadwal): Collection
    {
        $scan = self::scan($jadwal->tanggal, $jadwal->tanggal, $jadwal->key)->keyBy(fn ($s) => $s->titik->id);

        return self::titik(true)->map(fn ($t) => (object) ['titik' => $t, 'scan' => $scan[$t->id] ?? null]);
    }

    /* ---------------------------------------------------------------- temuan */

    /** Scan berstatus temuan + status tindak lanjut dan riwayatnya. */
    public static function temuan(?Carbon $dari = null, ?Carbon $sampai = null, ?string $shift = null, ?int $titikId = null): Collection
    {
        $ubahan = self::ambil('temuan');
        $danru = self::pengguna()->firstWhere('peran', 'danru')->name ?? 'Danru';

        return self::scan($dari ?? today()->subDays(self::HARI_RIWAYAT), $sampai ?? today(), $shift, $titikId)
            ->where('status', 'temuan')
            ->map(function ($s) use ($ubahan, $danru) {
                $umur = (int) $s->waktu->diffInDays(now());
                $status = $umur >= 4 ? 'selesai' : ($umur >= 1 ? 'diproses' : 'baru');
                $riwayat = [['waktu' => $s->waktu->toDateTimeString(), 'oleh' => $s->petugas->name, 'status' => 'baru', 'catatan' => 'Temuan dilaporkan dari lokasi.']];
                if ($status !== 'baru') {
                    $riwayat[] = ['waktu' => $s->waktu->copy()->addHours(3)->toDateTimeString(), 'oleh' => $danru, 'status' => 'diproses', 'catatan' => 'Diteruskan ke bagian terkait.'];
                }
                if ($status === 'selesai') {
                    $riwayat[] = ['waktu' => $s->waktu->copy()->addHours(27)->toDateTimeString(), 'oleh' => $danru, 'status' => 'selesai', 'catatan' => 'Sudah diperbaiki dan dicek ulang di lokasi.'];
                }
                foreach ($ubahan[$s->id] ?? [] as $u) {
                    $riwayat[] = $u;
                    $status = $u['status'];
                }

                return (object) [
                    ...(array) $s, 'kode' => 'TMN-'.$s->id, 'status' => $status,
                    'riwayat' => collect($riwayat)->map(fn ($r) => (object) [...$r, 'waktu' => Carbon::parse($r['waktu'])]),
                ];
            })->values();
    }

    public static function tindakLanjut(int $id, string $status, string $catatan, string $oleh): void
    {
        $semua = self::ambil('temuan');
        $semua[$id][] = ['waktu' => now()->toDateTimeString(), 'oleh' => $oleh, 'status' => $status, 'catatan' => $catatan];
        self::simpan('temuan', $semua);
    }

    /* ---------------------------------------------------------------- rekap laporan */

    public static function rekap(Carbon $dari, Carbon $sampai, ?string $shift = null, ?int $titikId = null): object
    {
        $scan = self::scan($dari, $sampai, $shift, $titikId);
        $temuan = self::temuan($dari, $sampai, $shift, $titikId);
        $titik = self::titik(true)->when($titikId, fn ($c) => $c->where('id', $titikId))->values();
        $kunciShift = $shift ? collect([$shift]) : self::shift()->keys();
        $mulaiData = today()->subDays(self::HARI_RIWAYAT);

        $harian = [];
        $target = [];
        for ($tgl = $dari->copy()->startOfDay(); $tgl <= $sampai; $tgl->addDay()) {
            $baris = ['tanggal' => $tgl->copy(), 'shift' => []];
            foreach ($kunciShift as $key) {
                // Shift yang belum selesai tidak dihitung sebagai target, supaya persentase tidak turun semu.
                $hitung = $tgl >= $mulaiData && self::jadwal($key, $tgl)->selesai_pada <= now();
                $wajib = $hitung ? $titik->filter(fn ($t) => $t->dibuat <= $tgl->toDateString()) : collect();
                foreach ($wajib as $t) {
                    $target[$t->id] = ($target[$t->id] ?? 0) + 1;
                }
                $baris['shift'][$key] = (object) ['selesai' => $hitung, 'target' => $wajib->count(), 'tercek' => 0];
            }
            $harian[$tgl->toDateString()] = (object) $baris;
        }

        $dihitung = $scan->filter(fn ($s) => $harian[$s->tanggal->toDateString()]->shift[$s->shift]->selesai);
        foreach ($dihitung as $s) {
            $harian[$s->tanggal->toDateString()]->shift[$s->shift]->tercek++;
        }

        $persen = fn ($a, $b) => $b ? round($a / $b * 100, 1) : null;
        $perTitik = $titik->map(function ($t) use ($dihitung, $temuan, $target, $persen) {
            $n = $dihitung->filter(fn ($s) => $s->titik->id === $t->id)->count();
            $w = $target[$t->id] ?? 0;

            return (object) ['titik' => $t, 'target' => $w, 'tercek' => $n, 'terlewat' => max(0, $w - $n), 'persen' => $persen($n, $w),
                'temuan' => $temuan->filter(fn ($x) => $x->titik->id === $t->id)->count()];
        });
        $perPetugas = $scan->groupBy(fn ($s) => $s->petugas->id)->map(fn ($g) => (object) [
            'petugas' => $g[0]->petugas, 'scan' => $g->count(), 'temuan' => $g->where('status', 'temuan')->count(),
            'luar' => $g->where('gps', '!=', 'valid')->count(),
            'hari' => $g->unique(fn ($s) => $s->tanggal->toDateString().$s->shift)->count(),
        ])->sortByDesc('scan')->values();

        $w = $perTitik->sum('target');
        $n = $perTitik->sum('tercek');

        return (object) [
            'scan' => $scan, 'temuan' => $temuan, 'harian' => collect($harian)->values(), 'perTitik' => $perTitik, 'perPetugas' => $perPetugas,
            'target' => $w, 'tercek' => $n, 'terlewat' => max(0, $w - $n), 'persen' => $persen($n, $w),
            'luar' => $scan->where('gps', '!=', 'valid')->count(),
        ];
    }
}
