<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\PmbSppPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SppPaymentController extends Controller
{
    public function edit()
    {
        $pendaftar = Auth::user()->pmbPendaftar?->load('pembayaranSpp');
        abort_unless($pendaftar && $pendaftar->status === 'lulus', 403, 'Pembayaran SPP tersedia setelah dinyatakan lulus.');

        return view('pmb.spp.edit', compact('pendaftar'));
    }

    public function store(Request $request)
    {
        $pendaftar = Auth::user()->pmbPendaftar?->load('pembayaranSpp');
        abort_unless($pendaftar && $pendaftar->status === 'lulus', 403);
        abort_if($pendaftar->pembayaranSpp?->status === 'pending', 422, 'Pembayaran sedang diverifikasi.');
        abort_if($pendaftar->pembayaranSpp?->status === 'approved', 422, 'Pembayaran sudah disetujui.');

        $validated = $request->validate([
            'tanggal_transfer' => 'required|date|before_or_equal:today',
            'bukti_transfer' => 'required|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        if ($pendaftar->pembayaranSpp?->bukti_transfer) {
            Storage::disk('public')->delete($pendaftar->pembayaranSpp->bukti_transfer);
        }

        $path = $request->file('bukti_transfer')->store('pmb/spp-semester-1', 'public');
        PmbSppPayment::updateOrCreate(['pendaftar_id' => $pendaftar->id], [
            'nominal' => $pendaftar->biaya_spp_semester,
            'tanggal_transfer' => $validated['tanggal_transfer'],
            'bukti_transfer' => $path,
            'status' => 'pending',
            'catatan' => null,
            'verified_by' => null,
            'verified_at' => null,
        ]);

        return back()->with('success', 'Bukti transfer SPP semester 1 berhasil dikirim dan menunggu verifikasi Admin Keuangan.');
    }
}
