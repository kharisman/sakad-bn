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
        $kelasMengulang = $krs->status === 'draft' ? $this->krsService->getKelasMengulang($krs) : collect();
        $maxSks = $this->krsService->getMaxSksForMahasiswa($mahasiswa);

        return view('mahasiswa.krs.index', compact('krs', 'mahasiswa', 'saldoMencukupi', 'semesterBerjalan', 'autoSync', 'kelasMengulang', 'maxSks'));
    }

    /** Tambah mata kuliah mengulang (mata kuliah semester wajib tetap otomatis). */
    public function store(Request $request)
    {
        $request->validate(['kelas_id' => 'required|integer']);
        $krs = $this->krsService->getActiveKrsOrNew(Auth::user()->mahasiswa);

        try {
            $this->krsService->tambahMengulang($krs, (int) $request->kelas_id);
            return redirect()->route('mahasiswa.krs.index')->with('success', 'Mata kuliah mengulang ditambahkan ke KRS.');
        } catch (\Exception $e) {
            return redirect()->route('mahasiswa.krs.index')->with('error', $e->getMessage());
        }
    }

    /** Batalkan mata kuliah mengulang; mata kuliah semester wajib tidak bisa dibatalkan. */
    public function destroy($detailId)
    {
        $krs = $this->krsService->getActiveKrsOrNew(Auth::user()->mahasiswa);

        try {
            $this->krsService->hapusMengulang($krs, (int) $detailId);
            return redirect()->route('mahasiswa.krs.index')->with('success', 'Mata kuliah mengulang dibatalkan.');
        } catch (\Exception $e) {
            return redirect()->route('mahasiswa.krs.index')->with('error', 'Mata kuliah semester wajib tidak bisa dibatalkan.');
        }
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
