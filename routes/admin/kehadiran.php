<?php

use App\Http\Controllers\Admin\KehadiranDosenController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:academic_admin', 'fakultas.scope'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/kehadiran-dosen', [KehadiranDosenController::class, 'index'])->name('kehadiran-dosen.index');
    Route::get('/kehadiran-dosen/{dosen}', [KehadiranDosenController::class, 'show'])->name('kehadiran-dosen.show');
});

Route::middleware(['auth', 'role:baak'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/kehadiran-dosen/{kehadiran}/approve', [KehadiranDosenController::class, 'approve'])->name('kehadiran-dosen.approve');
    Route::post('/kehadiran-dosen/{kehadiran}/reject', [KehadiranDosenController::class, 'reject'])->name('kehadiran-dosen.reject');
});
