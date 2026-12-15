<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Controller;
use App\Models\CbtMinimalSetting;
use App\Models\CbtQuestion;
use App\Models\CbtQuestionAssignment;
use App\Models\Dosen;
use App\Models\MataKuliah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CbtSettingController extends Controller
{
    public function index()
    {
        $prodi = $this->currentProdi();
        $komponenLabels = CbtQuestion::KOMPONEN_LABELS;
        $mataKuliah = MataKuliah::where('prodi_id', $prodi->id)
            ->with(['cbtMinimalSettings', 'cbtQuestionAssignments' => fn($q) => $q->where('is_active', true)])
            ->orderBy('semester')
            ->orderBy('kode_mk')
            ->get();
        $dosenList = Dosen::with('user')
            ->where('prodi_id', $prodi->id)
            ->whereHas('user', function($query) {
                $query->where('role', 'dosen');
            })
            ->get()
            ->sortBy(fn($dosen) => $dosen->user->name ?? '')
            ->values();

        return view('kaprodi.cbt-settings.index', compact('prodi', 'mataKuliah', 'komponenLabels', 'dosenList'));
    }

    public function update(Request $request)
    {
        $prodi = $this->currentProdi();

        $validated = $request->validate([
            'minimal' => 'required|array',
            'minimal.*' => 'array',
            'minimal.*.*' => 'nullable|integer|min:0|max:500',
            'bobot_cbt' => 'nullable|array',
            'bobot_cbt.*' => 'array',
            'bobot_cbt.*.*' => 'nullable|numeric|min:0|max:100',
            'bobot_praktik' => 'nullable|array',
            'bobot_praktik.*' => 'array',
            'bobot_praktik.*.*' => 'nullable|numeric|min:0|max:100',
            'assigned_dosen' => 'nullable|array',
            'assigned_dosen.*' => 'array',
            'assigned_dosen.*.*' => 'integer|exists:dosen,id',
        ]);

        DB::transaction(function () use ($validated, $prodi) {
            foreach ($validated['minimal'] as $mataKuliahId => $settings) {
                $mataKuliah = MataKuliah::where('prodi_id', $prodi->id)->findOrFail($mataKuliahId);

                foreach (array_keys(CbtQuestion::KOMPONEN_LABELS) as $komponen) {
                    $bobotCbt = (float) ($validated['bobot_cbt'][$mataKuliahId][$komponen] ?? 100);
                    $bobotPraktik = (float) ($validated['bobot_praktik'][$mataKuliahId][$komponen] ?? 0);

                    if (abs(($bobotCbt + $bobotPraktik) - 100) > 0.01) {
                        throw ValidationException::withMessages([
                            "bobot_cbt.{$mataKuliahId}.{$komponen}" => "Total bobot CBT dan praktik/manual untuk {$mataKuliah->nama_mk} harus 100%.",
                        ]);
                    }

                    CbtMinimalSetting::updateOrCreate(
                        [
                            'prodi_id' => $prodi->id,
                            'mata_kuliah_id' => $mataKuliah->id,
                            'komponen' => $komponen,
                        ],
                        [
                            'minimal_soal' => (int) ($settings[$komponen] ?? 0),
                            'bobot_cbt' => $bobotCbt,
                            'bobot_praktik' => $bobotPraktik,
                            'updated_by' => Auth::id(),
                        ]
                    );
                }

                $selectedDosenIds = collect($validated['assigned_dosen'][$mataKuliahId] ?? [])
                    ->map(fn($id) => (int) $id)
                    ->unique()
                    ->values();

                Dosen::whereIn('id', $selectedDosenIds)
                    ->where('prodi_id', $prodi->id)
                    ->pluck('id')
                    ->each(function ($dosenId) use ($prodi, $mataKuliah) {
                        CbtQuestionAssignment::updateOrCreate(
                            [
                                'prodi_id' => $prodi->id,
                                'mata_kuliah_id' => $mataKuliah->id,
                                'dosen_id' => $dosenId,
                            ],
                            [
                                'assigned_by' => Auth::id(),
                                'is_active' => true,
                            ]
                        );
                    });

                CbtQuestionAssignment::where('prodi_id', $prodi->id)
                    ->where('mata_kuliah_id', $mataKuliah->id)
                    ->whereNotIn('dosen_id', $selectedDosenIds)
                    ->update(['is_active' => false]);
            }
        });

        return back()->with('success', 'Pengaturan minimal soal CBT berhasil disimpan.');
    }

    private function currentProdi()
    {
        $dosen = Auth::user()->dosen;

        if (! $dosen || ! $dosen->prodi) {
            abort(403, 'Akun kaprodi belum terhubung dengan data dosen/prodi.');
        }

        return $dosen->prodi;
    }
}
