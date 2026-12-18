<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\VikorController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/', [VikorController::class, 'index'])->name('vikor.index');

    Route::post('/kriteria', [VikorController::class, 'storeKriteria'])->name('kriteria.store');
    Route::put('/kriteria/{kriteria}', [VikorController::class, 'updateKriteria'])->name('kriteria.update');
    Route::delete('/kriteria/{kriteria}', [VikorController::class, 'destroyKriteria'])->name('kriteria.destroy');

    Route::post('/alternatif', [VikorController::class, 'storeAlternatif'])->name('alternatif.store');
    Route::put('/alternatif/{alternatif}', [VikorController::class, 'updateAlternatif'])->name('alternatif.update');
    Route::delete('/alternatif/{alternatif}', [VikorController::class, 'destroyAlternatif'])->name('alternatif.destroy');

    Route::post('/penilaian', [VikorController::class, 'storePenilaian'])->name('penilaian.store');
    Route::get('/export/csv', [VikorController::class, 'exportCsv'])->name('vikor.export.csv');

    Route::post('/penyaluran', [VikorController::class, 'storePenyaluran'])->name('penyaluran.store');
Route::patch('/penyaluran/{penyaluran}/salurkan', [VikorController::class, 'markDisalurkan'])->name('penyaluran.salurkan');

Route::get('/', [VikorController::class, 'publicIndex'])->name('vikor.public');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [VikorController::class, 'index'])->name('vikor.index');
    Route::post('/kriteria', [VikorController::class, 'storeKriteria'])->name('kriteria.store');
    Route::put('/kriteria/{kriteria}', [VikorController::class, 'updateKriteria'])->name('kriteria.update');
    Route::delete('/kriteria/{kriteria}', [VikorController::class, 'destroyKriteria'])->name('kriteria.destroy');
    Route::post('/alternatif', [VikorController::class, 'storeAlternatif'])->name('alternatif.store');
    Route::put('/alternatif/{alternatif}', [VikorController::class, 'updateAlternatif'])->name('alternatif.update');
    Route::delete('/alternatif/{alternatif}', [VikorController::class, 'destroyAlternatif'])->name('alternatif.destroy');
    Route::post('/penilaian', [VikorController::class, 'storePenilaian'])->name('penilaian.store');
    Route::post('/penyaluran', [VikorController::class, 'storePenyaluran'])->name('penyaluran.store');
    Route::patch('/penyaluran/{penyaluran}/salurkan', [VikorController::class, 'markDisalurkan'])->name('penyaluran.salurkan');
    Route::get('/export/csv', [VikorController::class, 'exportCsv'])->name('vikor.export.csv');
});
});