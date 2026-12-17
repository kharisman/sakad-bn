<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\Pertemuan;
use App\Services\ElearningMeetingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MateriController extends Controller
{
    /**
     * Show materi for a specific kelas
     */
    public function index($kelasId)
    {
        $dosen = Auth::user()->dosen;
        if (! $dosen) {
            abort(403, 'Anda tidak memiliki akses sebagai dosen.');
        }

        $kelas = $dosen->kelas()
            ->with(['mataKuliah', 'tahunAkademik', 'jadwal.pertemuan.materiList'])
            ->findOrFail($kelasId);

        app(ElearningMeetingService::class)->ensureSlots($kelas);

        $pertemuanList = Pertemuan::whereHas('jadwalKuliah', fn ($q) => $q->where('kelas_id', $kelasId))
            ->with('materiList')
            ->orderBy('pertemuan_ke')
            ->get();

        $lms = app(\App\Services\LmsGabunganService::class);
        $adaJadwal = $pertemuanList->isNotEmpty();
        if (! $adaJadwal) {
            $pertemuanList = $lms->slotSementara();
        }
        extract($lms->untuk($kelas->mataKuliah, $pertemuanList));

        return view('dosen.materi.index', compact('kelas', 'pertemuanList', 'adaJadwal', 'materiLengkap', 'lmsPerPertemuan', 'lmsLainnya'));
    }

    /**
     * Store new materi
     */
    public function store(Request $request, $kelasId)
    {
        $dosen = Auth::user()->dosen;
        $kelas = $dosen->kelas()->findOrFail($kelasId);

        $validated = $request->validate([
            'pertemuan_id' => 'required|exists:pertemuan,id',
            'judul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'file' => 'nullable|file|max:20480', // 20MB max
            'link_external' => 'nullable|url|max:500',
            'is_active' => 'nullable|boolean',
        ]);

        // Verify pertemuan belongs to this kelas
        $pertemuan = Pertemuan::where('id', $validated['pertemuan_id'])
            ->whereHas('jadwalKuliah', fn ($q) => $q->where('kelas_id', $kelasId))
            ->firstOrFail();

        $materi = new Materi([
            'pertemuan_id' => $pertemuan->id,
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'link_external' => $validated['link_external'] ?? null,
            'urutan' => $pertemuan->materiList()->count() + 1,
            'is_active' => $request->boolean('is_active', true),
        ]);

        // Handle file upload
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filename = time().'_'.$file->getClientOriginalName();
            $path = $file->storeAs("materi/kelas_{$kelasId}", $filename);

            $materi->file_path = $path;
            $materi->file_name = $file->getClientOriginalName();
            $materi->file_size = $file->getSize();
            $materi->file_type = $file->getMimeType();
        }

        $materi->save();

        return back()->with('success', 'Materi berhasil ditambahkan.');
    }

    /**
     * Update materi
     */
    public function update(Request $request, $kelasId, Materi $materi)
    {
        $dosen = Auth::user()->dosen;
        $kelas = $dosen->kelas()->findOrFail($kelasId);

        // Verify materi belongs to this kelas
        $pertemuan = $materi->pertemuan;
        if ($pertemuan->jadwalKuliah->kelas_id != $kelasId) {
            abort(403);
        }

        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'file' => 'nullable|file|max:20480',
            'link_external' => 'nullable|url|max:500',
            'is_active' => 'nullable|boolean',
        ]);

        $materi->judul = $validated['judul'];
        $materi->deskripsi = $validated['deskripsi'] ?? null;
        $materi->link_external = $validated['link_external'] ?? null;
        $materi->is_active = $request->boolean('is_active', $materi->is_active);

        // Handle new file upload
        if ($request->hasFile('file')) {
            // Delete old file
            if ($materi->file_path) {
                Storage::delete($materi->file_path);
            }

            $file = $request->file('file');
            $filename = time().'_'.$file->getClientOriginalName();
            $path = $file->storeAs("materi/kelas_{$kelasId}", $filename);

            $materi->file_path = $path;
            $materi->file_name = $file->getClientOriginalName();
            $materi->file_size = $file->getSize();
            $materi->file_type = $file->getMimeType();
        }

        $materi->save();

        return back()->with('success', 'Materi berhasil diupdate.');
    }

    public function toggleActive($kelasId, Materi $materi)
    {
        $this->authorizeMateriAccess($kelasId, $materi);

        $materi->update(['is_active' => ! $materi->is_active]);

        return back()->with('success', $materi->is_active ? 'Materi berhasil diaktifkan.' : 'Materi berhasil dinonaktifkan.');
    }

    /**
     * Delete materi
     */
    public function destroy($kelasId, Materi $materi)
    {
        $dosen = Auth::user()->dosen;
        $kelas = $dosen->kelas()->findOrFail($kelasId);

        // Verify materi belongs to this kelas
        $pertemuan = $materi->pertemuan;
        if ($pertemuan->jadwalKuliah->kelas_id != $kelasId) {
            abort(403);
        }

        // Delete file if exists
        if ($materi->file_path) {
            Storage::delete($materi->file_path);
        }

        $materi->delete();

        return back()->with('success', 'Materi berhasil dihapus.');
    }

    /**
     * Download materi file
     */
    public function download($kelasId, Materi $materi)
    {
        $dosen = Auth::user()->dosen;
        $kelas = $dosen->kelas()->findOrFail($kelasId);

        // Verify materi belongs to this kelas
        $pertemuan = $materi->pertemuan;
        if ($pertemuan->jadwalKuliah->kelas_id != $kelasId) {
            abort(403);
        }

        if (! $materi->file_path || ! Storage::exists($materi->file_path)) {
            abort(404, 'File tidak ditemukan');
        }

        return Storage::download($materi->file_path, $materi->file_name);
    }

    public function storeRps(Request $request, $kelasId)
    {
        $kelas = Auth::user()->dosen?->kelas()->findOrFail($kelasId);
        $validated = $request->validate([
            'rps_file' => 'required|file|mimes:pdf,doc,docx|max:20480',
        ]);

        if ($kelas->rps_file_path) {
            Storage::delete($kelas->rps_file_path);
        }

        $file = $validated['rps_file'];
        $path = $file->storeAs(
            "rps/kelas_{$kelas->id}",
            time().'_'.$file->getClientOriginalName()
        );

        $kelas->update([
            'rps_file_path' => $path,
            'rps_file_name' => $file->getClientOriginalName(),
            'rps_file_size' => $file->getSize(),
            'rps_file_type' => $file->getMimeType(),
        ]);

        return back()->with('success', 'RPS berhasil diunggah.');
    }

    public function downloadRps($kelasId)
    {
        $kelas = Auth::user()->dosen?->kelas()->findOrFail($kelasId);
        abort_unless($kelas->rps_file_path && Storage::exists($kelas->rps_file_path), 404, 'File RPS tidak ditemukan.');

        return Storage::download($kelas->rps_file_path, $kelas->rps_file_name);
    }

    private function authorizeMateriAccess($kelasId, Materi $materi): void
    {
        $dosen = Auth::user()->dosen;
        $dosen->kelas()->findOrFail($kelasId);

        if ((int) $materi->pertemuan->jadwalKuliah->kelas_id !== (int) $kelasId) {
            abort(403);
        }
    }
}
