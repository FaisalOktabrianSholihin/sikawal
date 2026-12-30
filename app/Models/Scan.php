<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Scan extends Model
{
    use PunyaShift;

    protected $table = 'scan';

    protected $fillable = ['patroli_id', 'titik_id', 'user_id', 'tanggal', 'shift', 'putaran', 'waktu', 'status', 'catatan', 'foto', 'lat', 'lng', 'akurasi', 'jarak', 'gps'];

    protected $casts = ['waktu' => 'datetime', 'lat' => 'float', 'lng' => 'float', 'putaran' => 'integer', 'akurasi' => 'integer', 'jarak' => 'integer'];

    public function titik(): BelongsTo
    {
        return $this->belongsTo(Titik::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function temuan(): HasOne
    {
        return $this->hasOne(Temuan::class);
    }

    /** Filter yang sama untuk log patroli, temuan, dan laporan. */
    public function scopePeriode(Builder $q, Carbon $dari, Carbon $sampai, ?string $shift = null, ?int $titik = null): void
    {
        $q->whereBetween('scan.tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->when($shift, fn ($q) => $q->where('scan.shift', $shift))
            ->when($titik, fn ($q) => $q->where('scan.titik_id', $titik));
    }
}
