<?php

use App\Http\Controllers\Admin\Pmb\AdminPmbController;
use App\Http\Controllers\Admin\Pmb\GelombangController;
use Illuminate\Support\Facades\Route;

// Lihat saja: superadmin, admin, BAAK.
Route::middleware(['auth', 'role:pmb_viewer', 'fakultas.scope'])
    ->prefix('admin/pmb')
    ->name('admin.pmb.')
    ->group(function () {
        Route::get('/', [AdminPmbController::class, 'index'])->name('index');
        Route::get('/gelombang', [GelombangController::class, 'index'])->name('gelombang.index');
        Route::get('/berkas/{berkas}/file', [AdminPmbController::class, 'showBerkas'])->name('berkas.file');
        Route::get('/pembayaran/{pembayaran}/bukti', [AdminPmbController::class, 'showBuktiPembayaran'])->name('pembayaran.bukti');
        Route::get('/{pendaftar}', [AdminPmbController::class, 'show'])->name('show');
    });

// Ubah data: superadmin & admin saja.
Route::middleware(['auth', 'role:admin', 'fakultas.scope'])
    ->prefix('admin/pmb')
    ->name('admin.pmb.')
    ->group(function () {
        Route::post('/gelombang', [GelombangController::class, 'store'])->name('gelombang.store');
        Route::put('/gelombang/{gelombang}', [GelombangController::class, 'update'])->name('gelombang.update');
        Route::delete('/gelombang/{gelombang}', [GelombangController::class, 'destroy'])->name('gelombang.destroy');
        Route::patch('/berkas/{berkas}', [AdminPmbController::class, 'updateBerkas'])->name('berkas.update');
        Route::patch('/pembayaran/{pembayaran}', [AdminPmbController::class, 'updatePembayaran'])->name('pembayaran.update');
        Route::patch('/{pendaftar}/status', [AdminPmbController::class, 'updateStatus'])->name('status.update');
        Route::post('/{pendaftar}/seleksi', [AdminPmbController::class, 'storeSeleksi'])->name('seleksi.store');
    });
