<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\PmbPendaftar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PembayaranController extends Controller
{
    public function edit()
    {
        $pendaftar = PmbPendaftar::with(['gelombang.tahunAkademik', 'pembayaran'])
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if (! $pendaftar->gelombang) {
            return redirect()->route('pmb.dashboard')
                ->with('error', 'Data gelombang PMB belum tersedia untuk pendaftaran Anda.');
        }

        return view('pmb.pembayaran.edit', compact('pendaftar'));
    }

    public function update(Request $request)
    {
        $pendaftar = PmbPendaftar::with('gelombang')
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if (! $pendaftar->gelombang) {
            return redirect()->route('pmb.dashboard')
                ->with('error', 'Data gelombang PMB belum tersedia untuk pendaftaran Anda.');
        }

        $data = $request->validate([
            'metode' => 'nullable|string|max:100',
            'tanggal_bayar' => 'required|date',
            'bukti_bayar' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('bukti_bayar')) {
            $data['bukti_bayar'] = $request->file('bukti_bayar')->store('pmb/pembayaran', 'public');
        }

        $data['nominal'] = $pendaftar->gelombang->biaya_pendaftaran;
        $data['status'] = 'pending';

        $pendaftar->pembayaran()->updateOrCreate(
            ['pendaftar_id' => $pendaftar->id],
            $data
        );

        return redirect()->route('pmb.dashboard')
            ->with('success', 'Data pembayaran berhasil dikirim.');
    }
}
