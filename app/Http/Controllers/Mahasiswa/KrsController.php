<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\KrsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KrsController extends Controller
{
    protected $krsService;

    public function __construct(KrsService $krsService)
    {
        $this->krsService = $krsService;
    }

    public function index()
    {
        $mahasiswa = Auth::user()->mahasiswa;
        if (!$mahasiswa) abort(403, 'Unauthorized');

        $krs = $this->krsService->getActiveKrsOrNew($mahasiswa);
        $autoSync = $this->krsService->syncAutomaticKrsDetails($krs);
        $semesterBerjalan = $this->krsService->getSemesterBerjalan($mahasiswa, $krs->tahunAkademik);

        $krs->load([
            'tahunAkademik',
            'krsDetail.kelas.mataKuliah',
            'krsDetail.kelas.dosen.user',
        ]);

        $saldoMencukupi = $mahasiswa->hasSaldoMinimum();

        return view('mahasiswa.krs.index', compact('krs', 'mahasiswa', 'saldoMencukupi', 'semesterBerjalan', 'autoSync'));
    }

    public function store(Request $request)
    {
        return redirect()->route('mahasiswa.krs.index')
            ->with('error', 'KRS disusun otomatis berdasarkan semester dan program studi. Mahasiswa tidak perlu memilih kelas manual.');
    }

    public function destroy($detailId)
    {
        return redirect()->route('mahasiswa.krs.index')
            ->with('error', 'KRS disusun otomatis berdasarkan semester dan program studi. Mata kuliah tidak dapat dibatalkan manual.');
    }

    public function submit()
    {
        $mahasiswa = Auth::user()->mahasiswa;
        $krs = $this->krsService->getActiveKrsOrNew($mahasiswa);

        try {
            $this->krsService->submitKrs($krs);
            return redirect()->back()->with('success', 'KRS berhasil diajukan');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function revise()
    {
        $mahasiswa = Auth::user()->mahasiswa;
        $krs = $this->krsService->getActiveKrsOrNew($mahasiswa);

        if ($krs->status !== 'rejected') {
            return redirect()->back()->with('error', 'Hanya KRS yang ditolak yang dapat direvisi');
        }

        $krs->update(['status' => 'draft', 'catatan' => null]);
        return redirect()->back()->with('success', 'KRS berhasil direset ke draft. Silakan edit dan ajukan kembali.');
    }

    public function activate()
    {
        $mahasiswa = Auth::user()->mahasiswa;
        $krs = $this->krsService->getActiveKrsOrNew($mahasiswa);

        try {
            $this->krsService->activateKrs($krs);
            return redirect()->back()->with('success', 'KRS berhasil diaktivasi. Saldo semester telah dipotong.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
