<?php

use App\Http\Controllers\ElearningMonitoringController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:elearning_observer'])
    ->prefix('monitoring-elearning')
    ->name('elearning-monitoring.')
    ->group(function () {
        Route::get('/', [ElearningMonitoringController::class, 'index'])->name('index');
        Route::get('/kelas/{kelas}/materi', [ElearningMonitoringController::class, 'materi'])->name('materi');
        Route::get('/kelas/{kelas}/materi/{materi}/download', [ElearningMonitoringController::class, 'downloadMateri'])->name('materi.download');
        Route::get('/kelas/{kelas}/rps/download', [ElearningMonitoringController::class, 'downloadRps'])->name('rps.download');
        Route::get('/kelas/{kelas}/soal', [ElearningMonitoringController::class, 'soal'])->name('soal');
    });
