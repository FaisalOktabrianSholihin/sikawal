<?php

namespace App\Models;

use App\Support\Shift;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu petugas menjalani satu shift. */
class Patroli extends Model
{
    use PunyaShift;

    protected $table = 'patroli';

    protected $fillable = ['user_id', 'tanggal', 'shift', 'mulai', 'selesai'];

    protected $casts = ['mulai' => 'datetime', 'selesai' => 'datetime'];

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Patroli yang sedang dijalankan. Berakhir sendiri setelah jam shift + toleransi. */
    public static function aktif(User $user): ?self
    {
        $p = self::where('user_id', $user->id)->whereNull('selesai')->latest('mulai')->first();

        return $p && now() <= $p->jadwal()->selesai_pada->copy()->addMinutes(config('sikawal.toleransi_menit')) ? $p : null;
    }

    public static function mulaiShift(User $user, object $jadwal): self
    {
        // Patroli lama yang lupa diakhiri ditutup pada jam selesai shiftnya
        self::where('user_id', $user->id)->whereNull('selesai')->get()->each(fn ($p) => $p->update(['selesai' => min(now(), $p->jadwal()->selesai_pada)]));

        $kunci = ['user_id' => $user->id, 'tanggal' => $jadwal->tanggal->toDateString(), 'shift' => $jadwal->key];
        $p = self::where($kunci)->first() ?? new self([...$kunci, 'mulai' => now()]);
        $p->selesai = null;
        $p->save();

        return $p;
    }

    public function jadwal(): object
    {
        return Shift::jadwal($this->shift, $this->tanggal);
    }
}
