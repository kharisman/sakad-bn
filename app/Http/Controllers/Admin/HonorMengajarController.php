<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KehadiranDosen;
use Illuminate\Http\Request;

class HonorMengajarController extends Controller
{
    public function index(Request $request)
    {
        $query = KehadiranDosen::with([
            'dosen.user',
            'dosen.prodi',
            'kelas.mataKuliah',
            'ruangan',
            'approver',
            'payer',
        ])->where('approval_status', KehadiranDosen::APPROVAL_APPROVED);

        if ($request->filled('status')) {
            $query->where('honor_status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($subQuery) use ($search) {
                $subQuery->whereHas('dosen.user', fn ($user) => $user->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('kelas.mataKuliah', fn ($mataKuliah) => $mataKuliah->where('nama_mk', 'like', "%{$search}%"));
            });
        }

        $honorList = $query->orderByDesc('approved_at')
            ->paginate(config('siakad.pagination', 15))
            ->withQueryString();
        $stats = KehadiranDosen::where('approval_status', KehadiranDosen::APPROVAL_APPROVED)
            ->selectRaw('honor_status, COUNT(*) as total, COALESCE(SUM(honor_amount), 0) as nominal')
            ->groupBy('honor_status')
            ->get()
            ->keyBy('honor_status');

        return view('admin.honor-mengajar.index', compact('honorList', 'stats'));
    }

    public function pay(Request $request, KehadiranDosen $kehadiran)
    {
        abort_unless(
            $kehadiran->approval_status === KehadiranDosen::APPROVAL_APPROVED
            && $kehadiran->honor_status === KehadiranDosen::HONOR_PENDING,
            422,
            'Honor ini belum disetujui BAAK atau sudah dibayar.'
        );

        $validated = $request->validate([
            'honor_amount' => 'required|numeric|min:1|max:9999999999999.99',
            'payment_note' => 'nullable|string|max:1000',
        ]);

        $kehadiran->update([
            'honor_status' => KehadiranDosen::HONOR_PAID,
            'honor_amount' => $validated['honor_amount'],
            'paid_by' => auth()->id(),
            'paid_at' => now(),
            'payment_note' => $validated['payment_note'] ?? null,
        ]);

        return back()->with('success', 'Pembayaran honor mengajar berhasil dicatat.');
    }
}
