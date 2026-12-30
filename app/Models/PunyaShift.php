<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Carbon;

/** Untuk tabel yang punya kolom tanggal (DATE, tanggal mulai shift) dan shift. */
trait PunyaShift
{
    protected function tanggal(): Attribute
    {
        return Attribute::make(get: fn ($v) => $v ? Carbon::parse($v)->startOfDay() : null, set: fn ($v) => Carbon::parse($v)->toDateString());
    }

    protected function shiftLabel(): Attribute
    {
        return Attribute::get(fn () => ucfirst($this->shift));
    }

    /** "Pagi, cek ke-2" (untuk tabel yang punya kolom putaran). */
    protected function shiftPutaran(): Attribute
    {
        return Attribute::get(fn () => ucfirst($this->shift).($this->putaran ? ", cek ke-{$this->putaran}" : ''));
    }
}
