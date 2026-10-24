<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PinjamanController;
use Illuminate\Support\Facades\Route;

Route::get('/masuk', [AuthController::class, 'formMasuk'])->name('login');
Route::post('/masuk', [AuthController::class, 'masuk'])->name('masuk');

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('keluar');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/anggota', [DashboardController::class, 'anggota'])->name('anggota');
    Route::get('/prediksi', [DashboardController::class, 'prediksi'])->name('prediksi');
    Route::get('/prioritas', [DashboardController::class, 'prioritas'])->name('prioritas');

    Route::get('/pinjaman', [PinjamanController::class, 'index'])->name('pinjaman.index');
    Route::post('/pinjaman', [PinjamanController::class, 'store'])->name('pinjaman.store');
});
