<?php

use App\Http\Controllers\Mahasiswa\CbtExamController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:mahasiswa'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('/cbt/{kelas}', [CbtExamController::class, 'index'])->name('cbt.index');
    Route::post('/cbt/{kelas}/{komponen}/start', [CbtExamController::class, 'start'])->name('cbt.start');
    Route::get('/cbt-attempts/{attempt}', [CbtExamController::class, 'show'])->name('cbt.show');
    Route::post('/cbt-attempts/{attempt}/submit', [CbtExamController::class, 'submit'])->name('cbt.submit');
});
