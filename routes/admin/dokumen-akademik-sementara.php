<?php

use App\Http\Controllers\Admin\DokumenAkademikSementaraController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:temporary_document_manager'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dokumen-sementara', [DokumenAkademikSementaraController::class, 'index'])->name('dokumen-sementara.index');
    Route::get('/dokumen-sementara/create', [DokumenAkademikSementaraController::class, 'create'])->name('dokumen-sementara.create');
    Route::post('/dokumen-sementara', [DokumenAkademikSementaraController::class, 'store'])->name('dokumen-sementara.store');
    Route::get('/dokumen-sementara/{dokumenAkademikSementara}/edit', [DokumenAkademikSementaraController::class, 'edit'])->name('dokumen-sementara.edit');
    Route::put('/dokumen-sementara/{dokumenAkademikSementara}', [DokumenAkademikSementaraController::class, 'update'])->name('dokumen-sementara.update');
    Route::delete('/dokumen-sementara/{dokumenAkademikSementara}', [DokumenAkademikSementaraController::class, 'destroy'])->name('dokumen-sementara.destroy');
    Route::patch('/dokumen-sementara/{dokumenAkademikSementara}/status', [DokumenAkademikSementaraController::class, 'updateStatus'])->name('dokumen-sementara.status');
    Route::get('/dokumen-sementara/{dokumenAkademikSementara}/cetak', [DokumenAkademikSementaraController::class, 'print'])->name('dokumen-sementara.print');
});
