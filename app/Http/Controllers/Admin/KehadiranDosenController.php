<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\KehadiranDosen;
use Illuminate\Http\Request;

class KehadiranDosenController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);
        $dosenId = $request->get('dosen_id');

        $query = KehadiranDosen::with(['dosen.user', 'dosen.prodi', 'kelas.mataKuliah', 'pertemuan', 'ruangan'])
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month);

        if ($dosenId) {
            $query->where('dosen_id', $dosenId);
        }

        $kehadiranList = $query->orderBy('tanggal', 'desc')
            ->paginate(50)
            ->withQueryString();

        // Stats
        $statsQuery = KehadiranDosen::whereYear('tanggal', $year)->whereMonth('tanggal', $month);
        if ($dosenId) {
            $statsQuery->where('dosen_id', $dosenId);
        }

        $stats = $statsQuery->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $dosenList = Dosen::with('user')->get();

        // Rekap per dosen
        $rekapQuery = KehadiranDosen::whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month);
        if ($dosenId) {
            $rekapQuery->where('dosen_id', $dosenId);
        }
        $rekapDosen = $rekapQuery->selectRaw('dosen_id, status, COUNT(*) as count')
            ->groupBy('dosen_id', 'status')
            ->get()
            ->groupBy('dosen_id');

        return view('admin.kehadiran-dosen.index', compact('kehadiranList', 'stats', 'dosenList', 'rekapDosen', 'month', 'year', 'dosenId'));
    }

    public function show(Dosen $dosen, Request $request)
    {
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $kehadiranList = KehadiranDosen::where('dosen_id', $dosen->id)
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->with(['kelas.mataKuliah', 'pertemuan', 'ruangan'])
            ->orderBy('tanggal', 'desc')
            ->get();

        $stats = $kehadiranList->groupBy('status')->map->count();

        return view('admin.kehadiran-dosen.show', compact('dosen', 'kehadiranList', 'stats', 'month', 'year'));
    }

    public function approve(KehadiranDosen $kehadiran)
    {
        abort_unless(
            $kehadiran->jam_keluar
            && $kehadiran->kelas_id
            && $kehadiran->pertemuan_ke
            && $kehadiran->ruangan_id
            && $kehadiran->keterangan,
            422,
            'Data mengajar belum lengkap dan belum dapat disetujui.'
        );
        abort_unless($kehadiran->approval_status === KehadiranDosen::APPROVAL_PENDING, 422, 'Data ini sudah diverifikasi.');

        $kehadiran->update([
            'approval_status' => KehadiranDosen::APPROVAL_APPROVED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_note' => null,
            'honor_status' => KehadiranDosen::HONOR_PENDING,
        ]);

        return back()->with('success', 'Absensi mengajar disetujui dan diteruskan ke Admin Keuangan.');
    }

    public function reject(Request $request, KehadiranDosen $kehadiran)
    {
        abort_unless($kehadiran->approval_status === KehadiranDosen::APPROVAL_PENDING, 422, 'Data ini sudah diverifikasi.');
        $validated = $request->validate([
            'approval_note' => 'required|string|max:1000',
        ]);

        $kehadiran->update([
            'approval_status' => KehadiranDosen::APPROVAL_REJECTED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_note' => $validated['approval_note'],
            'honor_status' => KehadiranDosen::HONOR_NOT_FORWARDED,
        ]);

        return back()->with('success', 'Absensi mengajar ditolak.');
    }
}
