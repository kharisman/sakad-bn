<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\Pertemuan;
use App\Models\TahunAkademik;
use App\Services\ElearningMeetingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MateriController extends Controller
{
    /**
     * Show materi for a specific kelas (mahasiswa view)
     * Supports historical access for archived semesters
     */
    public function index($kelasId)
    {
        $mahasiswa = Auth::user()->mahasiswa;
        if (! $mahasiswa) {
            abort(403, 'Anda tidak memiliki akses sebagai mahasiswa.');
        }

        // Verify mahasiswa is enrolled in this kelas (from any semester)
        $isEnrolled = $mahasiswa->krs()
            ->where('status', 'approved')
            ->whereNotNull('activated_at')
            ->whereHas('krsDetail', fn ($q) => $q->where('kelas_id', $kelasId))
            ->exists();

        if (! $isEnrolled) {
            abort(403, 'Anda tidak terdaftar di kelas ini.');
        }

        $kelas = Kelas::with('mataKuliah', 'dosen.user', 'tahunAkademik')->findOrFail($kelasId);
        app(ElearningMeetingService::class)->ensureSlots($kelas);

        // Check if this is an archived class
        $tahunAktif = TahunAkademik::active();
        $isArchived = $tahunAktif === null || $kelas->tahun_akademik_id !== $tahunAktif->id;

        // Get all pertemuan for this kelas
        $pertemuanList = Pertemuan::whereHas('jadwalKuliah', fn ($q) => $q->where('kelas_id', $kelasId))
            ->with(['materiList' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('pertemuan_ke')
            ->get();

        $lms = app(\App\Services\LmsGabunganService::class);
        $adaJadwal = $pertemuanList->isNotEmpty();
        if (! $adaJadwal) {
            $pertemuanList = $lms->slotSementara();
        }
        extract($lms->untuk($kelas->mataKuliah, $pertemuanList));

        return view('mahasiswa.materi.index', compact('kelas', 'pertemuanList', 'isArchived', 'adaJadwal', 'materiLengkap', 'lmsPerPertemuan', 'lmsLainnya'));
    }

    /**
     * Download materi file
     */
    public function download($kelasId, Materi $materi)
    {
        $mahasiswa = Auth::user()->mahasiswa;

        // Verify mahasiswa is enrolled in this kelas
        $isEnrolled = $mahasiswa->krs()
            ->where('status', 'approved')
            ->whereNotNull('activated_at')
            ->whereHas('krsDetail', fn ($q) => $q->where('kelas_id', $kelasId))
            ->exists();

        if (! $isEnrolled) {
            abort(403, 'Anda tidak terdaftar di kelas ini.');
        }

        // Verify materi belongs to this kelas
        $pertemuan = $materi->pertemuan;
        if ($pertemuan->jadwalKuliah->kelas_id != $kelasId) {
            abort(403);
        }

        if (! $materi->is_active) {
            abort(403, 'Materi belum aktif.');
        }

        if (! $materi->file_path || ! Storage::exists($materi->file_path)) {
            abort(404, 'File tidak ditemukan');
        }

        return Storage::download($materi->file_path, $materi->file_name);
    }

    public function downloadRps($kelasId)
    {
        $mahasiswa = Auth::user()->mahasiswa;
        $isEnrolled = $mahasiswa?->krs()
            ->where('status', 'approved')
            ->whereNotNull('activated_at')
            ->whereHas('krsDetail', fn ($query) => $query->where('kelas_id', $kelasId))
            ->exists();

        abort_unless($isEnrolled, 403, 'Anda tidak terdaftar di kelas ini.');

        $kelas = Kelas::findOrFail($kelasId);
        abort_unless($kelas->rps_file_path && Storage::exists($kelas->rps_file_path), 404, 'File RPS tidak ditemukan.');

        return Storage::download($kelas->rps_file_path, $kelas->rps_file_name);
    }
}
