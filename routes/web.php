<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PatroliController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\Petugas\KontrolController;
use App\Http\Controllers\TemuanController;
use App\Http\Controllers\TitikController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::get('/login', [AuthController::class, 'form'])->name('login');
Route::post('/login', [AuthController::class, 'masuk'])->middleware('throttle:10,1')->name('login.proses');
Route::post('/logout', [AuthController::class, 'keluar'])->name('logout');

Route::middleware('masuk')->group(function () {
    Route::get('/foto/{nama}', FotoController::class)->where('nama', '[A-Za-z0-9]+\.jpg')->name('foto');

    // Danru / Bagian Umum / Admin
    Route::middleware('izin:pantau')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/notifikasi', [DashboardController::class, 'notifikasi'])->name('notifikasi');
        Route::get('/patroli', [PatroliController::class, 'index'])->name('patroli.index');
    });
    Route::middleware('izin:temuan')->group(function () {
        Route::get('/temuan', [TemuanController::class, 'index'])->name('temuan.index');
        Route::get('/temuan/{id}', [TemuanController::class, 'show'])->whereNumber('id')->name('temuan.show');
        Route::post('/temuan/{id}', [TemuanController::class, 'tindakLanjut'])->whereNumber('id')->name('temuan.tindak');
    });
    Route::middleware('izin:laporan')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/cetak', [LaporanController::class, 'cetak'])->name('laporan.cetak');
    });

    // Admin
    Route::middleware('izin:master')->group(function () {
        Route::get('/titik', [TitikController::class, 'index'])->name('titik.index');
        Route::get('/titik/cetak-qr', [TitikController::class, 'cetakQr'])->name('titik.cetak');
        Route::post('/titik', [TitikController::class, 'simpan'])->name('titik.store');
        Route::put('/titik/{id}', [TitikController::class, 'simpan'])->whereNumber('id')->name('titik.update');
        Route::post('/titik/{id}/qr-baru', [TitikController::class, 'qrBaru'])->whereNumber('id')->name('titik.qr');

        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna', [PenggunaController::class, 'simpan'])->name('pengguna.store');
        Route::put('/pengguna/{id}', [PenggunaController::class, 'simpan'])->whereNumber('id')->name('pengguna.update');

        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [PengaturanController::class, 'simpan'])->name('pengaturan.update');
        Route::post('/pengaturan/reset-demo', [PengaturanController::class, 'resetDemo'])->name('pengaturan.reset');
    });

    // Anggota satpam (tampilan HP)
    Route::middleware('izin:patroli')->prefix('petugas')->name('petugas.')->group(function () {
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
