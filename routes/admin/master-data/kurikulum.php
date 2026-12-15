<?php

use App\Http\Controllers\Admin\KurikulumController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:academic_manager', 'fakultas.scope'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/kurikulum', [KurikulumController::class, 'index'])->name('kurikulum.index');
    Route::post('/kurikulum', [KurikulumController::class, 'store'])->name('kurikulum.store');
    Route::put('/kurikulum/{kurikulum}', [KurikulumController::class, 'update'])->name('kurikulum.update');
    Route::delete('/kurikulum/{kurikulum}', [KurikulumController::class, 'destroy'])->name('kurikulum.destroy');
});
