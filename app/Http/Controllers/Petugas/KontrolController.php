<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Support\DemoData;
use App\Support\Jarak;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KontrolController extends Controller
{
    /** Pilih shift, atau progres patroli bila shift sudah dimulai. */
    public function beranda(Request $request)
    {
        $aktif = $this->patroliAktif($request);
        if (! $aktif) {
            return view('petugas.mulai', ['shift' => $this->pilihanShift()]);
        }

        return view('petugas.beranda', ['shift' => $aktif, 'progres' => DemoData::progres($aktif)]);
    }

    public function mulai(Request $request)
    {
        $pilih = $this->pilihanShift()->firstWhere('key', $request->input('shift'));
        if (! $pilih || ! $pilih->bisa) {
            return back()->with('gagal', 'Shift itu belum bisa dimulai sekarang.');
        }
        $semua = DemoData::ambil('patroli');
        $semua[$request->user()->id] = ['shift' => $pilih->key, 'tanggal' => $pilih->tanggal->toDateString(), 'mulai' => now()->toDateTimeString()];
        DemoData::simpan('patroli', $semua);

        return redirect()->route('petugas.beranda')->with('sukses', "Patroli shift {$pilih->label} dimulai.");
    }

    public function akhiri(Request $request)
    {
        $semua = DemoData::ambil('patroli');
        unset($semua[$request->user()->id]);
        DemoData::simpan('patroli', $semua);
        $request->session()->forget('scan_valid');

        return redirect()->route('petugas.beranda')->with('sukses', 'Patroli diakhiri. Terima kasih.');
    }

    public function scan(Request $request)
    {
        if (! $aktif = $this->patroliAktif($request)) {
            return redirect()->route('petugas.beranda')->with('gagal', 'Pilih shift dulu sebelum memindai.');
        }

        return view('petugas.scan', ['shift' => $aktif, 'sisa' => DemoData::progres($aktif)->whereNull('scan')->pluck('titik')->values()]);
    }

    /** Memeriksa token QR dan koordinat. Balasan JSON: {url} bila sah, {pesan} bila tidak. */
    public function validasi(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string|max:200', 'lat' => 'nullable|required_with:lng|numeric|between:-90,90',
            'lng' => 'nullable|required_with:lat|numeric|between:-180,180', 'akurasi' => 'nullable|numeric|min:0',
        ]);
        $tolak = fn (string $pesan, int $kode = 422) => response()->json(['pesan' => $pesan], $kode);

        if (! $aktif = $this->patroliAktif($request)) {
            return $tolak('Shift sudah berakhir. Mulai shift lagi dari beranda.');
        }
        $token = Str::after($data['token'], 'SIKAWAL:');
        $titik = DemoData::titik(true)->first(fn ($t) => hash_equals($t->token, $token));
        if (! $titik) {
            return $tolak('QR ini bukan QR titik patroli SIKAWAL, atau sudah diganti.');
        }
        $sudah = DemoData::progres($aktif)->first(fn ($p) => $p->titik->id === $titik->id)->scan;
        if ($sudah) {
            return $tolak("{$titik->nama} sudah dicek pukul {$sudah->waktu->format('H.i')} oleh {$sudah->petugas->name}.");
        }

        $atur = DemoData::pengaturan();
        $jarak = isset($data['lat']) ? Jarak::meter($data['lat'], $data['lng'], $titik->lat, $titik->lng) : null;
        $gps = $jarak === null ? 'tidak_ada' : ($jarak <= $titik->radius ? 'valid' : 'luar');
        if ($atur['mode_gps'] === 'tolak' && $gps !== 'valid') {
            return $tolak($gps === 'luar'
                ? "Anda berada ".number_format($jarak, 0, ',', '.')." m dari {$titik->nama}. Mendekatlah sampai {$titik->radius} m, lalu pindai lagi."
                : 'Lokasi belum terbaca. Nyalakan GPS dan izinkan akses lokasi, lalu pindai lagi.');
        }

        $request->session()->put('scan_valid', [
            'titik_id' => $titik->id, 'waktu' => now()->toDateTimeString(), 'jarak' => $jarak, 'gps' => $gps,
            'akurasi' => isset($data['akurasi']) ? (int) round($data['akurasi']) : null, 'lat' => $data['lat'] ?? null, 'lng' => $data['lng'] ?? null,
        ]);

        return response()->json(['url' => route('petugas.kondisi'), 'titik' => $titik->nama]);
    }

    public function kondisi(Request $request)
    {
        [$scan, $titik] = $this->scanValid($request);
        if (! $scan) {
            return redirect()->route('petugas.scan')->with('gagal', 'Pindai QR di lokasi dulu.');
        }

        return view('petugas.kondisi', ['scan' => (object) $scan, 'titik' => $titik, 'shift' => $this->patroliAktif($request), 'fotoWajib' => DemoData::pengaturan()['foto_wajib']]);
    }

    public function simpan(Request $request)
    {
        [$scan, $titik] = $this->scanValid($request);
        $aktif = $this->patroliAktif($request);
        if (! $scan || ! $aktif) {
            return redirect()->route('petugas.beranda')->with('gagal', 'Waktu pengisian habis. Pindai QR sekali lagi.');
        }

        $data = $request->validate([
            'status' => 'required|in:aman,temuan',
            'kategori' => ['nullable', 'required_if:status,temuan', Rule::in(config('sikawal.kategori'))],
            'tingkat' => ['nullable', 'required_if:status,temuan', Rule::in(array_keys(config('sikawal.tingkat')))],
            'catatan' => 'nullable|required_if:status,temuan|string|max:500',
            'foto' => [DemoData::pengaturan()['foto_wajib'] ? 'required' : 'required_if:status,temuan', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], [
            'status.*' => 'Pilih kondisi titik ini.', 'kategori.*' => 'Pilih jenis temuan.', 'tingkat.*' => 'Pilih tingkat bahaya.',
            'catatan.required_if' => 'Jelaskan apa yang Anda temukan.', 'catatan.max' => 'Catatan maksimal 500 karakter.',
            'foto.required_if' => 'Foto wajib untuk temuan.', 'foto.required' => 'Foto wajib dilampirkan.', 'foto.max' => 'Foto terlalu besar, maksimal 8 MB.', 'foto.*' => 'Foto gagal diunggah. Ambil ulang fotonya.',
        ]);

        $nama = null;
        if ($request->hasFile('foto')) {
            $nama = Str::random(32).'.jpg';
            $request->file('foto')->storeAs('patroli', $nama, 'local');
        }
        $temuan = $data['status'] === 'temuan';
        DemoData::tambahScan([
            ...$scan, 'petugas_id' => $request->user()->id, 'shift' => $aktif->key, 'tanggal' => $aktif->tanggal->toDateString(),
            'status' => $data['status'], 'catatan' => $data['catatan'] ?? null, 'foto' => $nama,
            'kategori' => $temuan ? $data['kategori'] : null, 'tingkat' => $temuan ? $data['tingkat'] : null,
        ]);
        $request->session()->forget('scan_valid');

        return redirect()->route('petugas.beranda')->with('sukses', $temuan ? "Temuan di {$titik->nama} dilaporkan ke Danru." : "{$titik->nama} tercatat aman.");
    }

    public function riwayat(Request $request)
    {
        $scan = DemoData::scan(today()->subDays(13), today())->filter(fn ($s) => $s->petugas->id === $request->user()->id);

        return view('petugas.riwayat', ['hari' => $scan->groupBy(fn ($s) => $s->tanggal->toDateString().'|'.$s->shift), 'jumlah' => $scan->count()]);
    }

    /* ------------------------------------------------------------------ */

    /** Patroli yang sedang dijalankan petugas ini. Berakhir sendiri setelah jam shift + toleransi. */
    private function patroliAktif(Request $request): ?object
    {
        $p = DemoData::ambil('patroli')[$request->user()->id] ?? null;
        if (! $p) {
            return null;
        }
        $jadwal = DemoData::jadwal($p['shift'], Carbon::parse($p['tanggal']));

        return now() <= $jadwal->selesai_pada->copy()->addMinutes(config('sikawal.toleransi_menit')) ? $jadwal : null;
    }

    private function pilihanShift()
    {
        return DemoData::shift()->keys()->map(function ($key) {
            $awal = config('sikawal.toleransi_menit');
            foreach ([today()->subDay(), today(), today()->addDay()] as $tgl) {
                $j = DemoData::jadwal($key, $tgl);
                if (now() < $j->selesai_pada) {
                    $j->bisa = now() >= $j->mulai_pada->copy()->subMinutes($awal);

                    return $j;
                }
            }
        });
    }

    private function scanValid(Request $request): array
    {
        $scan = $request->session()->get('scan_valid');
        $titik = $scan ? DemoData::titik(true)->firstWhere('id', $scan['titik_id']) : null;
        $masihBerlaku = $titik && Carbon::parse($scan['waktu'])->addMinutes(config('sikawal.batas_formulir_menit'))->isFuture();

        return $masihBerlaku ? [$scan, $titik] : [null, null];
    }
}
