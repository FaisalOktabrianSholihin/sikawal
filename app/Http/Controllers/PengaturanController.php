<?php

namespace App\Http\Controllers;

use App\Support\DemoData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PengaturanController extends Controller
{
    public function index()
    {
        return view('pengaturan.index', ['atur' => DemoData::pengaturan(), 'shift' => DemoData::shift()]);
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

        DemoData::simpan('pengaturan', [...$data, 'radius' => (int) $data['radius'], 'foto_wajib' => $request->boolean('foto_wajib'), 'ttd' => array_values($data['ttd'])]);

        return back()->with('sukses', 'Pengaturan disimpan.');
    }

    public function resetDemo()
    {
        abort_unless(config('sikawal.demo'), 404);
        DemoData::reset();
        Storage::disk('local')->deleteDirectory('patroli');

        return back()->with('sukses', 'Data contoh dikembalikan ke awal.');
    }
}
