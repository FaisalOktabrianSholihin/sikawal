<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Data awal yang wajib ada: tiga role dan satu akun admin. Aman dijalankan berulang. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Role::firstOrNew(['nama' => 'Super Admin / IT']);
        $admin->forceFill(['super' => true, 'keterangan' => 'Akses penuh ke semua menu', 'izin' => []])->save();

        Role::firstOrCreate(['nama' => 'Danru / Bagian Umum'], [
            'keterangan' => 'Memantau patroli, menindaklanjuti temuan, mencetak laporan',
            'izin' => ['dashboard.lihat', 'log.lihat', 'temuan.lihat', 'temuan.tindak', 'laporan.lihat', 'laporan.ekspor'],
        ]);
        Role::firstOrCreate(['nama' => 'Anggota Satpam'], ['keterangan' => 'Scan QR dan melaporkan kondisi titik lewat HP', 'izin' => ['patroli.scan']]);

        if (! User::where('role_id', $admin->id)->exists()) {
            (new User)->forceFill([
                'name' => 'Admin IT', 'username' => 'admin', 'nip' => 'ADMIN', 'role_id' => $admin->id,
                'password' => 'password', 'harus_ganti_password' => true,
            ])->save();
            $this->command?->info('Akun admin dibuat. Username: admin, password: password (wajib diganti saat pertama masuk).');
        }
    }
}
