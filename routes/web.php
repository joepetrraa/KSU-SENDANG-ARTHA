<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PinjamanController;
use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AnggotaRegisterController;
use App\Http\Controllers\AnggotaDashboardController;
use App\Http\Controllers\AdminRegisterController;

/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

Route::get('/masuk', [AuthController::class, 'formMasuk'])
    ->name('login');

Route::post('/masuk', [AuthController::class, 'masuk'])
    ->name('masuk');

/*
|--------------------------------------------------------------------------
| SETUP ADMIN
|--------------------------------------------------------------------------
*/

Route::get('/setup-admin', [AuthController::class, 'formSetupAdmin'])
    ->name('admin.setup');

Route::post('/setup-admin', [AuthController::class, 'simpanSetupAdmin'])
    ->name('admin.setup.store');

/*
|--------------------------------------------------------------------------
| REGISTRASI
|--------------------------------------------------------------------------
*/

Route::get('/daftar-admin', [AdminRegisterController::class, 'create'])
    ->name('admin.register');

Route::post('/daftar-admin', [AdminRegisterController::class, 'store'])
    ->name('admin.register.store');

Route::get('/daftar-anggota', [AnggotaRegisterController::class, 'create'])
    ->name('anggota.register');

Route::post('/daftar-anggota', [AnggotaRegisterController::class, 'store'])
    ->name('anggota.register.store');

/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    // Logout
    Route::post('/keluar', [AuthController::class, 'keluar'])
        ->name('keluar');

    // Dashboard Admin
    Route::get('/', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/anggota', [DashboardController::class, 'anggota'])
        ->name('anggota');

    // Tambah Anggota Baru
    Route::get('/anggota/tambah', [AnggotaController::class, 'create'])
        ->name('anggota.create');

    Route::post('/anggota', [AnggotaController::class, 'store'])
        ->name('anggota.store');

    Route::get('/prediksi', [DashboardController::class, 'prediksi'])
        ->name('prediksi');

    Route::get('/prioritas', [DashboardController::class, 'prioritas'])
        ->name('prioritas');

    // Dashboard Anggota
    Route::get('/anggota/dashboard', [AnggotaDashboardController::class, 'index'])
        ->name('anggota.dashboard');

    // Anggota mengajukan pinjaman
    Route::post('/anggota/pinjaman', [PinjamanController::class, 'ajukanAnggota'])
        ->name('anggota.pinjaman.store');

    // Manajemen Pinjaman Admin
    Route::get('/pinjaman', [PinjamanController::class, 'index'])
        ->name('pinjaman.index');

    Route::post('/pinjaman', [PinjamanController::class, 'store'])
        ->name('pinjaman.store');

    Route::post('/pinjaman/{id}/setujui', [PinjamanController::class, 'setujui'])
        ->name('pinjaman.setujui');

    Route::post('/pinjaman/{id}/tolak', [PinjamanController::class, 'tolak'])
        ->name('pinjaman.tolak');
});
