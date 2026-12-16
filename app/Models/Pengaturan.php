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
