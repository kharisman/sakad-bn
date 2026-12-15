<?php

use App\Http\Controllers\Kaprodi\CbtApprovalController;
use App\Http\Controllers\Kaprodi\CbtSettingController;
use App\Http\Controllers\Kaprodi\MonitoringController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:kaprodi'])->prefix('kaprodi')->name('kaprodi.')->group(function () {
    Route::get('/dashboard', [MonitoringController::class, 'dashboard'])->name('dashboard');
    Route::get('/monitoring/mahasiswa', [MonitoringController::class, 'mahasiswa'])->name('monitoring.mahasiswa');
    Route::put('/monitoring/mahasiswa/{mahasiswa}/dosen-pa', [MonitoringController::class, 'updateDosenPa'])->name('monitoring.mahasiswa.dosen-pa');
    Route::get('/monitoring/dosen', [MonitoringController::class, 'dosen'])->name('monitoring.dosen');
    Route::get('/monitoring/kurikulum', [MonitoringController::class, 'kurikulum'])->name('monitoring.kurikulum');
    Route::get('/monitoring/mata-kuliah', [MonitoringController::class, 'mataKuliah'])->name('monitoring.mata-kuliah');
    Route::get('/monitoring/kelas', [MonitoringController::class, 'kelas'])->name('monitoring.kelas');

    Route::get('/cbt-settings', [CbtSettingController::class, 'index'])->name('cbt-settings.index');
    Route::put('/cbt-settings', [CbtSettingController::class, 'update'])->name('cbt-settings.update');
    Route::post('/cbt-questions/{question}/approve', [CbtApprovalController::class, 'approve'])->name('cbt-questions.approve');
    Route::post('/cbt-questions/{question}/reject', [CbtApprovalController::class, 'reject'])->name('cbt-questions.reject');
});
