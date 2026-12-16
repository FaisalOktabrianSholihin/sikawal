<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Titik extends Model
{
    protected $table = 'titik';

    protected $fillable = ['nama', 'area', 'urutan', 'lat', 'lng', 'radius'];

    protected $casts = ['lat' => 'float', 'lng' => 'float', 'radius' => 'integer', 'urutan' => 'integer', 'aktif' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn (Titik $t) => $t->token ??= self::tokenBaru());
        static::created(function (Titik $t) {
            if (! $t->kode) {
                $t->forceFill(['kode' => sprintf('TTK-%02d', $t->id)])->saveQuietly();
            }
        });
    }

    public static function tokenBaru(): string
    {
        return Str::upper(Str::random(20));
    }

    public function periode(): HasMany
    {
        return $this->hasMany(TitikPeriode::class);
    }

    /** Aktifkan atau nonaktifkan, sekaligus mencatat periodenya. Panggil setelah titik tersimpan. */
    public function aturAktif(bool $aktif, ?Carbon $sejak = null): void
    {
        $sejak ??= now();
        $terbuka = $this->periode()->whereNull('selesai');
        if ($aktif && ! $terbuka->exists()) {
            $this->periode()->create(['mulai' => $sejak]);
        } elseif (! $aktif) {
            $terbuka->update(['selesai' => $sejak]);
        }
        $this->forceFill(['aktif' => $aktif])->save();
    }

    /** Wajib dicek pada sebuah shift bila titik aktif sampai shift itu berakhir. */
    public function wajibPada(object $jadwal): bool
    {
        return $this->periode->contains(fn ($p) => $p->mulai < $jadwal->selesai_pada && (! $p->selesai || $p->selesai >= $jadwal->selesai_pada));
    }
}
