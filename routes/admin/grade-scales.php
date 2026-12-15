<?php

use App\Http\Controllers\Admin\GradeScaleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:grade_manager'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/huruf-nilai', [GradeScaleController::class, 'index'])->name('grade-scales.index');
    Route::put('/huruf-nilai', [GradeScaleController::class, 'update'])->name('grade-scales.update');
});
