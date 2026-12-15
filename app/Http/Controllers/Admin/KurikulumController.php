<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kurikulum;
use App\Models\Prodi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KurikulumController extends Controller
{
    private function authorizeKurikulumAccess(Kurikulum $kurikulum): void
    {
        $user = auth()->user();

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return;
        }

        if ($user->role === 'kaprodi') {
            if ((int) $user->dosen?->prodi_id !== (int) $kurikulum->prodi_id) {
                abort(response()->view('errors.403', ['message' => 'Anda tidak memiliki akses ke kurikulum ini.'], 403));
            }
        }
    }

    private function authorizeProdiAccess(int $prodiId): void
    {
        $user = auth()->user();
        $prodi = Prodi::findOrFail($prodiId);

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return;
        }

        if ($user->role === 'kaprodi') {
            if ((int) $user->dosen?->prodi_id !== $prodi->id) {
                abort(response()->view('errors.403', ['message' => 'Anda tidak memiliki akses ke prodi ini.'], 403));
            }
        }
    }

    public function index(Request $request)
    {
        $user = auth()->user();

        $query = Kurikulum::with('prodi')->withCount('mataKuliah');

        if ($user->role === 'kaprodi') {
            $prodiId = $user->dosen?->prodi_id;
            abort_unless($prodiId, 403, 'Akun kaprodi belum terhubung dengan program studi.');
            $query->where('prodi_id', $prodiId);
        }

        if ($request->filled('prodi_id')) {
            $query->where('prodi_id', $request->prodi_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%")
                    ->orWhereHas('prodi', fn ($q2) => $q2->where('nama', 'like', "%{$search}%"));
            });
        }

        $kurikulum = $query
            ->orderByRaw("status = 'aktif' desc")
            ->orderByDesc('tahun_mulai')
            ->orderBy('nama')
            ->paginate(config('siakad.pagination', 15))
            ->withQueryString();

        $prodiQuery = Prodi::orderBy('nama');
        if ($user->role === 'kaprodi' && $user->dosen?->prodi_id) {
            $prodiQuery->whereKey($user->dosen->prodi_id);
        }

        $prodiList = $prodiQuery->get();
        $isSuperAdmin = $user->isSuperAdmin();

        return view('admin.kurikulum.index', compact('kurikulum', 'prodiList', 'isSuperAdmin'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatedData($request);
        $this->authorizeProdiAccess((int) $validated['prodi_id']);

        Kurikulum::create($validated);

        return redirect()->back()->with('success', 'Kurikulum berhasil ditambahkan');
    }

    public function update(Request $request, Kurikulum $kurikulum)
    {
        $this->authorizeKurikulumAccess($kurikulum);

        $validated = $this->validatedData($request, $kurikulum);
        $this->authorizeProdiAccess((int) $validated['prodi_id']);

        $kurikulum->update($validated);

        return redirect()->back()->with('success', 'Kurikulum berhasil diupdate');
    }

    public function destroy(Kurikulum $kurikulum)
    {
        $this->authorizeKurikulumAccess($kurikulum);

        if ($kurikulum->mataKuliah()->exists()) {
            return redirect()->back()->withErrors(['error' => 'Tidak dapat menghapus kurikulum yang masih memiliki mata kuliah.']);
        }

        $kurikulum->delete();

        return redirect()->back()->with('success', 'Kurikulum berhasil dihapus');
    }

    private function validatedData(Request $request, ?Kurikulum $kurikulum = null): array
    {
        return $request->validate([
            'prodi_id' => ['required', 'exists:prodi,id'],
            'kode' => ['required', 'string', 'max:50', Rule::unique('kurikulum', 'kode')->ignore($kurikulum?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'tahun_mulai' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'tahun_selesai' => ['nullable', 'integer', 'min:1900', 'max:2100', 'gte:tahun_mulai'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'keterangan' => ['nullable', 'string'],
        ]);
    }
}
