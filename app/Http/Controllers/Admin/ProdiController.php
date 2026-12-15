<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Prodi;
use App\Services\AkademikService;
use Illuminate\Http\Request;

class ProdiController extends Controller
{
    protected $akademikService;

    public function __construct(AkademikService $akademikService)
    {
        $this->akademikService = $akademikService;
    }

    public function index()
    {
        $prodiList = Prodi::withCount(['mahasiswa', 'dosen'])
            ->orderBy('nama')
            ->paginate(config('siakad.pagination', 15));

        return view('admin.prodi.index', compact('prodiList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
        ]);

        $this->akademikService->createProdi($validated);
        return redirect()->back()->with('success', 'Program Studi berhasil ditambahkan');
    }

    public function update(Request $request, Prodi $prodi)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
        ]);

        $prodi->update($validated);
        return redirect()->back()->with('success', 'Program Studi berhasil diupdate');
    }

    public function destroy(Prodi $prodi)
    {
        $prodi->delete();
        return redirect()->back()->with('success', 'Program Studi berhasil dihapus');
    }
}
