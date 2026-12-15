<?php

namespace App\Support;

class Jarak
{
    /** Jarak dua koordinat dalam meter (rumus haversine). */
    public static function meter(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;

        return (int) round(6371000 * 2 * asin(min(1, sqrt($a))));
    }
}
