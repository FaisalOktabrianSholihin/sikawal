<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['kunci', 'nilai'];

    protected $casts = ['nilai' => 'array'];

    private const CACHE = 'sikawal.pengaturan';

    /** Semua pengaturan, dilengkapi nilai bawaan. Dibaca dari database sekali per permintaan. */
    public static function semua(): array
    {
        if (! app()->bound(self::CACHE)) {
            app()->instance(self::CACHE, array_replace(self::bawaan(), self::all()->pluck('nilai', 'kunci')->all()));
        }

        return app(self::CACHE);
    }

    public static function simpan(array $data): void
    {
        foreach (array_intersect_key($data, self::bawaan()) as $kunci => $nilai) {
            self::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        }
        app()->forgetInstance(self::CACHE);
    }

    /** Jumlah putaran yang berlaku untuk shift yang dimulai pada waktu tertentu. */
    public static function jumlahPutaran(string $shift, \DateTimeInterface $mulai): int
    {
        $berlaku = collect(self::semua()['putaran'])->sortBy('berlaku')->last(fn ($p) => $p['berlaku'] <= $mulai->format('Y-m-d H:i:s'))
            ?? collect(self::semua()['putaran'])->sortBy('berlaku')->first();

        return max(1, (int) ($berlaku[$shift] ?? 1));
    }

    /** Jumlah putaran yang berlaku mulai sekarang: ['pagi' => 2, ...]. */
    public static function putaranSekarang(): array
    {
        return collect(['pagi', 'siang', 'malam'])->mapWithKeys(fn ($k) => [$k => self::jumlahPutaran($k, now())])->all();
    }

    private static function bawaan(): array
    {
        return [
            'perusahaan' => 'Nama Perusahaan',
            'alamat' => 'Alamat perusahaan',
            'shift' => [
                'pagi' => ['mulai' => '06:00', 'selesai' => '14:00'],
                'siang' => ['mulai' => '14:00', 'selesai' => '22:00'],
                'malam' => ['mulai' => '22:00', 'selesai' => '06:00'],
            ],
            // Berapa kali setiap titik dicek per shift. Riwayatnya disimpan supaya laporan bulan lalu
            // tetap memakai jumlah yang berlaku saat itu. Entri terakhir = yang berlaku sekarang.
            'putaran' => [['berlaku' => '2000-01-01 00:00:00', 'pagi' => 2, 'siang' => 2, 'malam' => 3]],
            'radius' => 30,
            'mode_gps' => 'tandai',   // tandai | tolak
            'foto_wajib' => false,
            'ttd' => [
                ['peran' => 'Dibuat oleh', 'nama' => '', 'jabatan' => 'Danru'],
                ['peran' => 'Diperiksa oleh', 'nama' => '', 'jabatan' => 'Koordinator Keamanan'],
                ['peran' => 'Disetujui oleh', 'nama' => '', 'jabatan' => 'Kepala Bagian Umum'],
            ],
        ];
    }
}
