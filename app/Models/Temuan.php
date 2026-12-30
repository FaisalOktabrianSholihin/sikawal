<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Temuan menempel pada satu scan. Titik, petugas, waktu, foto, dan catatan diambil dari scan itu,
 * jadi Blade cukup menulis $temuan->titik->nama. Muat dengan Temuan::lengkap() agar hemat query.
 */
class Temuan extends Model
{
    protected $table = 'temuan';

    protected $fillable = ['scan_id', 'kategori', 'tingkat', 'status'];

    protected $attributes = ['status' => 'baru'];

    private const DARI_SCAN = ['titik', 'petugas', 'waktu', 'catatan', 'foto', 'gps', 'jarak', 'shift_label', 'shift_putaran', 'putaran'];

    protected static function booted(): void
    {
        static::created(fn (Temuan $t) => $t->forceFill(['kode' => 'TMN-'.now()->format('ym').'-'.sprintf('%04d', $t->id)])->saveQuietly());
    }

    public function getAttribute($key)
    {
        return in_array($key, self::DARI_SCAN, true) ? $this->scan->{$key} : parent::getAttribute($key);
    }

    public function scan(): BelongsTo
    {
        return $this->belongsTo(Scan::class);
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(TindakLanjut::class)->orderBy('waktu')->orderBy('id');
    }

    public function scopeLengkap($q): void
    {
        $q->with(['scan.titik', 'scan.petugas'])->latest('temuan.id');
    }
}
