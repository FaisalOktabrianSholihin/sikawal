<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = ['nama', 'keterangan', 'izin'];

    protected $attributes = ['super' => false, 'izin' => '[]'];

    protected $casts = ['super' => 'boolean', 'izin' => 'array'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Izin yang benar-benar berlaku. Izin yang sudah dihapus dari config diabaikan. */
    public function daftarIzin(): array
    {
        $semua = self::semuaIzin();

        return $this->super
            ? array_values(array_diff($semua, config('sikawal.izin_bukan_super')))
            : array_values(array_intersect($semua, $this->izin ?? []));
    }

    public static function semuaIzin(): array
    {
        return array_keys(array_merge(...array_values(config('sikawal.izin'))));
    }

    /** Buang izin tak dikenal dan tambahkan izin yang disyaratkan. */
    public static function rapikan(array $izin): array
    {
        foreach (config('sikawal.izin_butuh') as $punya => $butuh) {
            if (in_array($punya, $izin, true)) {
                $izin[] = $butuh;
            }
        }

        return array_values(array_intersect(self::semuaIzin(), $izin));
    }
}
