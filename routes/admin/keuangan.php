<?php

use App\Http\Controllers\Admin\HonorMengajarController;
use App\Http\Controllers\Admin\KeuanganController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:keuangan'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan.index');
    Route::post('/keuangan/saldo', [KeuanganController::class, 'storeSaldo'])->name('keuangan.saldo.store');
    Route::post('/keuangan/mahasiswa/{mahasiswa}/biaya-semester', [KeuanganController::class, 'updateBiayaSemester'])->name('keuangan.biaya-semester.update');
    Route::get('/keuangan/pembayaran/{pembayaran}/bukti', [KeuanganController::class, 'showBukti'])->name('keuangan.bukti');
    Route::post('/keuangan/pembayaran/{pembayaran}/approve', [KeuanganController::class, 'approve'])->name('keuangan.approve');
    Route::post('/keuangan/pembayaran/{pembayaran}/reject', [KeuanganController::class, 'reject'])->name('keuangan.reject');
    Route::get('/keuangan/spp-pmb/{pembayaran}/bukti', [KeuanganController::class, 'showBuktiSppPmb'])->name('keuangan.spp-pmb.bukti');
    Route::post('/keuangan/spp-pmb/{pembayaran}/approve', [KeuanganController::class, 'approveSppPmb'])->name('keuangan.spp-pmb.approve');
    Route::post('/keuangan/spp-pmb/{pembayaran}/reject', [KeuanganController::class, 'rejectSppPmb'])->name('keuangan.spp-pmb.reject');
    Route::get('/honor-mengajar', [HonorMengajarController::class, 'index'])->name('honor-mengajar.index');
    Route::post('/honor-mengajar/{kehadiran}/pay', [HonorMengajarController::class, 'pay'])->name('honor-mengajar.pay');
});
