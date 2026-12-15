<?php

namespace Tests\Feature;

use App\Support\DemoData;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['sikawal.demo_file' => Storage::disk('local')->path('demo.json')]);   // jangan sentuh data demo asli
        $this->travelTo(today()->setTime(10, 0));
    }

    private function sebagai(int $id): static
    {
        return $this->withSession(['demo_user' => $id]);
    }

    public function test_beranda_mengarah_ke_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public static function halaman(): array
    {
        return array_map(fn ($u) => [$u], ['/dashboard', '/notifikasi', '/patroli', '/patroli?status=luar&shift=malam&dari=2026-13-99', '/temuan', '/temuan?status=baru&q=x', '/laporan', '/laporan/cetak?lampiran=1', '/laporan?titik=3&shift=pagi', '/titik', '/titik/cetak-qr', '/titik/cetak-qr?id=2&per=1', '/pengguna', '/pengaturan']);
    }

    #[DataProvider('halaman')]
    public function test_halaman_admin_terbuka(string $url): void
    {
        $this->sebagai(1)->get($url)->assertOk();
    }

    public function test_akses_dibatasi_per_peran(): void
    {
        $this->sebagai(2)->get('/titik')->assertRedirect('/dashboard');
        $this->sebagai(3)->get('/dashboard')->assertRedirect('/petugas');
        $this->sebagai(3)->post('/pengaturan/reset-demo')->assertForbidden();
        $this->sebagai(1)->get('/petugas')->assertRedirect('/dashboard');
    }

    public function test_alur_patroli_sampai_temuan_selesai(): void
    {
        $this->sebagai(3)->get('/petugas')->assertSee('Pilih shift');
        $this->post('/petugas/mulai', ['shift' => 'malam'])->assertSessionHas('gagal');
        $this->post('/petugas/mulai', ['shift' => 'pagi'])->assertRedirect('/petugas');
        $this->get('/petugas')->assertOk();
        $this->get('/petugas/scan')->assertOk();
        $this->get('/petugas/kondisi')->assertRedirect('/petugas/scan');

        $t = DemoData::titik()[7];
        $this->postJson('/petugas/scan', ['token' => 'ngawur'])->assertStatus(422)->assertJsonStructure(['pesan']);
        $this->postJson('/petugas/scan', ['token' => 'SIKAWAL:'.DemoData::titik()[0]->token])->assertStatus(422);
        $this->postJson('/petugas/scan', ['token' => "SIKAWAL:{$t->token}", 'lat' => $t->lat, 'lng' => $t->lng])->assertOk();
        $this->get('/petugas/kondisi')->assertOk()->assertSee($t->nama);

        $this->post('/petugas/kondisi', ['status' => 'temuan'])->assertSessionHasErrors(['kategori', 'tingkat', 'catatan', 'foto']);
        $this->post('/petugas/kondisi', ['status' => 'temuan', 'kategori' => 'Keamanan', 'tingkat' => 'tinggi', 'catatan' => 'Gembok rusak', 'foto' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors()->assertRedirect('/petugas');

        $this->assertSame(7, DemoData::progres(DemoData::shiftSekarang())->whereNotNull('scan')->count());
        $this->get('/petugas/riwayat')->assertSee('Gembok rusak');
        $temuan = DemoData::temuan()->firstWhere('catatan', 'Gembok rusak');
        $this->get("/foto/{$temuan->foto}")->assertOk();

        $this->sebagai(2)->get('/dashboard')->assertSee('Gembok rusak');
        $this->post("/temuan/{$temuan->id}", ['status' => 'selesai', 'catatan' => 'Gembok diganti'])->assertRedirect();
        $this->get("/temuan/{$temuan->id}")->assertOk()->assertSee('Gembok diganti');
        $this->assertSame('selesai', DemoData::temuan()->firstWhere('id', $temuan->id)->status);
    }

    public function test_mode_tolak_menolak_di_luar_radius(): void
    {
        DemoData::simpan('pengaturan', ['mode_gps' => 'tolak'] + DemoData::pengaturan());
        $t = DemoData::titik()[7];
        $this->sebagai(3)->post('/petugas/mulai', ['shift' => 'pagi']);
        $this->postJson('/petugas/scan', ['token' => "SIKAWAL:{$t->token}"])->assertStatus(422);
        $this->postJson('/petugas/scan', ['token' => "SIKAWAL:{$t->token}", 'lat' => $t->lat + 0.01, 'lng' => $t->lng])->assertStatus(422);
        $this->postJson('/petugas/scan', ['token' => "SIKAWAL:{$t->token}", 'lat' => $t->lat, 'lng' => $t->lng])->assertOk();
    }

    public function test_master_data_dan_pengaturan_tersimpan(): void
    {
        $this->sebagai(1)->post('/titik', ['nama' => 'Mess', 'area' => 'Belakang', 'urutan' => 11, 'lat' => -6.2, 'lng' => 106.8, 'radius' => 30, 'aktif' => 1])->assertSessionHasNoErrors();
        $this->assertCount(11, DemoData::titik(true));
        $lama = DemoData::titik()[0]->token;
        $this->post('/titik/1/qr-baru')->assertRedirect();
        $this->assertNotSame($lama, DemoData::titik()[0]->token);
        $this->post('/pengguna', ['name' => 'X', 'nip' => 'K9', 'username' => 'admin', 'peran' => 'satpam', 'password' => 'rahasia123'])->assertSessionHasErrors('username');
        $a = DemoData::pengaturan();
        $this->put('/pengaturan', ['perusahaan' => 'PT Uji'] + $a)->assertSessionHasNoErrors();
        $this->assertSame('PT Uji', DemoData::pengaturan()['perusahaan']);
        $this->get('/laporan/cetak')->assertSee('PT Uji');
    }
}
