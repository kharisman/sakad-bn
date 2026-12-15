<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\TahunAkademik;
use Illuminate\Support\Facades\Auth;

class LmsController extends Controller
{
    /**
     * Show LMS dashboard with all kelas for dosen
     */
    public function index()
    {
        $dosen = Auth::user()->dosen;
        if (!$dosen) {
            abort(403, 'Anda tidak memiliki akses sebagai dosen.');
        }

        $activeTA = TahunAkademik::active();

        $assignedMataKuliahIds = $dosen->cbtQuestionAssignments()
            ->where('is_active', true)
            ->pluck('mata_kuliah_id');

        $kelasQuery = Kelas::query()
            ->with(['mataKuliah', 'tugas', 'jadwal.pertemuan.materiList']);

        $kelasQuery->where(function ($q) use ($dosen, $assignedMataKuliahIds) {
            $q->where('dosen_id', $dosen->id)
                ->orWhereIn('mata_kuliah_id', $assignedMataKuliahIds);
        });
        
        if ($activeTA) {
            $kelasQuery->where(function($q) use ($activeTA) {
                $q->where('tahun_akademik_id', $activeTA->id)
                  ->orWhereNull('tahun_akademik_id');
            });
        }

        $kelasList = $kelasQuery->get()
            ->map(function($kelas) use ($dosen, $assignedMataKuliahIds) {
                $kelas->materi_count = $kelas->jadwal?->flatMap(fn($j) => $j->pertemuan)->flatMap(fn($p) => $p->materiList)->count() ?? 0;
                $kelas->tugas_count = $kelas->tugas->count();
                $kelas->can_manage_content = (int) $kelas->dosen_id === (int) $dosen->id;
                $kelas->can_manage_cbt = $assignedMataKuliahIds->contains($kelas->mata_kuliah_id);
                return $kelas;
            });

        return view('dosen.lms.index', compact('kelasList', 'activeTA'));
    }
}
