<?php

use App\Http\Controllers\Admin\KelasController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:baak', 'fakultas.scope'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/kelas', [KelasController::class, 'index'])->name('kelas.index');
    Route::post('/kelas', [KelasController::class, 'store'])->name('kelas.store');
    Route::put('/kelas/{kelas}', [KelasController::class, 'update'])->name('kelas.update');
    Route::delete('/kelas/{kelas}', [KelasController::class, 'destroy'])->name('kelas.destroy');
});
