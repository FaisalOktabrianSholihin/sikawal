<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PatroliController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\Petugas\KontrolController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TemuanController;
use App\Http\Controllers\TitikController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::get('/login', [AuthController::class, 'form'])->name('login');
Route::post('/login', [AuthController::class, 'masuk'])->name('login.proses');
Route::post('/logout', [AuthController::class, 'keluar'])->name('logout');

// Izin tiap rute dicentang lewat menu Role & Permission. Daftarnya di config/sikawal.php.
Route::middleware('masuk')->group(function () {
    Route::get('/akun', [AkunController::class, 'index'])->name('akun.index');
    Route::put('/akun/password', [AkunController::class, 'password'])->name('akun.password');
    Route::get('/foto/{nama}', FotoController::class)->where('nama', '[A-Za-z0-9]+\.jpg')->name('foto');

    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('izin:dashboard.lihat')->name('dashboard');
    Route::get('/notifikasi', [DashboardController::class, 'notifikasi'])->middleware('izin:temuan.lihat')->name('notifikasi');
    Route::get('/patroli', [PatroliController::class, 'index'])->middleware('izin:log.lihat')->name('patroli.index');

    Route::get('/temuan', [TemuanController::class, 'index'])->middleware('izin:temuan.lihat')->name('temuan.index');
    Route::get('/temuan/{id}', [TemuanController::class, 'show'])->whereNumber('id')->middleware('izin:temuan.lihat')->name('temuan.show');
    Route::post('/temuan/{id}', [TemuanController::class, 'tindakLanjut'])->whereNumber('id')->middleware('izin:temuan.tindak')->name('temuan.tindak');

    Route::get('/laporan', [LaporanController::class, 'index'])->middleware('izin:laporan.lihat')->name('laporan.index');
    Route::get('/laporan/cetak', [LaporanController::class, 'cetak'])->middleware('izin:laporan.ekspor')->name('laporan.cetak');
    Route::get('/laporan/excel', [LaporanController::class, 'excel'])->middleware('izin:laporan.ekspor')->name('laporan.excel');

    Route::middleware('izin:titik.lihat')->group(function () {
        Route::get('/titik', [TitikController::class, 'index'])->name('titik.index');
        Route::get('/titik/cetak-qr', [TitikController::class, 'cetakQr'])->name('titik.cetak');
    });
    Route::middleware('izin:titik.kelola')->group(function () {
        Route::post('/titik', [TitikController::class, 'simpan'])->name('titik.store');
        Route::put('/titik/{id}', [TitikController::class, 'simpan'])->whereNumber('id')->name('titik.update');
        Route::post('/titik/{id}/qr-baru', [TitikController::class, 'qrBaru'])->whereNumber('id')->name('titik.qr');
    });

    Route::get('/pengguna', [PenggunaController::class, 'index'])->middleware('izin:pengguna.lihat')->name('pengguna.index');
    Route::middleware('izin:pengguna.kelola')->group(function () {
        Route::post('/pengguna', [PenggunaController::class, 'simpan'])->name('pengguna.store');
        Route::put('/pengguna/{id}', [PenggunaController::class, 'simpan'])->whereNumber('id')->name('pengguna.update');
    });

    Route::middleware('izin:role.kelola')->prefix('role')->name('role.')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::get('/tambah', [RoleController::class, 'form'])->name('create');
        Route::post('/', [RoleController::class, 'simpan'])->name('store');
        Route::get('/{id}', [RoleController::class, 'form'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [RoleController::class, 'simpan'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [RoleController::class, 'hapus'])->whereNumber('id')->name('destroy');
    });

    Route::middleware('izin:pengaturan.kelola')->group(function () {
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [PengaturanController::class, 'simpan'])->name('pengaturan.update');
    });

    // Tampilan HP untuk petugas patroli
    Route::middleware('izin:patroli.scan')->prefix('petugas')->name('petugas.')->group(function () {
        Route::get('/', [KontrolController::class, 'beranda'])->name('beranda');
        Route::post('/mulai', [KontrolController::class, 'mulai'])->name('mulai');
        Route::post('/akhiri', [KontrolController::class, 'akhiri'])->name('akhiri');
        Route::get('/scan', [KontrolController::class, 'scan'])->name('scan');
        Route::post('/scan', [KontrolController::class, 'validasi'])->name('validasi');
        Route::get('/kondisi', [KontrolController::class, 'kondisi'])->name('kondisi');
        Route::post('/kondisi', [KontrolController::class, 'simpan'])->name('simpan');
        Route::get('/riwayat', [KontrolController::class, 'riwayat'])->name('riwayat');
    });
});
