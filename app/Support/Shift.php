<?php

namespace App\Support;

use App\Models\Pengaturan;
use App\Models\Scan;
use App\Models\Titik;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class Shift
{
    private const ICON = ['pagi' => 'sunrise', 'siang' => 'sun', 'malam' => 'moon'];

    /** Semua shift: key => {key, label, icon, mulai, selesai, jam}. */
    public static function semua(): Collection
    {
        $atur = Pengaturan::semua()['shift'];

        return collect(self::ICON)->map(fn ($icon, $k) => (object) [
            'key' => $k, 'label' => ucfirst($k), 'icon' => $icon, 'mulai' => $atur[$k]['mulai'], 'selesai' => $atur[$k]['selesai'],
            'jam' => str_replace(':', '.', $atur[$k]['mulai']).'–'.str_replace(':', '.', $atur[$k]['selesai']),
        ]);
    }

    /** Jadwal nyata satu shift. Shift yang melewati tengah malam ikut tanggal mulainya. */
    public static function jadwal(string $key, Carbon $tanggal): object
    {
        $s = self::semua()[$key];
        $mulai = $tanggal->copy()->setTimeFromTimeString($s->mulai);
        $selesai = $tanggal->copy()->setTimeFromTimeString($s->selesai);
        if ($selesai <= $mulai) {
            $selesai->addDay();
        }

        return (object) [...(array) $s, 'tanggal' => $tanggal->copy()->startOfDay(), 'mulai_pada' => $mulai, 'selesai_pada' => $selesai];
    }

    /** Shift yang sedang berjalan. Bila ada jeda antar shift, shift terakhir yang dimulai. */
    public static function sekarang(): object
    {
        return collect([today()->subDay(), today()])
            ->flatMap(fn ($tgl) => self::semua()->keys()->map(fn ($k) => self::jadwal($k, $tgl)))
            ->filter(fn ($j) => $j->mulai_pada <= now())->sortByDesc(fn ($j) => $j->mulai_pada->timestamp)->first();
    }

    /** Shift berikutnya untuk dipilih petugas; `bisa` = sudah boleh dimulai. */
    public static function pilihan(): Collection
    {
        return self::semua()->keys()->map(function ($key) {
            foreach ([today()->subDay(), today(), today()->addDay()] as $tgl) {
                $j = self::jadwal($key, $tgl);
                if (now() < $j->selesai_pada) {
                    $j->bisa = now() >= $j->mulai_pada->copy()->subMinutes(config('sikawal.toleransi_menit'));

                    return $j;
                }
            }
        });
    }

    /** Kondisi setiap titik wajib pada satu shift: [{titik, scan|null}]. */
    public static function progres(object $jadwal): Collection
    {
        $scan = Scan::with('petugas')->where('tanggal', $jadwal->tanggal->toDateString())->where('shift', $jadwal->key)->get()->keyBy('titik_id');

        return Titik::with('periode')->orderBy('urutan')->orderBy('id')->get()
            ->filter(fn ($t) => $t->wajibPada($jadwal))
            ->map(fn ($t) => (object) ['titik' => $t, 'scan' => $scan[$t->id] ?? null])->values();
    }
}
