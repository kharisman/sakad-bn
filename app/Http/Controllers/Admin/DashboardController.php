<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Prodi;
use App\Models\Mahasiswa;
use App\Models\Dosen;
use App\Models\MataKuliah;
use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\TahunAkademik;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $isSuperAdmin = $user->isSuperAdmin();

        // Basic counts
        $stats = [
            'prodi' => Prodi::count(),
            'mahasiswa' => Mahasiswa::count(),
            'dosen' => Dosen::count(),
            'mata_kuliah' => MataKuliah::count(),
            'kelas' => Kelas::count(),
        ];

        // Grade distribution
        $gradeDistribution = Nilai::query()
            ->selectRaw('nilai_huruf, COUNT(*) as count')
            ->groupBy('nilai_huruf')
            ->pluck('count', 'nilai_huruf')
            ->toArray();

        // Active academic year
        $activeYear = TahunAkademik::where('is_active', true)->first();

        // Per-prodi student count
        $prodiStats = Prodi::withCount('mahasiswa')
            ->orderBy('mahasiswa_count', 'desc')
            ->take(10)
            ->get();

        // Per-prodi dosen count
        $dosenPerProdi = Prodi::withCount('dosen')
            ->orderBy('dosen_count', 'desc')
            ->take(10)
            ->get();

        return view('admin.dashboard.index', compact(
            'stats', 'gradeDistribution', 'activeYear', 
            'prodiStats', 'dosenPerProdi', 'isSuperAdmin'
        ));
    }
}
