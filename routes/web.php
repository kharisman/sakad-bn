<?php

use App\Http\Controllers\AcademicDataController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Redirect root to login page
Route::get('/', fn () => redirect()->route('login'));

// Render the main dashboard at this URL for admin roles.
Route::get('/dashboard', function (Request $request) {
    $role = $request->user()->effectiveRole();

    if (in_array($role, ['superadmin', 'baak', 'admin'], true)) {
        return app(AdminDashboardController::class)->index($request);
    }

    $routes = [
        'admin_keuangan' => 'admin.keuangan.index',
        'kaprodi' => 'kaprodi.dashboard',
        'dosen' => 'dosen.dashboard',
        'mahasiswa' => 'mahasiswa.dashboard',
        'pmb' => 'pmb.dashboard',
    ];

    $route = $routes[$role] ?? null;

    abort_unless($route, 403, 'Role akun tidak memiliki dashboard yang valid.');

    return redirect()->route($route);
})->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/auth.php';
require __DIR__.'/health.php';
require __DIR__.'/notification.php';
require __DIR__.'/profile.php';
require __DIR__.'/pmb.php';

Route::middleware(['auth', 'role:academic_observer'])
    ->get('/data-akademik', [AcademicDataController::class, 'index'])
    ->name('academic-data.index');
require __DIR__.'/admin/index.php';
require __DIR__.'/dosen/index.php';
require __DIR__.'/kaprodi.php';
require __DIR__.'/mahasiswa/index.php';
require __DIR__.'/elearning-monitoring.php';
require __DIR__.'/elearning.php';
