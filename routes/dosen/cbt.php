<?php

use App\Http\Controllers\Dosen\CbtQuestionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:dosen'])->prefix('dosen')->name('dosen.')->group(function () {
    Route::get('/cbt/{kelas}', [CbtQuestionController::class, 'index'])->name('cbt.index');
    Route::post('/cbt/{kelas}', [CbtQuestionController::class, 'store'])->name('cbt.store');
    Route::post('/cbt/{kelas}/{question}/toggle', [CbtQuestionController::class, 'toggle'])->name('cbt.toggle');
    Route::delete('/cbt/{kelas}/{question}', [CbtQuestionController::class, 'destroy'])->name('cbt.destroy');
});
