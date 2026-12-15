<?php

use App\Http\Controllers\Admin\RekapKhsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:academic_admin', 'fakultas.scope'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/rekap-khs', [RekapKhsController::class, 'index'])->name('rekap-khs.index');
});
