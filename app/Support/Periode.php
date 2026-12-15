<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Membaca filter tanggal, shift, dan titik dari URL. Nilai yang tidak masuk akal diabaikan. */
class Periode
{
    private const MAKS_HARI = 92;

    public static function dari(Request $request, Carbon $dariBawaan, Carbon $sampaiBawaan): object
    {
        $dari = self::tanggal($request->query('dari')) ?? $dariBawaan;
        $sampai = self::tanggal($request->query('sampai')) ?? $sampaiBawaan;
        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        if ($dari->diffInDays($sampai) > self::MAKS_HARI) {
            $dari = $sampai->copy()->subDays(self::MAKS_HARI);
        }
        $shift = $request->query('shift');

        return (object) [
            'dari' => $dari->startOfDay(), 'sampai' => $sampai->startOfDay(),
            'shift' => is_string($shift) && DemoData::shift()->has($shift) ? $shift : null,
            'titik' => $request->integer('titik') ?: null,
        ];
    }

    private static function tanggal(mixed $nilai): ?Carbon
    {
        if (! is_string($nilai) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $nilai, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return Carbon::parse($nilai);
    }
}
