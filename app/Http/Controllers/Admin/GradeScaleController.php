<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradeScale;
use App\Models\KerjaPraktek;
use App\Models\Nilai;
use App\Models\Skripsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GradeScaleController extends Controller
{
    public function index(): View
    {
        $scales = GradeScale::orderByDesc('weight')->get();

        return view('admin.grade-scales.index', compact('scales'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'scales' => 'required|array:A,B,C,D,E',
            'scales.*.min_score' => 'required|numeric|min:0|max:100',
            'scales.*.max_score' => 'required|numeric|min:0|max:100',
            'scales.*.weight' => 'required|numeric|min:0|max:4',
        ]);

        $expectedLetters = ['A', 'B', 'C', 'D', 'E'];
        $previousMin = 100.01;
        foreach ($expectedLetters as $letter) {
            $scale = $validated['scales'][$letter];
            $hasGapOrOverlap = $letter !== 'A'
                && abs((float) $scale['max_score'] - ($previousMin - 0.01)) > 0.001;
            if ($scale['min_score'] > $scale['max_score'] || $hasGapOrOverlap) {
                throw ValidationException::withMessages([
                    "scales.{$letter}.min_score" => 'Rentang nilai harus berurutan dan tidak boleh bertumpuk.',
                ]);
            }
            $previousMin = (float) $scale['min_score'];
        }

        if ((float) $validated['scales']['A']['max_score'] !== 100.0 || (float) $validated['scales']['E']['min_score'] !== 0.0) {
            throw ValidationException::withMessages(['scales' => 'Rentang harus mencakup nilai 0 sampai 100.']);
        }

        DB::transaction(function () use ($validated, $expectedLetters) {
            foreach ($expectedLetters as $letter) {
                GradeScale::where('letter', $letter)->update($validated['scales'][$letter]);
            }

            Nilai::whereNotNull('nilai_angka')->each(function (Nilai $nilai) {
                $nilai->update(['nilai_huruf' => GradeScale::forScore((float) $nilai->nilai_angka)['huruf']]);
            });
            KerjaPraktek::whereNotNull('nilai_akhir')->each(function (KerjaPraktek $kp) {
                $kp->update(['nilai_huruf' => GradeScale::forScore((float) $kp->nilai_akhir)['huruf']]);
            });
            Skripsi::whereNotNull('nilai_akhir')->each(function (Skripsi $skripsi) {
                $skripsi->update(['nilai_huruf' => GradeScale::forScore((float) $skripsi->nilai_akhir)['huruf']]);
            });
        });

        return back()->with('success', 'Pengaturan huruf nilai berhasil disimpan dan nilai mahasiswa telah dikonversi ulang.');
    }
}
