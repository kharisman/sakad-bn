<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\TahunAkademik;
use App\Services\KelasGeneratorService;
use Illuminate\Http\Request;

class KelasGenerateController extends Controller
{
    public function __construct(protected KelasGeneratorService $generator) {}

    public function create()
    {
        $ta = TahunAkademik::where('is_active', true)->first();
        if (!$ta) {
            return redirect()->route('admin.kelas.index')->with('error', 'Belum ada tahun akademik aktif.');
        }

        $plan = $this->generator->plan($ta);
        $dosen = Dosen::with('user')->get()->sortBy(fn ($d) => $d->user->name ?? '');

        return view('admin.kelas.generate', compact('ta', 'plan', 'dosen'));
    }

    public function store(Request $request)
    {
        $ta = TahunAkademik::where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'nama_kelas' => 'required|string|max:10',
            'dosen' => 'required|array',
            'dosen.*' => 'nullable|exists:dosen,id',
            'mk' => 'nullable|array',
            'mk.*' => 'integer',
        ]);

        $dosen = array_filter(array_map('intval', $validated['dosen']));
        if (!$dosen) {
            return back()->withInput()->with('error', 'Pilih dosen default minimal untuk satu prodi.');
        }

        $mk = $validated['mk'] ?? [];
        if (!$mk) {
            return back()->withInput()->with('error', 'Centang minimal satu mata kuliah yang dibuka.');
        }

        $jumlah = $this->generator->generate($ta, $dosen, $validated['nama_kelas'], $mk);

        return redirect()
            ->route('admin.kelas.index', ['tahun_akademik_id' => $ta->id])
            ->with('success', "{$jumlah} kelas dibuat untuk {$ta->tahun} {$ta->semester}. Dosen dan kapasitas bisa diubah per kelas.");
    }
}
