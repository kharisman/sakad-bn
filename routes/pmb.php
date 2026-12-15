<?php

use App\Http\Controllers\Pmb\AuthPmbController;
use App\Http\Controllers\Pmb\BerkasController;
use App\Http\Controllers\Pmb\DashboardPmbController;
use App\Http\Controllers\Pmb\PembayaranController;
use App\Http\Controllers\Pmb\PendaftaranController;
use App\Http\Controllers\Pmb\SppPaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('pmb')->name('pmb.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/register', [AuthPmbController::class, 'showRegister'])->name('register');
        Route::post('/register', [AuthPmbController::class, 'register'])->name('register.post');
        Route::get('/login', [AuthPmbController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthPmbController::class, 'login'])->name('login.post');
    });

    Route::middleware(['auth', 'role:pmb'])->group(function () {
        Route::get('/', [DashboardPmbController::class, 'index'])->name('dashboard');
        Route::post('/logout', [AuthPmbController::class, 'logout'])->name('logout');

        Route::get('/pendaftaran/create', [PendaftaranController::class, 'create'])->name('pendaftaran.create');
        Route::post('/pendaftaran', [PendaftaranController::class, 'store'])->name('pendaftaran.store');

        Route::get('/berkas', [BerkasController::class, 'index'])->name('berkas.index');
        Route::post('/berkas', [BerkasController::class, 'store'])->name('berkas.store');
        Route::delete('/berkas/{berkas}', [BerkasController::class, 'destroy'])->name('berkas.destroy');

        Route::get('/pembayaran', [PembayaranController::class, 'edit'])->name('pembayaran.edit');
        Route::post('/pembayaran', [PembayaranController::class, 'update'])->name('pembayaran.update');
        Route::get('/spp-semester-1', [SppPaymentController::class, 'edit'])->name('spp.edit');
        Route::post('/spp-semester-1', [SppPaymentController::class, 'store'])->name('spp.store');
    });
});
