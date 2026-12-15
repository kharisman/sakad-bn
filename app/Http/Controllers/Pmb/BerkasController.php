<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\PmbBerkas;
use App\Models\PmbPendaftar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class BerkasController extends Controller
{
    public function index()
    {
        $pendaftar = PmbPendaftar::with('berkas')
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('pmb.berkas.index', compact('pendaftar'));
    }

    public function store(Request $request)
    {
        $pendaftar = PmbPendaftar::where('user_id', Auth::id())->firstOrFail();

        $data = $request->validate([
            'jenis_berkas' => 'required|string|max:100',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        $path = $request->file('file')->store('pmb/berkas', 'public');

        $pendaftar->berkas()->create([
            'jenis_berkas' => $data['jenis_berkas'],
            'file_path' => $path,
            'status_verifikasi' => 'pending',
        ]);

        return redirect()->route('pmb.berkas.index')
            ->with('success', 'Berkas berhasil diunggah.');
    }

    public function destroy(PmbBerkas $berkas)
    {
        abort_unless($berkas->pendaftar?->user_id === Auth::id(), 403);
        abort_unless($berkas->status_verifikasi !== 'valid', 403);

        Storage::disk('public')->delete($berkas->file_path);
        $berkas->delete();

        return redirect()->route('pmb.berkas.index')
            ->with('success', 'Berkas berhasil dihapus.');
    }
}
