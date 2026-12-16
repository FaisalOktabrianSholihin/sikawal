<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60)->unique();
            $table->string('keterangan', 160)->nullable();
            $table->boolean('super')->default(false);   // semua izin, tidak bisa diubah atau dihapus
            $table->json('izin');                        // daftar kunci izin, lihat config/sikawal.php
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('username', 30)->unique()->after('name');
            $table->string('nip', 30)->unique()->after('username');
            $table->foreignId('role_id')->after('nip')->constrained('roles')->restrictOnDelete();
            $table->string('regu', 30)->nullable()->after('role_id');
            $table->boolean('aktif')->default(true)->after('regu');
            $table->boolean('harus_ganti_password')->default(false)->after('password');
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci', 40)->primary();
            $table->json('nilai');
            $table->timestamps();
        });

        Schema::create('titik', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->nullable()->unique();
            $table->string('nama', 80);
            $table->string('area', 60);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('token', 64)->unique();       // isi QR
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('radius')->default(30);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // Kapan sebuah titik wajib dicek. Membuat angka "titik wajib" di laporan lama tetap benar
        // walaupun titik ditambah atau dinonaktifkan belakangan.
        Schema::create('titik_periode', function (Blueprint $table) {
            $table->id();
            $table->foreignId('titik_id')->constrained('titik')->cascadeOnDelete();
            $table->dateTime('mulai');
            $table->dateTime('selesai')->nullable();
        });

        Schema::create('patroli', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('tanggal');                     // tanggal mulai shift (shift malam ikut hari sebelumnya)
            $table->string('shift', 10);
            $table->dateTime('mulai');
            $table->dateTime('selesai')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'tanggal', 'shift']);
            $table->index(['tanggal', 'shift']);
        });

        Schema::create('scan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patroli_id')->constrained('patroli')->restrictOnDelete();
            $table->foreignId('titik_id')->constrained('titik')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('tanggal');
            $table->string('shift', 10);
            $table->dateTime('waktu')->index();
            $table->string('status', 10);                // aman | temuan
            $table->string('catatan', 500)->nullable();
            $table->string('foto', 60)->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->unsignedInteger('akurasi')->nullable();
            $table->unsignedInteger('jarak')->nullable();
            $table->string('gps', 10);                   // valid | luar | tidak_ada
            $table->timestamps();
            $table->unique(['tanggal', 'shift', 'titik_id']);   // satu titik sekali per shift
        });

        Schema::create('temuan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->nullable()->unique();
            $table->foreignId('scan_id')->unique()->constrained('scan')->restrictOnDelete();
            $table->string('kategori', 30);
            $table->string('tingkat', 10);
            $table->string('status', 10)->default('baru')->index();
            $table->timestamps();
        });

        Schema::create('tindak_lanjut', function (Blueprint $table) {
            $table->id();
            $table->foreignId('temuan_id')->constrained('temuan')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 10);
            $table->text('catatan');
            $table->dateTime('waktu');
        });
    }

    public function down(): void
    {
        foreach (['tindak_lanjut', 'temuan', 'scan', 'patroli', 'titik_periode', 'titik', 'pengaturan'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropUnique(['username']);
            $table->dropUnique(['nip']);
            $table->dropColumn(['username', 'nip', 'regu', 'aktif', 'harus_ganti_password']);
        });
        Schema::dropIfExists('roles');
    }
};
