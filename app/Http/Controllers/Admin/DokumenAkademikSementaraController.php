<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DokumenAkademikSementara;
use App\Models\GradeScale;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DokumenAkademikSementaraController extends Controller
{
    public function index(Request $request): View
    {
        $documents = DokumenAkademikSementara::query()
            ->with(['mahasiswa.user', 'mahasiswa.prodi', 'pembuat'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = trim((string) $request->q);
                $query->where(function ($query) use ($term) {
                    $query->where('nomor_dokumen', 'like', "%{$term}%")
                        ->orWhereHas('mahasiswa', fn ($q) => $q
                            ->where('nim', 'like', "%{$term}%")
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")));
                });
            })
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis', $request->jenis))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = DokumenAkademikSementara::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.dokumen-sementara.index', compact('documents', 'counts'));
    }

    public function create(Request $request): View
    {
        $students = $this->students();
        $document = new DokumenAkademikSementara([
            'jenis' => $request->input('jenis', DokumenAkademikSementara::JENIS_TRANSKRIP),
            'tanggal_terbit' => now(),
        ]);

        return view('admin.dokumen-sementara.form', compact('document', 'students'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateDocument($request);
        $student = Mahasiswa::findOrFail($data['mahasiswa_id']);

        $document = DokumenAkademikSementara::create([
            ...$data,
            'created_by' => $request->user()->id,
            'status' => 'draft',
            'snapshot_nilai' => $this->gradeSnapshot($student),
        ]);

        return redirect()->route('admin.dokumen-sementara.index')
            ->with('success', "Dokumen {$document->nomor_dokumen} berhasil dibuat sebagai draft.");
    }

    public function edit(DokumenAkademikSementara $dokumenAkademikSementara): View
    {
        abort_unless($dokumenAkademikSementara->isDraft(), 422, 'Hanya dokumen draft yang dapat diubah.');
        $students = $this->students();
        $document = $dokumenAkademikSementara;

        return view('admin.dokumen-sementara.form', compact('document', 'students'));
    }

    public function update(Request $request, DokumenAkademikSementara $dokumenAkademikSementara): RedirectResponse
    {
        abort_unless($dokumenAkademikSementara->isDraft(), 422, 'Hanya dokumen draft yang dapat diubah.');
        $data = $this->validateDocument($request, $dokumenAkademikSementara);
        $student = Mahasiswa::findOrFail($data['mahasiswa_id']);

        $dokumenAkademikSementara->update([
            ...$data,
            'snapshot_nilai' => $this->gradeSnapshot($student),
        ]);

        return redirect()->route('admin.dokumen-sementara.index')->with('success', 'Draft dokumen berhasil diperbarui.');
    }

    public function updateStatus(Request $request, DokumenAkademikSementara $dokumenAkademikSementara): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['terbit', 'dibatalkan'])]]);

        if ($data['status'] === 'terbit') {
            if (! $dokumenAkademikSementara->isDraft()) {
                throw ValidationException::withMessages(['status' => 'Hanya dokumen draft yang dapat diterbitkan.']);
            }

            $dokumenAkademikSementara->update([
                'status' => 'terbit',
                'tanggal_terbit' => $dokumenAkademikSementara->tanggal_terbit ?? today(),
                'diterbitkan_at' => now(),
                'dibatalkan_at' => null,
            ]);

            return back()->with('success', 'Dokumen berhasil diterbitkan.');
        }

        if ($dokumenAkademikSementara->status !== 'terbit') {
            throw ValidationException::withMessages(['status' => 'Hanya dokumen terbit yang dapat dibatalkan.']);
        }

        $dokumenAkademikSementara->update(['status' => 'dibatalkan', 'dibatalkan_at' => now()]);

        return back()->with('success', 'Dokumen berhasil dibatalkan dan tidak berlaku lagi.');
    }

    public function destroy(DokumenAkademikSementara $dokumenAkademikSementara): RedirectResponse
    {
        if (! $dokumenAkademikSementara->isDraft()) {
            throw ValidationException::withMessages(['document' => 'Dokumen yang pernah diterbitkan tidak dapat dihapus. Batalkan dokumen untuk menjaga riwayat.']);
        }

        $dokumenAkademikSementara->delete();

        return back()->with('success', 'Draft dokumen berhasil dihapus.');
    }

    public function print(DokumenAkademikSementara $dokumenAkademikSementara): View
    {
        $dokumenAkademikSementara->load(['mahasiswa.user', 'mahasiswa.prodi', 'pembuat']);

        return view('admin.dokumen-sementara.print', ['document' => $dokumenAkademikSementara]);
    }

    private function validateDocument(Request $request, ?DokumenAkademikSementara $document = null): array
    {
        return $request->validate([
            'mahasiswa_id' => ['required', 'exists:mahasiswa,id'],
            'jenis' => ['required', Rule::in([
                DokumenAkademikSementara::JENIS_TRANSKRIP,
                DokumenAkademikSementara::JENIS_IJAZAH,
            ])],
            'nomor_dokumen' => ['required', 'string', 'max:100', Rule::unique('dokumen_akademik_sementara')->ignore($document?->id)],
            'tanggal_terbit' => ['nullable', 'date'],
            'tanggal_lulus' => ['nullable', 'date'],
            'nomor_sk_yudisium' => ['nullable', 'string', 'max:150'],
            'gelar' => ['nullable', 'string', 'max:100'],
            'judul_tugas_akhir' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function students()
    {
        return Mahasiswa::with(['user', 'prodi'])
            ->whereHas('user')
            ->orderBy('nim')
            ->get();
    }

    private function gradeSnapshot(Mahasiswa $student): array
    {
        $grades = Nilai::where('mahasiswa_id', $student->id)
            ->with('kelas.mataKuliah')
            ->get()
            ->filter(fn (Nilai $grade) => $grade->kelas?->mataKuliah)
            ->sortBy(fn (Nilai $grade) => $grade->kelas->mataKuliah->kode_mk)
            ->values();

        $totalSks = 0;
        $totalQuality = 0;
        $courses = $grades->map(function (Nilai $grade) use (&$totalSks, &$totalQuality) {
            $course = $grade->kelas->mataKuliah;
            $weight = GradeScale::weightFor((string) $grade->nilai_huruf);
            $totalSks += $course->sks;
            $totalQuality += $course->sks * $weight;

            return [
                'kode' => $course->kode_mk,
                'nama' => $course->nama_mk,
                'sks' => $course->sks,
                'nilai_angka' => $grade->nilai_angka,
                'nilai_huruf' => $grade->nilai_huruf,
                'bobot' => $weight,
            ];
        })->all();

        return [
            'courses' => $courses,
            'total_sks' => $totalSks,
            'ipk' => $totalSks > 0 ? round($totalQuality / $totalSks, 2) : 0,
            'captured_at' => now()->toIso8601String(),
        ];
    }
}
