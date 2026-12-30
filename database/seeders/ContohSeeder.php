<?php

namespace Database\Seeders;

use App\Models\Patroli;
use App\Models\Role;
use App\Models\Scan;
use App\Models\Temuan;
use App\Models\Titik;
use App\Models\User;
use App\Support\Shift;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh untuk mencoba aplikasi: 10 titik, 7 pengguna, dan riwayat patroli 45 hari (sesuai jumlah putaran di Pengaturan).
 *   php artisan db:seed --class=ContohSeeder
 * Untuk menghapusnya sebelum dipakai sungguhan:
 *   php artisan migrate:fresh --seed
 */
class ContohSeeder extends Seeder
{
    private const HARI = 45;

    private const TEMUAN = [
        ['Kelistrikan', 'sedang', 'Lampu penerangan mati, area gelap saat dilewati.'],
        ['Keamanan', 'tinggi', 'Pintu ditemukan tidak terkunci. Sudah dikunci kembali.'],
        ['Kebakaran', 'sedang', 'Jarum tekanan APAR berada di zona merah.'],
        ['Fasilitas', 'rendah', 'Engsel pintu longgar dan sulit ditutup rapat.'],
        ['Lingkungan', 'sedang', 'Ada genangan air di lantai dekat pintu masuk.'],
    ];

    public function run(): void
    {
        if (app()->isProduction() || Titik::exists() || Scan::exists()) {
            $this->command?->error('Data contoh hanya untuk database kosong dan bukan di produksi. Tidak ada yang diubah.');

            return;
        }
        $this->call(DatabaseSeeder::class);
        DB::transaction(fn () => $this->isi());
        $this->command?->info('Akun contoh: danru, satpam, bambang, dedi, eko, fajar, rudi. Password semuanya: password');
    }

