<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\PembayaranSemester;
use App\Services\AkademikService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PembayaranController extends Controller
{
    public function index()
    {
        $mahasiswa = Auth::user()->mahasiswa;
        abort_if(!$mahasiswa, 403);

        $pembayaran = $mahasiswa->pembayaranSemester()
            ->with('tahunAkademik')
            ->latest()
            ->paginate(config('siakad.pagination', 15));

        return view('mahasiswa.pembayaran.index', compact('mahasiswa', 'pembayaran'));
    }

    public function store(Request $request, AkademikService $akademikService)
    {
        $mahasiswa = Auth::user()->mahasiswa;
        abort_if(!$mahasiswa, 403);

        $validated = $request->validate([
            'nominal' => 'required|numeric|min:1',
            'bukti_transfer' => 'required|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        $path = $request->file('bukti_transfer')->store('bukti-transfer-semester', 'public');

        PembayaranSemester::create([
            'mahasiswa_id' => $mahasiswa->id,
            'tahun_akademik_id' => $akademikService->getActiveTahun()?->id,
            'nominal' => $validated['nominal'],
            'bukti_transfer' => $path,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Bukti transfer berhasil dikirim. Saldo akan bertambah setelah diverifikasi admin keuangan.');
    }
}
