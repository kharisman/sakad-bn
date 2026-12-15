<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\CbtMinimalSetting;
use App\Models\CbtQuestion;
use App\Models\CbtQuestionAssignment;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CbtQuestionController extends Controller
{
    public function index($kelasId)
    {
        $dosen = Auth::user()->dosen;
        $kelas = $this->authorizedKelas($kelasId, $dosen->id)
            ->load(['mataKuliah.prodi', 'cbtQuestions.options']);

        $komponenLabels = CbtQuestion::KOMPONEN_LABELS;
        $summary = collect($komponenLabels)->map(function ($label, $komponen) use ($kelas) {
            $jumlah = $kelas->cbtQuestions
                ->where('komponen', $komponen)
                ->where('approval_status', CbtQuestion::STATUS_APPROVED)
                ->where('is_active', true)
                ->count();
            $minimal = CbtMinimalSetting::minimalFor($kelas->mataKuliah, $komponen);
            $bobot = CbtMinimalSetting::weightFor($kelas->mataKuliah, $komponen);

            return [
                'komponen' => $komponen,
                'label' => $label,
                'jumlah' => $jumlah,
                'minimal' => $minimal,
                'bobot_cbt' => $bobot['cbt'],
                'bobot_praktik' => $bobot['praktik'],
                'siap' => $minimal === 0 || $jumlah >= $minimal,
            ];
        });

        $questions = $kelas->cbtQuestions
            ->sortBy(fn ($question) => sprintf(
                '%s-%02d-%s',
                $question->komponen,
                $question->nomor_tugas ?? 0,
                optional($question->created_at)->timestamp ? (PHP_INT_MAX - $question->created_at->timestamp) : PHP_INT_MAX
            ))
            ->values();
        $questionsGrouped = $questions->groupBy('komponen');
        $approvedCount = $questions->where('approval_status', CbtQuestion::STATUS_APPROVED)->count();
        $pendingCount = $questions->where('approval_status', CbtQuestion::STATUS_PENDING)->count();
        $targetSoal = CbtQuestion::TARGET_PER_SEMESTER;

        return view('dosen.cbt.index', compact(
            'kelas',
            'questions',
            'questionsGrouped',
            'summary',
            'komponenLabels',
            'approvedCount',
            'pendingCount',
            'targetSoal'
        ));
    }

    public function store(Request $request, $kelasId)
    {
        $dosen = Auth::user()->dosen;
        $kelas = $this->authorizedKelas($kelasId, $dosen->id);

        $validated = $request->validate([
            'komponen' => ['required', Rule::in(array_keys(CbtQuestion::KOMPONEN_LABELS))],
            'nomor_tugas' => 'nullable|required_if:komponen,'.CbtQuestion::KOMPONEN_TUGAS_KELAS.'|integer|min:1|max:16',
            'pertanyaan' => 'required|string',
            'pembahasan' => 'nullable|string',
            'opsi' => 'required|array|min:2',
            'opsi.*' => 'required|string',
            'jawaban_benar' => 'required|integer|min:0',
        ]);

        if (! array_key_exists($validated['jawaban_benar'], $validated['opsi'])) {
            return back()->withErrors(['jawaban_benar' => 'Jawaban benar harus dipilih dari opsi yang tersedia.'])->withInput();
        }

        DB::transaction(function () use ($validated, $kelas, $dosen) {
            $question = CbtQuestion::create([
                'kelas_id' => $kelas->id,
                'dosen_id' => $dosen->id,
                'komponen' => $validated['komponen'],
                'nomor_tugas' => $validated['komponen'] === CbtQuestion::KOMPONEN_TUGAS_KELAS
                    ? (int) $validated['nomor_tugas']
                    : null,
                'pertanyaan' => $validated['pertanyaan'],
                'pembahasan' => $validated['pembahasan'] ?? null,
                'approval_status' => CbtQuestion::STATUS_PENDING,
                'is_active' => false,
            ]);

            foreach (array_values($validated['opsi']) as $index => $jawaban) {
                $question->options()->create([
                    'label' => chr(65 + $index),
                    'jawaban' => $jawaban,
                    'is_correct' => $index === (int) $validated['jawaban_benar'],
                ]);
            }
        });

        return back()->with('success', 'Soal CBT berhasil diajukan dan menunggu persetujuan Kaprodi.');
    }

    public function toggle($kelasId, CbtQuestion $question)
    {
        $kelas = $this->authorizeQuestion($kelasId, $question);
        abort_unless($question->isApproved(), 422, 'Soal harus disetujui Kaprodi sebelum dapat diaktifkan.');

        $question->update(['is_active' => ! $question->is_active]);

        return redirect()
            ->route('dosen.cbt.index', $kelas->id)
            ->with('success', 'Status soal CBT berhasil diubah.');
    }

    public function destroy($kelasId, CbtQuestion $question)
    {
        $kelas = $this->authorizeQuestion($kelasId, $question);
        $question->delete();

        return redirect()
            ->route('dosen.cbt.index', $kelas->id)
            ->with('success', 'Soal CBT berhasil dihapus.');
    }

    private function authorizeQuestion($kelasId, CbtQuestion $question): Kelas
    {
        $dosen = Auth::user()->dosen;
        $kelas = $this->authorizedKelas($kelasId, $dosen->id);

        if ($question->kelas_id !== $kelas->id || $question->dosen_id !== $dosen->id) {
            abort(403);
        }

        return $kelas;
    }

    private function authorizedKelas($kelasId, int $dosenId): Kelas
    {
        $kelas = Kelas::with('mataKuliah')->findOrFail($kelasId);

        $assigned = CbtQuestionAssignment::where('dosen_id', $dosenId)
            ->where('mata_kuliah_id', $kelas->mata_kuliah_id)
            ->where('prodi_id', $kelas->mataKuliah->prodi_id)
            ->where('is_active', true)
            ->exists();

        abort_unless($assigned, 403, 'Anda belum ditunjuk kaprodi untuk menyusun bank soal mata kuliah ini.');

        return $kelas;
    }
}
