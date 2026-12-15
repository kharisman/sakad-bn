<?php

namespace App\Http\Controllers\Admin\Pmb;

use App\Http\Controllers\Controller;
use App\Models\PmbGelombang;
use App\Models\TahunAkademik;
use Illuminate\Http\Request;

class GelombangController extends Controller
{
    public function index()
    {
        $gelombang = PmbGelombang::with('tahunAkademik')->latest()->paginate(15);
        $tahunAkademik = TahunAkademik::orderByDesc('tahun')->orderBy('semester')->get();

        return view('admin.pmb.gelombang.index', compact('gelombang', 'tahunAkademik'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        PmbGelombang::create($data);

        return redirect()->route('admin.pmb.gelombang.index')
            ->with('success', 'Gelombang PMB berhasil ditambahkan.');
    }

    public function update(Request $request, PmbGelombang $gelombang)
    {
        $data = $this->validatedData($request);

        $gelombang->update($data);

        return redirect()->route('admin.pmb.gelombang.index')
            ->with('success', 'Gelombang PMB berhasil diperbarui.');
    }

    public function destroy(PmbGelombang $gelombang)
    {
        if ($gelombang->pendaftar()->exists()) {
            return back()->with('error', 'Gelombang yang sudah memiliki pendaftar tidak dapat dihapus.');
        }

        $gelombang->delete();

        return redirect()->route('admin.pmb.gelombang.index')
            ->with('success', 'Gelombang PMB berhasil dihapus.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'nama_gelombang' => 'required|string|max:255',
            'tahun_akademik_id' => 'required|exists:tahun_akademik,id',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'biaya_pendaftaran' => 'required|numeric|min:0',
            'biaya_spp_semester' => 'required|numeric|min:0',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $data['tahun_ajaran'] = TahunAkademik::findOrFail($data['tahun_akademik_id'])->tahun;

        return $data;
    }
}
