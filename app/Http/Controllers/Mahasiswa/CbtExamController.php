<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\CbtAttempt;
use App\Models\CbtMinimalSetting;
use App\Models\CbtOption;
use App\Models\CbtQuestion;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CbtExamController extends Controller
{
    public function index(Kelas $kelas)
    {
        $mahasiswa = $this->authorizedMahasiswa($kelas);
        $kelas->load('mataKuliah.prodi', 'tahunAkademik');
        $attempts = CbtAttempt::where('mahasiswa_id', $mahasiswa->id)
            ->where('kelas_id', $kelas->id)
            ->get()
            ->keyBy('komponen');

        $components = collect(CbtQuestion::KOMPONEN_LABELS)->map(function ($label, $komponen) use ($kelas, $attempts) {
            $minimal = CbtMinimalSetting::minimalFor($kelas->mataKuliah, $komponen);
            $available = $this->questionBankQuery($kelas, $komponen)->count();

            return [
                'komponen' => $komponen,
                'label' => $label,
                'minimal' => $minimal,
                'available' => $available,
                'ready' => $minimal > 0 && $available >= $minimal,
                'attempt' => $attempts->get($komponen),
            ];
        });

        return view('mahasiswa.cbt.index', compact('kelas', 'components'));
    }

    public function start(Kelas $kelas, string $komponen)
    {
        $mahasiswa = $this->authorizedMahasiswa($kelas);
        abort_unless(array_key_exists($komponen, CbtQuestion::KOMPONEN_LABELS), 404);
        $kelas->load('mataKuliah');
        $minimal = CbtMinimalSetting::minimalFor($kelas->mataKuliah, $komponen);

        if ($minimal < 1) {
            throw ValidationException::withMessages(['cbt' => 'Jumlah minimal soal belum ditetapkan oleh Kaprodi.']);
        }

        $attempt = CbtAttempt::where([
            'mahasiswa_id' => $mahasiswa->id,
            'kelas_id' => $kelas->id,
            'komponen' => $komponen,
        ])->first();

        if (! $attempt) {
            $questionIds = $this->questionBankQuery($kelas, $komponen)
                ->inRandomOrder()
                ->limit($minimal)
                ->pluck('id');

            if ($questionIds->count() < $minimal) {
                throw ValidationException::withMessages([
                    'cbt' => "Bank soal belum mencukupi. Dibutuhkan {$minimal} soal, tersedia {$questionIds->count()}.",
                ]);
            }

            $attempt = DB::transaction(function () use ($mahasiswa, $kelas, $komponen, $minimal, $questionIds) {
                $attempt = CbtAttempt::create([
                    'mahasiswa_id' => $mahasiswa->id,
                    'kelas_id' => $kelas->id,
                    'komponen' => $komponen,
                    'jumlah_soal' => $minimal,
                    'status' => CbtAttempt::STATUS_IN_PROGRESS,
                    'started_at' => now(),
                ]);

                foreach ($questionIds as $index => $questionId) {
                    $attempt->questions()->create([
                        'cbt_question_id' => $questionId,
                        'position' => $index + 1,
                    ]);
                }

                return $attempt;
            });
        }

        return redirect()->route('mahasiswa.cbt.show', $attempt);
    }

    public function show(CbtAttempt $attempt)
    {
        $this->authorizedAttempt($attempt);
        $attempt->load(['kelas.mataKuliah', 'questions.question.options']);

        return view('mahasiswa.cbt.show', compact('attempt'));
    }

    public function submit(Request $request, CbtAttempt $attempt)
    {
        $this->authorizedAttempt($attempt);
        abort_if($attempt->status === CbtAttempt::STATUS_SUBMITTED, 422, 'Ujian ini sudah dikumpulkan.');
        $attempt->load('questions.question.options');

        $validated = $request->validate([
            'answers' => 'required|array',
            'answers.*' => ['required', 'integer', Rule::exists('cbt_options', 'id')],
        ]);

        DB::transaction(function () use ($attempt, $validated) {
            $correct = 0;

            foreach ($attempt->questions as $attemptQuestion) {
                $optionId = (int) ($validated['answers'][$attemptQuestion->id] ?? 0);
                $option = CbtOption::where('cbt_question_id', $attemptQuestion->cbt_question_id)
                    ->find($optionId);

                if (! $option) {
                    throw ValidationException::withMessages([
                        "answers.{$attemptQuestion->id}" => 'Pilihan jawaban tidak valid.',
                    ]);
                }

                $isCorrect = $option->is_correct;
                $correct += $isCorrect ? 1 : 0;
                $attemptQuestion->update([
                    'selected_option_id' => $option->id,
                    'is_correct' => $isCorrect,
                ]);
            }

            $attempt->update([
                'status' => CbtAttempt::STATUS_SUBMITTED,
                'submitted_at' => now(),
                'score' => round(($correct / $attempt->jumlah_soal) * 100, 2),
            ]);
        });

        return redirect()
            ->route('mahasiswa.cbt.show', $attempt)
            ->with('success', 'Jawaban CBT berhasil dikumpulkan.');
    }

    private function questionBankQuery(Kelas $kelas, string $komponen)
    {
        return CbtQuestion::query()
            ->where('komponen', $komponen)
            ->where('approval_status', CbtQuestion::STATUS_APPROVED)
            ->where('is_active', true)
            ->whereHas('kelas', fn ($query) => $query
                ->where('mata_kuliah_id', $kelas->mata_kuliah_id)
                ->where('tahun_akademik_id', $kelas->tahun_akademik_id));
    }

    private function authorizedMahasiswa(Kelas $kelas)
    {
        $mahasiswa = Auth::user()->mahasiswa;
        $enrolled = $mahasiswa?->krs()
            ->where('status', 'approved')
            ->whereNotNull('activated_at')
            ->whereHas('krsDetail', fn ($query) => $query->where('kelas_id', $kelas->id))
            ->exists();
        abort_unless($enrolled, 403, 'Anda tidak terdaftar pada kelas ini.');

        return $mahasiswa;
    }

    private function authorizedAttempt(CbtAttempt $attempt): void
    {
        abort_unless((int) $attempt->mahasiswa_id === (int) Auth::user()->mahasiswa?->id, 403);
    }
}
