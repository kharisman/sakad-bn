<?php

use App\Http\Controllers\Admin\FeederMappingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:academic_admin', 'fakultas.scope'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/feeder', [FeederMappingController::class, 'index'])->name('feeder.index');
    Route::put('/feeder', [FeederMappingController::class, 'update'])->name('feeder.update');
    Route::get('/feeder/export', [FeederMappingController::class, 'export'])->name('feeder.export');
});
