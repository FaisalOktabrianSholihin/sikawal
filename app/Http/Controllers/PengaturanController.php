<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Support\Shift;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PengaturanController extends Controller
{
    public function index()
    {
        return view('pengaturan.index', ['atur' => Pengaturan::semua(), 'shift' => Shift::semua()]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'perusahaan' => 'required|string|max:100', 'alamat' => 'nullable|string|max:200',
            'shift' => 'required|array:pagi,siang,malam', 'shift.pagi' => 'required|array', 'shift.siang' => 'required|array', 'shift.malam' => 'required|array',
            'shift.*.mulai' => 'required|date_format:H:i', 'shift.*.selesai' => 'required|date_format:H:i|different:shift.*.mulai',
            'radius' => 'required|integer|min:5|max:500', 'mode_gps' => 'required|in:tandai,tolak',
            'ttd' => 'required|array|size:3', 'ttd.*.peran' => 'required|string|max:40', 'ttd.*.nama' => 'nullable|string|max:80', 'ttd.*.jabatan' => 'required|string|max:80',
        ], ['required' => 'Wajib diisi.', 'date_format' => 'Format jam tidak sesuai.', 'different' => 'Jam mulai dan selesai tidak boleh sama.', 'radius.*' => 'Isi radius 5 sampai 500 meter.', 'max' => 'Maksimal :max karakter.']);

        $this->periksaJamShift($data['shift']);

        Pengaturan::simpan([...$data, 'radius' => (int) $data['radius'], 'foto_wajib' => $request->boolean('foto_wajib'), 'ttd' => array_values($data['ttd'])]);

        return back()->with('sukses', 'Pengaturan disimpan.');
    }

    /** Shift harus berurutan pagi, siang, malam dan tidak saling menimpa. Jeda antar shift boleh. */
    private function periksaJamShift(array $shift): void
    {
        $menit = fn (string $jam) => (int) substr($jam, 0, 2) * 60 + (int) substr($jam, 3, 2);
        $awal = $menit($shift['pagi']['mulai']);
        $akhir = 0;
        foreach (['pagi', 'siang', 'malam'] as $k) {
            $mulai = ($menit($shift[$k]['mulai']) - $awal + 1440) % 1440;
            $lama = ($menit($shift[$k]['selesai']) - $menit($shift[$k]['mulai']) + 1440) % 1440;
            if ($mulai < $akhir || $mulai + $lama > 1440) {
                throw ValidationException::withMessages(["shift.{$k}.mulai" => "Jam shift {$k} bertabrakan dengan shift lain."]);
            }
            $akhir = $mulai + $lama;
        }
    }
}
