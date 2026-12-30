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

    /** Diisi bila patroli baru saja dipindahkan otomatis dari shift lain (nama shift lama). */
    public ?string $pindahDari = null;

    /**
     * Patroli yang sedang dijalankan. Bila jam shiftnya sudah lewat (mis. shift pagi, sekarang 15.00),
     * patroli otomatis ditutup dan dilanjutkan ke shift yang sedang berjalan (shift siang).
     */
    public static function aktif(User $user): ?self
    {
        $p = self::where('user_id', $user->id)->whereNull('selesai')->latest('mulai')->first();
        if (! $p || now() < $p->jadwal()->selesai_pada) {
            return $p;
        }
        $baru = self::mulaiShift($user, Shift::sekarang());
        $baru->pindahDari = $p->shift !== $baru->shift || ! $p->tanggal->equalTo($baru->tanggal) ? $p->shift : null;

        return $baru;
    }

    /** Patroli yang sedang berjalan; bila belum ada, langsung dimulai pada shift sesuai jam sekarang. */
    public static function aktifAtauMulai(User $user): self
    {
        return self::aktif($user) ?? self::mulaiShift($user, Shift::sekarang());
    }

    /** Pesan untuk petugas setelah patroli dipindahkan otomatis. */
    public function pesanPindah(): ?string
    {
        return $this->pindahDari ? 'Shift '.ucfirst($this->pindahDari)." sudah selesai. Patroli Anda otomatis dilanjutkan ke shift {$this->shift_label}." : null;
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
