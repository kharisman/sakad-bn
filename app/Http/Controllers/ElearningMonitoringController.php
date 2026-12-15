<?php

namespace App\Http\Controllers;

use App\Models\CbtQuestion;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\Pertemuan;
use App\Services\ElearningMeetingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ElearningMonitoringController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->scopedKelasQuery()
            ->with(['mataKuliah.prodi', 'dosen.user', 'tahunAkademik', 'jadwal.pertemuan.materiList'])
            ->withCount('cbtQuestions');

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('nama_kelas', 'like', "%{$search}%")
                    ->orWhereHas('mataKuliah', fn ($mataKuliah) => $mataKuliah
                        ->where('kode_mk', 'like', "%{$search}%")
                        ->orWhere('nama_mk', 'like', "%{$search}%"))
                    ->orWhereHas('dosen.user', fn ($user) => $user->where('name', 'like', "%{$search}%"));
            });
        }

        $kelas = $query
            ->orderByDesc('tahun_akademik_id')
            ->orderBy('nama_kelas')
            ->paginate(config('siakad.pagination', 15))
            ->withQueryString();

        $kelas->getCollection()->each(function (Kelas $item) {
            $item->materi_count = $item->jadwal
                ->flatMap(fn ($jadwal) => $jadwal->pertemuan)
                ->flatMap(fn ($pertemuan) => $pertemuan->materiList)
                ->count();
        });

        return view('elearning-monitoring.index', compact('kelas'));
    }

    public function materi(Kelas $kelas)
    {
        $kelas = $this->authorizedKelas($kelas)
            ->load(['mataKuliah.prodi', 'dosen.user', 'tahunAkademik']);
        app(ElearningMeetingService::class)->ensureSlots($kelas);

        $pertemuanList = Pertemuan::whereHas(
            'jadwalKuliah',
            fn ($query) => $query->where('kelas_id', $kelas->id)
        )
            ->with('materiList')
            ->orderBy('pertemuan_ke')
            ->get();

        return view('elearning-monitoring.materi', compact('kelas', 'pertemuanList'));
    }

    public function soal(Kelas $kelas)
    {
        $kelas = $this->authorizedKelas($kelas)
            ->load(['mataKuliah.prodi', 'dosen.user', 'cbtQuestions.options', 'cbtQuestions.dosen.user']);

        $questionsGrouped = $kelas->cbtQuestions
            ->sortBy(fn ($question) => sprintf(
                '%s-%02d-%010d',
                $question->komponen,
                $question->nomor_tugas ?? 0,
                $question->id
            ))
            ->groupBy('komponen');
        $komponenLabels = CbtQuestion::KOMPONEN_LABELS;
        $approvedCount = $kelas->cbtQuestions
            ->where('approval_status', CbtQuestion::STATUS_APPROVED)
            ->count();
        $pendingCount = $kelas->cbtQuestions
            ->where('approval_status', CbtQuestion::STATUS_PENDING)
            ->count();
        $targetSoal = CbtQuestion::TARGET_PER_SEMESTER;

        return view('elearning-monitoring.soal', compact(
            'kelas',
            'questionsGrouped',
            'komponenLabels',
            'approvedCount',
            'pendingCount',
            'targetSoal'
        ));
    }

    public function downloadMateri(Kelas $kelas, Materi $materi)
    {
        $this->authorizedKelas($kelas);

        abort_unless(
            (int) $materi->pertemuan?->jadwalKuliah?->kelas_id === (int) $kelas->id,
            403
        );
        abort_unless($materi->file_path && Storage::exists($materi->file_path), 404, 'File tidak ditemukan.');

        return Storage::download($materi->file_path, $materi->file_name);
    }

    public function downloadRps(Kelas $kelas)
    {
        $kelas = $this->authorizedKelas($kelas);
        abort_unless($kelas->rps_file_path && Storage::exists($kelas->rps_file_path), 404, 'File RPS tidak ditemukan.');

        return Storage::download($kelas->rps_file_path, $kelas->rps_file_name);
    }

    private function scopedKelasQuery()
    {
        $user = auth()->user();

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return Kelas::query();
        }

        if ($user->role === 'kaprodi') {
            $prodiId = $user->dosen?->prodi_id;
            abort_unless($prodiId, 403, 'Akun kaprodi belum terhubung dengan program studi.');

            return Kelas::whereHas('mataKuliah', fn ($query) => $query->where('prodi_id', $prodiId));
        }

        abort(403, 'Anda tidak memiliki akses ke halaman ini.');
    }

    private function authorizedKelas(Kelas $kelas): Kelas
    {
        $allowed = $this->scopedKelasQuery()->whereKey($kelas->id)->exists();
        abort_unless($allowed, 403, 'Anda tidak memiliki akses ke E-Learning kelas ini.');

        return $kelas;
    }
}