    private function isi(): void
    {
        $awal = today()->subDays(self::HARI);
        $titik = collect([
            ['Pos Gerbang Utama', 'Depan', 0.0, 0.0], ['Parkir Karyawan', 'Depan', 0.0003, 0.0004], ['Kantor Utama', 'Depan', 0.0006, 0.0002],
            ['Gudang Bahan Baku', 'Tengah', 0.0010, 0.0006], ['Area Produksi', 'Tengah', 0.0013, 0.0003], ['Ruang Panel Listrik', 'Tengah', 0.0015, 0.0008],
            ['Gudang Barang Jadi', 'Tengah', 0.0018, 0.0005], ['Ruang Genset', 'Belakang', 0.0021, 0.0009], ['Area IPAL', 'Belakang', 0.0025, 0.0007],
            ['Pos Gerbang Belakang', 'Belakang', 0.0028, 0.0002],
        ])->map(function ($b, $i) use ($awal) {
            $t = Titik::create(['nama' => $b[0], 'area' => $b[1], 'urutan' => $i + 1, 'lat' => -6.2 - $b[2], 'lng' => 106.816 + $b[3], 'radius' => 30]);
            $t->aturAktif(true, $awal->copy());

            return $t;
        });

        $danru = $this->pengguna('Hendra Gunawan', 'danru', 'K1214', null, 'Danru / Bagian Umum');
        $satpam = collect([['Agus Setiawan', 'satpam', 'A'], ['Bambang Irawan', 'bambang', 'A'], ['Dedi Kurniawan', 'dedi', 'B'], ['Eko Prasetyo', 'eko', 'B'], ['Fajar Nugroho', 'fajar', 'C'], ['Rudi Hartono', 'rudi', 'C']])
            ->map(fn ($b, $i) => $this->pengguna($b[0], $b[1], 'K'.(1221 + $i * 7), "Regu {$b[2]}", 'Anggota Satpam'));

        mt_srand(2026);   // hasilnya sama setiap kali dijalankan
        $kini = Shift::sekarang();
        for ($tgl = $awal->copy(); $tgl <= today(); $tgl->addDay()) {
            foreach (Shift::semua()->keys()->values() as $si => $key) {
                $j = Shift::jadwal($key, $tgl);
                if ($j->mulai_pada >= $kini->mulai_pada) {
                    continue;   // shift berjalan dibiarkan kosong supaya bisa dicoba dari awal
                }
                $petugas = $satpam[($tgl->dayOfYear + $si * 2) % $satpam->count()];
                $patroli = Patroli::create(['user_id' => $petugas->id, 'tanggal' => $tgl, 'shift' => $key, 'mulai' => $j->mulai_pada, 'selesai' => $j->selesai_pada]);
                // Cek dibuat menyebar sepanjang shift, satu keliling per cek
                $per = $j->mulai_pada->diffInSeconds($j->selesai_pada) / $j->jumlah_putaran;
                foreach (range(1, $j->jumlah_putaran) as $ke) {
                    $awalKeliling = $j->mulai_pada->copy()->addSeconds((int) (($ke - 1) * $per));
                    $langkah = $per * 0.7 / $titik->count();
                    foreach ($titik as $i => $t) {
                        if (mt_rand(1, 1000) <= 30) {
                            continue;   // terlewat
                        }
                        $temuan = mt_rand(1, 1000) <= 8;
                        $luar = ! $temuan && mt_rand(1, 1000) <= 25;
                        $waktu = $awalKeliling->copy()->addSeconds((int) ($langkah * ($i + 0.3)) + mt_rand(0, (int) ($langkah * 0.6)));
                        $isi = self::TEMUAN[mt_rand(0, count(self::TEMUAN) - 1)];
                        $scan = Scan::create([
                            'patroli_id' => $patroli->id, 'titik_id' => $t->id, 'user_id' => $petugas->id, 'tanggal' => $tgl, 'shift' => $key, 'putaran' => $ke, 'waktu' => $waktu,
                            'status' => $temuan ? 'temuan' : 'aman', 'catatan' => $temuan ? $isi[2] : null,
                            'lat' => $t->lat, 'lng' => $t->lng, 'akurasi' => mt_rand(4, 14), 'jarak' => $luar ? mt_rand(38, 95) : mt_rand(1, 24), 'gps' => $luar ? 'luar' : 'valid',
                        ]);
                        if ($temuan) {
                            $this->temuan($scan, $isi, $danru);
                        }
                    }
                }
            }
        }
        mt_srand();
    }

    private function temuan(Scan $scan, array $isi, User $danru): void
    {
        $umur = $scan->waktu->diffInDays(now());
        $status = $umur > 4 ? 'selesai' : ($umur > 1 ? 'diproses' : 'baru');
        $t = Temuan::create(['scan_id' => $scan->id, 'kategori' => $isi[0], 'tingkat' => $isi[1], 'status' => $status]);
        $t->forceFill(['kode' => 'TMN-'.$scan->waktu->format('ym').'-'.sprintf('%04d', $t->id)])->save();
        $t->riwayat()->create(['user_id' => $scan->user_id, 'status' => 'baru', 'catatan' => 'Temuan dilaporkan dari lokasi.', 'waktu' => $scan->waktu]);
        if ($status !== 'baru') {
            $t->riwayat()->create(['user_id' => $danru->id, 'status' => 'diproses', 'catatan' => 'Diteruskan ke bagian terkait.', 'waktu' => $scan->waktu->copy()->addHours(3)]);
        }
        if ($status === 'selesai') {
            $t->riwayat()->create(['user_id' => $danru->id, 'status' => 'selesai', 'catatan' => 'Sudah diperbaiki dan dicek ulang di lokasi.', 'waktu' => $scan->waktu->copy()->addHours(27)]);
        }
    }

    private function pengguna(string $nama, string $username, string $nip, ?string $regu, string $role): User
    {
        $u = (new User)->forceFill(['name' => $nama, 'username' => $username, 'nip' => $nip, 'regu' => $regu, 'password' => 'password', 'role_id' => Role::where('nama', $role)->value('id')]);
        $u->save();

        return $u;
    }
}
