<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\RuanganController;

// Ruangan dikelola superadmin & BAAK (BAAK menyusun jadwal kuliah).
Route::middleware(['auth', 'role:academic_admin', 'fakultas.scope'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/ruangan', [RuanganController::class, 'index'])->name('ruangan.index');
    Route::post('/ruangan', [RuanganController::class, 'store'])->name('ruangan.store');
    Route::put('/ruangan/{ruangan}', [RuanganController::class, 'update'])->name('ruangan.update');
    Route::delete('/ruangan/{ruangan}', [RuanganController::class, 'destroy'])->name('ruangan.destroy');
});
