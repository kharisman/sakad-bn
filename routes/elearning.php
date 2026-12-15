<?php

use App\Http\Controllers\ElearningController;
use Illuminate\Support\Facades\Route;

// LMS terbuka: semua pengguna yang login (kecuali pendaftar PMB) bisa membuka materi.
Route::middleware('auth')->prefix('elearning')->name('elearning.')->group(function () {
    Route::get('/', [ElearningController::class, 'index'])->name('index');
    Route::get('/{mataKuliah}', [ElearningController::class, 'show'])->name('show');
    Route::get('/{mataKuliah}/materi/{konten}/file', [ElearningController::class, 'file'])->name('file');

    Route::middleware('throttle:60,1')->group(function () {
        Route::post('/{mataKuliah}/topik', [ElearningController::class, 'storeTopik'])->name('topik.store');
        Route::put('/{mataKuliah}/topik/{topik}', [ElearningController::class, 'updateTopik'])->name('topik.update');
        Route::delete('/{mataKuliah}/topik/{topik}', [ElearningController::class, 'destroyTopik'])->name('topik.destroy');
        Route::post('/{mataKuliah}/materi', [ElearningController::class, 'storeKonten'])->name('konten.store');
        Route::put('/{mataKuliah}/materi/{konten}', [ElearningController::class, 'updateKonten'])->name('konten.update');
        Route::delete('/{mataKuliah}/materi/{konten}', [ElearningController::class, 'destroyKonten'])->name('konten.destroy');
    });
});
