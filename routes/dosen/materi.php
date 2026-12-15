<?php

use App\Http\Controllers\Dosen\MateriController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:dosen'])->prefix('dosen')->name('dosen.')->group(function () {
    Route::get('/materi/{kelas}', [MateriController::class, 'index'])->name('materi.index');
    Route::post('/materi/{kelas}', [MateriController::class, 'store'])->name('materi.store');
    Route::put('/materi/{kelas}/{materi}', [MateriController::class, 'update'])->name('materi.update');
    Route::patch('/materi/{kelas}/{materi}/toggle-active', [MateriController::class, 'toggleActive'])->name('materi.toggle-active');
    Route::delete('/materi/{kelas}/{materi}', [MateriController::class, 'destroy'])->name('materi.destroy');
    Route::get('/materi/{kelas}/download/{materi}', [MateriController::class, 'download'])->name('materi.download');
    Route::post('/materi/{kelas}/rps', [MateriController::class, 'storeRps'])->name('materi.rps.store');
    Route::get('/materi/{kelas}/rps/download', [MateriController::class, 'downloadRps'])->name('materi.rps.download');
});
