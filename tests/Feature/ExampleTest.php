<?php

namespace Tests\Feature;

use App\Models\Patroli;
use App\Models\Pengaturan;
use App\Models\Role;
use App\Models\Scan;
use App\Models\Temuan;
use App\Models\Titik;
use App\Models\User;
use App\Support\Laporan;
use App\Support\Shift;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sikawal.simulasi' => false]);
        Storage::fake('local');
        $this->travelTo(now()->setDate(2026, 12, 16)->setTime(10, 0));
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $role, array $isi = []): User
    {
        return User::factory()->create(['role_id' => Role::where('nama', 'like', "{$role}%")->value('id'), ...$isi]);
    }

    private function admin(): User
    {
        return tap(User::where('username', 'admin')->first())->update([])->forceFill(['harus_ganti_password' => false]);
    }

    private function titik(string $nama = 'Gudang', $sejak = null): Titik
    {
        $t = Titik::create(['nama' => $nama, 'area' => 'A', 'urutan' => 1, 'lat' => -6.2, 'lng' => 106.8, 'radius' => 30]);
        $t->aturAktif(true, $sejak ?? now()->subMinute());

        return $t;
    }

    private function pindai(Titik $t, array $isi = [])
    {
        return $this->postJson('/petugas/scan', ['token' => "SIKAWAL:{$t->token}", 'lat' => $t->lat, 'lng' => $t->lng, 'akurasi' => 8, ...$isi]);
    }

    public function test_login_admin_wajib_ganti_password(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->post('/login', ['username' => 'admin', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->post('/login', ['username' => 'admin', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/akun');
        $this->get('/akun')->assertOk();
        $this->put('/akun/password', ['password_lama' => 'password', 'password' => 'password', 'password_confirmation' => 'password'])->assertSessionHasErrors('password');
        $this->put('/akun/password', ['password_lama' => 'password', 'password' => 'rahasia-baru', 'password_confirmation' => 'rahasia-baru'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();
        $this->post('/logout');
        $this->post('/login', ['username' => 'ADMIN', 'password' => 'rahasia-baru']);
        $this->assertAuthenticated();
    }

    public function test_login_dibatasi_dan_akun_nonaktif_ditolak(): void
    {
        $u = $this->user('Anggota', ['username' => 'agus']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'agus', 'password' => 'salah']);
        }
        $this->post('/login', ['username' => 'agus', 'password' => 'password']);
        $this->assertGuest();
        $this->actingAs($u)->get('/petugas')->assertOk();
        $u->forceFill(['aktif' => false])->save();
        $this->actingAs($u->fresh())->get('/petugas')->assertRedirect('/login');
        $this->assertGuest();
        $this->travel(2)->minutes();
        $this->post('/login', ['username' => 'agus', 'password' => 'password'])->assertSessionHasErrors();
    }

    public function test_semua_halaman_admin_terbuka_saat_kosong_dan_berisi(): void
    {
        $url = ['/dashboard', '/notifikasi', '/patroli', '/patroli?status=luar&shift=malam&dari=2026-13-99', '/temuan', '/temuan?status=baru&q=x%25', '/laporan', '/laporan/cetak?lampiran=1', '/laporan/excel', '/laporan?titik=3&shift=pagi', '/titik', '/titik/cetak-qr', '/titik/cetak-qr?id=2&per=1', '/pengguna', '/pengguna?q=a', '/role', '/role/tambah', ...Role::pluck('id')->map(fn ($i) => "/role/{$i}"), '/pengaturan', '/akun'];
        foreach ($url as $u) {
            $this->actingAs($this->admin())->get($u)->assertOk();
        }
        $t = $this->titik();
        $s = $this->user('Anggota');
        $this->actingAs($s)->post('/petugas/mulai', ['shift' => 'pagi']);
        $this->pindai($t);
        $this->post('/petugas/kondisi', ['status' => 'temuan', 'kategori' => 'Keamanan', 'tingkat' => 'tinggi', 'catatan' => 'x', 'foto' => UploadedFile::fake()->image('a.jpg')]);
        foreach ([...$url, '/temuan/'.Temuan::value('id')] as $u) {
            $this->actingAs($this->admin())->get($u)->assertOk();
        }
    }

    public function test_alur_patroli_sampai_temuan_selesai(): void
    {
        $t = $this->titik('Ruang Genset');
        $u = $this->user('Anggota');
        $this->actingAs($u)->get('/petugas')->assertSee('Pilih shift');
        $this->get('/petugas/scan')->assertRedirect('/petugas');
        $this->pindai($t)->assertStatus(422);
        $this->post('/petugas/mulai', ['shift' => 'malam'])->assertSessionHas('gagal');
        $this->post('/petugas/mulai', ['shift' => 'pagi'])->assertRedirect('/petugas');
        $this->get('/petugas')->assertOk()->assertSee('Ruang Genset');
        $this->get('/petugas/scan')->assertOk()->assertDontSee($t->token);
        $this->get('/petugas/kondisi')->assertRedirect('/petugas/scan');

        $this->postJson('/petugas/scan', ['token' => 'ngawur'])->assertStatus(422)->assertJsonStructure(['pesan']);
        $this->pindai($t)->assertOk();
        $this->get('/petugas/kondisi')->assertOk()->assertSee('Ruang Genset');
        $this->post('/petugas/kondisi', ['status' => 'temuan'])->assertSessionHasErrors(['kategori', 'tingkat', 'catatan', 'foto']);
        $this->post('/petugas/kondisi', ['status' => 'temuan', 'kategori' => 'Keamanan', 'tingkat' => 'tinggi', 'catatan' => 'Gembok rusak', 'foto' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors()->assertRedirect('/petugas');
        $this->pindai($t)->assertStatus(422)->assertSee('sudah dicek');

        $scan = Scan::sole();
        $this->assertSame(['2026-12-16', 'pagi', 'valid', 0], [$scan->tanggal->toDateString(), $scan->shift, $scan->gps, $scan->jarak]);
        $this->get('/petugas/riwayat')->assertSee('Gembok rusak');
        $this->get("/foto/{$scan->foto}")->assertOk();
        $this->actingAs($this->user('Anggota'))->get("/foto/{$scan->foto}")->assertForbidden();

        $temuan = Temuan::sole();
        $this->assertSame(sprintf('TMN-2612-%04d', $temuan->id), $temuan->kode);
        $this->actingAs($this->user('Danru'))->get('/dashboard')->assertSee('Gembok rusak');
        $this->getJson('/notifikasi')->assertJson(['jumlah' => 1]);
        $this->get('/temuan?q=gembok')->assertSee($temuan->kode);
        $this->post("/temuan/{$temuan->id}", ['status' => 'selesai', 'catatan' => 'Gembok diganti'])->assertRedirect();
        $this->post("/temuan/{$temuan->id}", ['status' => 'diproses', 'catatan' => 'lagi'])->assertSessionHas('gagal');
        $this->get("/temuan/{$temuan->id}")->assertSee('Gembok diganti')->assertDontSee('lagi</p>', false);
        $this->assertSame('selesai', $temuan->fresh()->status);
    }

    public function test_dua_petugas_mengirim_titik_yang_sama(): void
    {
        $t = $this->titik();
        $a = $this->user('Anggota');
        $b = $this->user('Anggota');
        foreach ([$a, $b] as $u) {
            $this->actingAs($u)->post('/petugas/mulai', ['shift' => 'pagi']);
        }
        $this->pindai($t)->assertOk();   // b sudah memindai, lalu a mendahului mengirim
        Scan::create(['patroli_id' => Patroli::where('user_id', $a->id)->value('id'), 'titik_id' => $t->id, 'user_id' => $a->id, 'tanggal' => today(), 'shift' => 'pagi', 'waktu' => now(), 'status' => 'aman', 'gps' => 'valid']);
        $this->post('/petugas/kondisi', ['status' => 'aman', 'foto' => UploadedFile::fake()->image('a.jpg')])->assertSessionHas('gagal');
        $this->assertSame(1, Scan::count());
        $this->assertSame([], Storage::disk('local')->allFiles('patroli'));
    }

    public function test_shift_malam_ikut_tanggal_mulai_dan_formulir_kedaluwarsa(): void
    {
        $t = $this->titik();
        $this->travelTo(now()->setDate(2026, 12, 17)->setTime(2, 0));
        $this->actingAs($this->user('Anggota'))->post('/petugas/mulai', ['shift' => 'malam']);
        $this->pindai($t)->assertOk();
        $this->travel(20)->minutes();
        $this->post('/petugas/kondisi', ['status' => 'aman'])->assertSessionHas('gagal');
        $this->pindai($t)->assertOk();
        $this->post('/petugas/kondisi', ['status' => 'aman'])->assertSessionHas('sukses');
        $this->assertSame('2026-12-16', Scan::sole()->tanggal->toDateString());
        $this->travelTo(now()->setTime(6, 31));
        $this->get('/petugas')->assertSee('Pilih shift');
    }

    public function test_mode_tolak_menolak_di_luar_radius(): void
    {
        $t = $this->titik();
        $this->actingAs($this->user('Anggota'))->post('/petugas/mulai', ['shift' => 'pagi']);
        $this->pindai($t, ['lat' => $t->lat + 0.01])->assertOk();   // bawaan: disimpan dengan tanda
        Pengaturan::simpan(['mode_gps' => 'tolak']);
        $this->pindai($t, ['lat' => $t->lat + 0.01])->assertStatus(422);
        $this->postJson('/petugas/scan', ['token' => "SIKAWAL:{$t->token}"])->assertStatus(422);
        $this->pindai($t)->assertOk();
    }

    public function test_rekap_menghitung_terlewat_dan_titik_nonaktif(): void
    {
        $a = $this->titik('A', now()->subDays(3)->startOfDay());
        $b = $this->titik('B', now()->subDays(3)->startOfDay());
        $u = $this->user('Anggota');
        $j = Shift::jadwal('pagi', today()->subDay());
        $p = Patroli::create(['user_id' => $u->id, 'tanggal' => $j->tanggal, 'shift' => 'pagi', 'mulai' => $j->mulai_pada]);
        Scan::create(['patroli_id' => $p->id, 'titik_id' => $a->id, 'user_id' => $u->id, 'tanggal' => $j->tanggal, 'shift' => 'pagi', 'waktu' => $j->mulai_pada->addHour(), 'status' => 'aman', 'gps' => 'luar']);

        $r = (new Laporan(today()->subDay(), today()->subDay()))->rekap();
        $this->assertSame([6, 1, 5, 1], [$r->target, $r->tercek, $r->terlewat, $r->luar]);

        $b->aturAktif(false, today()->subDay()->setTime(15, 0));   // dinonaktifkan di tengah shift siang
        $r = (new Laporan(today()->subDay(), today()->subDay()))->rekap();
        $this->assertSame([4, 1], [$r->target, $r->tercek]);       // B hanya wajib pada shift pagi
        $this->assertSame(0, (new Laporan(today()->addDay(), today()->addDay()))->rekap()->target);
    }

    public function test_permission_mengatur_akses_dan_menu(): void
    {
        $danru = $this->user('Danru');
        $this->actingAs($danru)->get('/titik')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertDontSee('Role &amp; Permission', false)->assertSee('Log Patroli');
        $this->post('/titik', [])->assertForbidden();
        $satpam = $this->user('Anggota');
        $this->actingAs($satpam)->get('/dashboard')->assertRedirect('/petugas');
        $this->actingAs($this->admin())->get('/petugas')->assertRedirect('/dashboard');

        $role = Role::where('nama', 'like', 'Danru%')->first();
        $this->put("/role/{$role->id}", ['nama' => $role->nama, 'izin' => ['titik.kelola']])->assertSessionHas('sukses');
        $this->assertSame(['titik.lihat', 'titik.kelola'], $role->fresh()->izin);
        $this->actingAs($danru->fresh())->get('/dashboard')->assertRedirect('/titik');
        $this->get('/titik')->assertOk()->assertDontSee('Log Patroli');

        $kosong = Role::create(['nama' => 'Kosong']);
        $this->actingAs(User::factory()->create(['role_id' => $kosong->id]))->get('/dashboard')->assertRedirect('/akun');
        $this->get('/akun')->assertOk();
    }

    public function test_tidak_bisa_menaikkan_akses_sendiri(): void
    {
        $super = Role::where('super', true)->first();
        $hrd = Role::create(['nama' => 'HRD', 'izin' => ['pengguna.lihat', 'pengguna.kelola', 'role.kelola']]);
        $u = User::factory()->create(['role_id' => $hrd->id]);
        $data = ['name' => 'X', 'nip' => 'K9', 'username' => 'xx', 'password' => 'rahasia123', 'aktif' => 1];
        $this->actingAs($u)->get('/pengguna')->assertOk();
        $this->get("/role/{$super->id}")->assertOk();
        $this->post('/pengguna', [...$data, 'role_id' => $super->id])->assertSessionHas('gagal');
        $this->put('/pengguna/'.User::where('username', 'admin')->value('id'), [...$data, 'role_id' => $hrd->id])->assertSessionHas('gagal');
        $this->put("/role/{$super->id}", ['nama' => 'X'])->assertForbidden();
        $this->put("/role/{$hrd->id}", ['nama' => 'HRD', 'izin' => ['role.kelola', 'laporan.lihat']])->assertSessionHas('gagal');
        $this->put("/role/{$hrd->id}", ['nama' => 'HRD', 'izin' => ['pengguna.lihat']])->assertSessionHas('gagal');
        $this->post('/pengguna', [...$data, 'role_id' => Role::where('nama', 'Anggota Satpam')->value('id')])->assertSessionHas('sukses');
        $this->assertTrue(User::where('username', 'xx')->first()->harus_ganti_password);
        $this->delete("/role/{$hrd->id}")->assertSessionHas('gagal');
    }

    public function test_master_data_dan_pengaturan_tersimpan(): void
    {
        $this->actingAs($this->admin())->post('/titik', ['nama' => 'Mess', 'area' => 'Belakang', 'urutan' => 11, 'lat' => -6.2, 'lng' => 106.8, 'radius' => 30, 'aktif' => 1])->assertSessionHasNoErrors();
        $t = Titik::sole();
        $this->assertSame(sprintf('TTK-%02d', $t->id), $t->kode);
        $this->post("/titik/{$t->id}/qr-baru")->assertRedirect();
        $this->assertNotSame($t->token, $t->fresh()->token);
        $this->post('/pengguna', ['name' => 'X', 'nip' => 'K9', 'username' => 'Admin', 'role_id' => 1, 'password' => 'rahasia123'])->assertSessionHasErrors('username');
        $this->put('/pengguna/'.User::where('username', 'admin')->value('id'), ['name' => 'Admin', 'nip' => 'A', 'username' => 'admin', 'role_id' => User::where('username', 'admin')->value('role_id')])->assertSessionHas('gagal');

        $a = Pengaturan::semua();
        $this->put('/pengaturan', ['perusahaan' => 'PT Uji'] + $a)->assertSessionHasNoErrors();
        $this->get('/laporan/cetak')->assertSee('PT Uji');
        $a['shift']['siang']['mulai'] = '13:00';
        $this->put('/pengaturan', $a)->assertSessionHasErrors('shift.siang.mulai');
        $this->assertSame('14:00', Pengaturan::semua()['shift']['siang']['mulai']);
    }
}
