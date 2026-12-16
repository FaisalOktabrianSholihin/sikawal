<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Patroli;
use App\Models\Pengaturan;
use App\Models\Scan;
use App\Models\Temuan;
use App\Models\Titik;
use App\Support\Jarak;
use App\Support\Shift;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KontrolController extends Controller
{
    /** Pilih shift, atau progres patroli bila shift sudah dimulai. */
    public function beranda(Request $request)
    {
        $patroli = Patroli::aktif($request->user());
        if (! $patroli) {
            return view('petugas.mulai', ['shift' => Shift::pilihan()]);
        }

        return view('petugas.beranda', ['shift' => $patroli->jadwal(), 'progres' => Shift::progres($patroli->jadwal())]);
    }

    public function mulai(Request $request)
    {
        $pilih = Shift::pilihan()->firstWhere('key', $request->input('shift'));
        if (! $pilih || ! $pilih->bisa) {
            return back()->with('gagal', 'Shift itu belum bisa dimulai sekarang.');
        }
        Patroli::mulaiShift($request->user(), $pilih);

        return redirect()->route('petugas.beranda')->with('sukses', "Patroli shift {$pilih->label} dimulai.");
    }

    public function akhiri(Request $request)
    {
        Patroli::aktif($request->user())?->update(['selesai' => now()]);
        $request->session()->forget('scan_valid');

        return redirect()->route('petugas.beranda')->with('sukses', 'Patroli diakhiri. Terima kasih.');
    }

    public function scan(Request $request)
    {
        if (! $patroli = Patroli::aktif($request->user())) {
            return redirect()->route('petugas.beranda')->with('gagal', 'Pilih shift dulu sebelum memindai.');
        }

        return view('petugas.scan', ['simulasi' => config('sikawal.simulasi') ? Shift::progres($patroli->jadwal())->whereNull('scan')->pluck('titik') : collect()]);
    }

    /** Memeriksa token QR dan koordinat. Balasan JSON: {url} bila sah, {pesan} bila tidak. */
    public function validasi(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string|max:200', 'lat' => 'nullable|required_with:lng|numeric|between:-90,90',
            'lng' => 'nullable|required_with:lat|numeric|between:-180,180', 'akurasi' => 'nullable|numeric|min:0',
        ]);
        $tolak = fn (string $pesan, int $kode = 422) => response()->json(['pesan' => $pesan], $kode);

        if (! $patroli = Patroli::aktif($request->user())) {
            return $tolak('Shift sudah berakhir. Mulai shift lagi dari beranda.');
        }
        $token = Str::after($data['token'], 'SIKAWAL:');
        $titik = Titik::where('aktif', true)->where('token', $token)->first();
        if (! $titik) {
            return $tolak('QR ini bukan QR titik patroli SIKAWAL, atau sudah diganti.');
        }
        $sudah = $this->sudahDicek($titik, $patroli);
        if ($sudah) {
            return $tolak("{$titik->nama} sudah dicek pukul {$sudah->waktu->format('H.i')} oleh {$sudah->petugas->name}.");
        }

        $atur = Pengaturan::semua();
        $jarak = isset($data['lat']) ? Jarak::meter($data['lat'], $data['lng'], $titik->lat, $titik->lng) : null;
        $gps = $jarak === null ? 'tidak_ada' : ($jarak <= $titik->radius ? 'valid' : 'luar');
        if ($atur['mode_gps'] === 'tolak' && $gps !== 'valid') {
            return $tolak($gps === 'luar'
                ? "Anda berada ".number_format($jarak, 0, ',', '.')." m dari {$titik->nama}. Mendekatlah sampai {$titik->radius} m, lalu pindai lagi."
                : 'Lokasi belum terbaca. Nyalakan GPS dan izinkan akses lokasi, lalu pindai lagi.');
        }

        $request->session()->put('scan_valid', [
            'patroli_id' => $patroli->id, 'titik_id' => $titik->id, 'waktu' => now()->toDateTimeString(), 'jarak' => $jarak, 'gps' => $gps,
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

        return view('petugas.kondisi', ['scan' => (object) $scan, 'titik' => $titik, 'fotoWajib' => Pengaturan::semua()['foto_wajib']]);
    }

    public function simpan(Request $request)
    {
        [$scan, $titik, $patroli] = $this->scanValid($request);
        if (! $scan) {
            return redirect()->route('petugas.beranda')->with('gagal', 'Waktu pengisian habis. Pindai QR sekali lagi.');
        }

        $data = $request->validate([
            'status' => 'required|in:aman,temuan',
            'kategori' => ['nullable', 'required_if:status,temuan', Rule::in(config('sikawal.kategori'))],
            'tingkat' => ['nullable', 'required_if:status,temuan', Rule::in(array_keys(config('sikawal.tingkat')))],
            'catatan' => 'nullable|required_if:status,temuan|string|max:500',
            'foto' => [Pengaturan::semua()['foto_wajib'] ? 'required' : 'required_if:status,temuan', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], [
            'status.*' => 'Pilih kondisi titik ini.', 'kategori.*' => 'Pilih jenis temuan.', 'tingkat.*' => 'Pilih tingkat bahaya.',
            'catatan.required_if' => 'Jelaskan apa yang Anda temukan.', 'catatan.max' => 'Catatan maksimal 500 karakter.',
            'foto.required_if' => 'Foto wajib untuk temuan.', 'foto.required' => 'Foto wajib dilampirkan.', 'foto.max' => 'Foto terlalu besar, maksimal 8 MB.', 'foto.*' => 'Foto gagal diunggah. Ambil ulang fotonya.',
        ]);

        $temuan = $data['status'] === 'temuan';
        $foto = null;
        if ($request->hasFile('foto')) {
            $foto = Str::random(32).'.jpg';
            $request->file('foto')->storeAs('patroli', $foto, 'local') ?: throw new \RuntimeException('Foto gagal disimpan. Periksa izin tulis folder storage.');
        }

        try {
            DB::transaction(function () use ($scan, $patroli, $request, $data, $foto, $temuan) {
                $baru = Scan::create([
                    ...$scan, 'user_id' => $request->user()->id, 'tanggal' => $patroli->tanggal, 'shift' => $patroli->shift,
                    'status' => $data['status'], 'catatan' => $data['catatan'] ?? null, 'foto' => $foto,
                ]);
                if ($temuan) {
                    $t = Temuan::create(['scan_id' => $baru->id, 'kategori' => $data['kategori'], 'tingkat' => $data['tingkat']]);
                    $t->riwayat()->create(['user_id' => $request->user()->id, 'status' => 'baru', 'catatan' => 'Temuan dilaporkan dari lokasi.', 'waktu' => now()]);
                }
            });
        } catch (\Throwable $e) {
            if ($foto) {
                Storage::disk('local')->delete("patroli/{$foto}");
            }
            // Dua petugas mengirim titik yang sama pada saat bersamaan, atau tombol kirim tertekan dua kali
            if ($e instanceof UniqueConstraintViolationException) {
                $request->session()->forget('scan_valid');

                return redirect()->route('petugas.beranda')->with('gagal', "{$titik->nama} sudah dicek pada shift ini.");
            }
            throw $e;
        }
        $request->session()->forget('scan_valid');

        return redirect()->route('petugas.beranda')->with('sukses', $temuan ? "Temuan di {$titik->nama} dilaporkan ke Danru." : "{$titik->nama} tercatat aman.");
    }

    public function riwayat(Request $request)
    {
        $scan = Scan::with('titik')->where('user_id', $request->user()->id)->where('tanggal', '>=', today()->subDays(13)->toDateString())->orderByDesc('waktu')->get();

        return view('petugas.riwayat', ['hari' => $scan->groupBy(fn ($s) => $s->tanggal->toDateString().'|'.$s->shift), 'jumlah' => $scan->count()]);
    }

    /* ------------------------------------------------------------------ */

    private function sudahDicek(Titik $titik, Patroli $patroli): ?Scan
    {
        return Scan::with('petugas')->where('titik_id', $titik->id)->where('tanggal', $patroli->tanggal->toDateString())->where('shift', $patroli->shift)->first();
    }

    /** Hasil pemindaian yang sudah lolos pemeriksaan dan masih berlaku: [scan, titik, patroli]. */
    private function scanValid(Request $request): array
    {
        $scan = $request->session()->get('scan_valid');
        $patroli = $scan ? Patroli::aktif($request->user()) : null;
        $titik = $scan ? Titik::where('aktif', true)->find($scan['titik_id']) : null;
        $berlaku = $patroli?->id === ($scan['patroli_id'] ?? 0) && $titik
            && Carbon::parse($scan['waktu'])->addMinutes(config('sikawal.batas_formulir_menit'))->isFuture();

        return $berlaku ? [$scan, $titik, $patroli] : [null, null, null];
    }
}
