<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Controller;
use App\Models\CbtQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CbtApprovalController extends Controller
{
    public function approve(CbtQuestion $question)
    {
        $this->authorizeQuestion($question);

        $question->update([
            'approval_status' => CbtQuestion::STATUS_APPROVED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'rejection_note' => null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Soal disetujui dan masuk ke bank soal aktif.');
    }

    public function reject(Request $request, CbtQuestion $question)
    {
        $this->authorizeQuestion($question);
        $validated = $request->validate([
            'rejection_note' => 'required|string|max:500',
        ]);

        $question->update([
            'approval_status' => CbtQuestion::STATUS_REJECTED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'rejection_note' => $validated['rejection_note'],
            'is_active' => false,
        ]);

        return back()->with('success', 'Soal ditolak dan tidak dimasukkan ke bank soal aktif.');
    }

    private function authorizeQuestion(CbtQuestion $question): void
    {
        $prodiId = Auth::user()->dosen?->prodi_id;
        abort_unless(
            $prodiId
            && (int) $question->kelas?->mataKuliah?->prodi_id === (int) $prodiId,
            403,
            'Anda tidak memiliki akses untuk memoderasi soal ini.'
        );
    }
}
