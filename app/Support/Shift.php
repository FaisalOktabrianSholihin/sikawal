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

        // Berapa kali setiap titik wajib dicek pada shift ini; jamnya bebas selama shift berjalan
        return (object) [...(array) $s, 'tanggal' => $tanggal->copy()->startOfDay(), 'mulai_pada' => $mulai, 'selesai_pada' => $selesai, 'jumlah_putaran' => Pengaturan::jumlahPutaran($key, $mulai)];
    }

    /** Shift yang sedang berjalan. Bila ada jeda antar shift, shift terakhir yang dimulai. */
    public static function sekarang(): object
    {
        return collect([today()->subDay(), today()])
            ->flatMap(fn ($tgl) => self::semua()->keys()->map(fn ($k) => self::jadwal($k, $tgl)))
            ->filter(fn ($j) => $j->mulai_pada <= now())->sortByDesc(fn ($j) => $j->mulai_pada->timestamp)->first();
    }

    /**
     * Kondisi setiap titik wajib pada satu shift:
     * [{titik, semua: [1 => scan|null, 2 => ...], dicek: jumlah cek, wajib: jumlah putaran, lengkap: bool, temuan: bool, scan: cek terakhir|null}]
     */
    public static function progres(object $jadwal): Collection
    {
        $scan = Scan::with('petugas')->where('tanggal', $jadwal->tanggal->toDateString())->where('shift', $jadwal->key)->orderBy('putaran')->get()
            ->groupBy('titik_id')->map(fn ($g) => $g->keyBy('putaran'));

        return Titik::with('periode')->orderBy('urutan')->orderBy('id')->get()
            ->filter(fn ($t) => $t->wajibPada($jadwal))
            ->map(function ($t) use ($scan, $jadwal) {
                $semua = collect(range(1, $jadwal->jumlah_putaran))->mapWithKeys(fn ($k) => [$k => $scan[$t->id][$k] ?? null]);
                $ada = $semua->filter();

                return (object) [
                    'titik' => $t, 'semua' => $semua, 'dicek' => $ada->count(), 'wajib' => $jadwal->jumlah_putaran,
                    'lengkap' => $ada->count() >= $jadwal->jumlah_putaran, 'temuan' => $ada->contains('status', 'temuan'), 'scan' => $ada->last(),
                ];
            })->values();
    }

    /** Titik yang sebaiknya dicek berikutnya: yang paling sedikit dicek, lalu menurut urutan patroli. */
    public static function berikutnya(Collection $progres): ?object
    {
        return $progres->reject->lengkap->sortBy([['dicek', 'asc']])->first();
    }
}
