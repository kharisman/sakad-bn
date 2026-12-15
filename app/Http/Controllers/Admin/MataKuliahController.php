<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Services\AkademikService;
use Illuminate\Http\Request;

class MataKuliahController extends Controller
{
    protected $akademikService;

    public function __construct(AkademikService $akademikService)
    {
        $this->akademikService = $akademikService;
    }

    public function index(Request $request)
    {
        $query = MataKuliah::with(['prodi', 'kurikulum']);

        // 1. Filter Category (Prefix)
        if ($request->filled('category')) {
            $query->where('kode_mk', 'like', $request->category . '%');
        }

        if ($request->filled('prodi_id')) {
            $query->where('prodi_id', $request->prodi_id);
        }

        if ($request->filled('semester')) {
            $query->where('semester', $request->semester);
        }

        if ($request->filled('kurikulum_id')) {
            $query->where('kurikulum_id', $request->kurikulum_id);
        }

        // 2. Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nama_mk', 'like', "%{$search}%")
                  ->orWhere('kode_mk', 'like', "%{$search}%")
                  ->orWhereHas('prodi', fn($q2) => $q2->where('nama', 'like', "%{$search}%"));
            });
        }

        if ($request->get('prodi_scoped') && $request->get('prodi_scope')) {
            $query->where('prodi_id', $request->get('prodi_scope'));
        }

        // 4. Sorting
        $sortColumn = $request->get('sort', 'kode_mk');
        $sortDirection = $request->get('order', 'asc');
        
        $allowedSorts = ['kode_mk', 'nama_mk', 'sks', 'semester', 'created_at'];
        if (in_array($sortColumn, $allowedSorts)) {
            $query->orderBy($sortColumn, $sortDirection);
        } else {
            $query->orderBy('kode_mk', 'asc');
        }

        // 5. Pagination
        $mataKuliah = $query->paginate(config('siakad.pagination', 15))->withQueryString();
        
        // User info for view
        $isSuperAdmin = auth()->user()->isSuperAdmin();
        
        // Prodi list for dropdown (scoped)
        $prodiQuery = Prodi::query();
        if ($request->get('prodi_scoped') && $request->get('prodi_scope')) {
            $prodiQuery->where('id', $request->get('prodi_scope'));
        }
        $prodiList = $prodiQuery->orderBy('nama')->get();
        $kurikulumQuery = Kurikulum::with('prodi')->orderByRaw("status = 'aktif' desc")->orderBy('nama');
        if ($request->get('prodi_scoped') && $request->get('prodi_scope')) {
            $kurikulumQuery->where('prodi_id', $request->get('prodi_scope'));
        }
        $kurikulumList = $kurikulumQuery->get();

        return view('admin.mata-kuliah.index', compact('mataKuliah', 'prodiList', 'kurikulumList', 'isSuperAdmin'));
    }

    public function export(Request $request)
    {
        $query = MataKuliah::query();

        if ($request->filled('category')) {
            $query->where('kode_mk', 'like', $request->category . '%');
        }

        if ($request->filled('prodi_id')) {
            $query->where('prodi_id', $request->prodi_id);
        }

        if ($request->filled('semester')) {
            $query->where('semester', $request->semester);
        }

        if ($request->filled('kurikulum_id')) {
            $query->where('kurikulum_id', $request->kurikulum_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nama_mk', 'like', "%{$search}%")
                  ->orWhere('kode_mk', 'like', "%{$search}%")
                  ->orWhereHas('prodi', fn($q2) => $q2->where('nama', 'like', "%{$search}%"));
            });
        }

        if ($request->get('prodi_scoped') && $request->get('prodi_scope')) {
            $query->where('prodi_id', $request->get('prodi_scope'));
        }

        $sortColumn = $request->get('sort', 'kode_mk');
        $sortDirection = $request->get('order', 'asc');
        $allowedSorts = ['kode_mk', 'nama_mk', 'sks', 'semester', 'created_at'];
        
        if (in_array($sortColumn, $allowedSorts)) {
            $query->orderBy($sortColumn, $sortDirection);
        }

        return response()->streamDownload(function() use ($query) {
            $handle = fopen('php://output', 'w');
            
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Kode MK', 'Nama Mata Kuliah', 'SKS', 'Semester', 'Prodi', 'Kurikulum', 'Dibuat Pada']);

            $query->with(['prodi', 'kurikulum'])->chunk(500, function($rows) use ($handle) {
                foreach ($rows as $row) {
                    fputcsv($handle, [
                        $row->kode_mk,
                        $row->nama_mk,
                        $row->sks,
                        $row->semester,
                        $row->prodi?->nama ?? '-',
                        $row->kurikulum?->nama ?? '-',
                        $row->created_at,
                    ]);
                }
            });

            fclose($handle);
        }, 'data-mata-kuliah-' . date('Y-m-d-H-i') . '.csv');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_mk'  => 'required|string|unique:mata_kuliah,kode_mk',
            'nama_mk'  => 'required|string',
            'sks'      => 'required|integer|min:1|max:6',
            'semester' => 'required|integer|min:1|max:14',
            'prodi_id' => 'required|exists:prodi,id',
            'kurikulum_id' => 'nullable|exists:kurikulum,id',
            'jenis_mk' => 'required|in:teori,praktik,praktikum',
            'bobot_tugas' => 'required|numeric|min:0|max:100',
            'bobot_uts' => 'required|numeric|min:0|max:100',
            'bobot_uas' => 'required|numeric|min:0|max:100',
            'bobot_tugas_kelas' => 'required|numeric|min:0|max:100',
            'bobot_tugas_mandiri' => 'required|numeric|min:0|max:100',
        ]);

        $this->authorizeProdiAccess((int) $validated['prodi_id']);
        $this->validateBobotPenilaian($request);
        $this->validateKurikulumProdi($request);
        
        MataKuliah::create($validated);
        return redirect()->back()->with('success', 'Mata Kuliah berhasil ditambahkan');
    }

    public function update(Request $request, MataKuliah $mataKuliah)
    {
        $this->authorizeMataKuliahAccess($mataKuliah);

        $validated = $request->validate([
            'kode_mk'  => 'required|string|unique:mata_kuliah,kode_mk,' . $mataKuliah->id,
            'nama_mk'  => 'required|string',
            'sks'      => 'required|integer|min:1|max:6',
            'semester' => 'required|integer|min:1|max:14',
            'prodi_id' => 'required|exists:prodi,id',
            'kurikulum_id' => 'nullable|exists:kurikulum,id',
            'jenis_mk' => 'required|in:teori,praktik,praktikum',
            'bobot_tugas' => 'required|numeric|min:0|max:100',
            'bobot_uts' => 'required|numeric|min:0|max:100',
            'bobot_uas' => 'required|numeric|min:0|max:100',
            'bobot_tugas_kelas' => 'required|numeric|min:0|max:100',
            'bobot_tugas_mandiri' => 'required|numeric|min:0|max:100',
        ]);

        $this->authorizeProdiAccess((int) $validated['prodi_id']);
        $this->validateBobotPenilaian($request);
        $this->validateKurikulumProdi($request);

        $mataKuliah->update($validated);
        return redirect()->back()->with('success', 'Mata Kuliah berhasil diupdate');
    }

    public function destroy(MataKuliah $mataKuliah)
    {
        $this->authorizeMataKuliahAccess($mataKuliah);

        // Check if mata kuliah has kelas
        if ($mataKuliah->kelas()->exists()) {
            return redirect()->back()->withErrors(['error' => 'Tidak dapat menghapus mata kuliah yang memiliki kelas.']);
        }
        
        $mataKuliah->delete();
        return redirect()->back()->with('success', 'Mata Kuliah berhasil dihapus');
    }

    private function validateBobotPenilaian(Request $request): void
    {
        $totalAkhir = (float) $request->bobot_tugas + (float) $request->bobot_uts + (float) $request->bobot_uas;
        $totalTugas = (float) $request->bobot_tugas_kelas + (float) $request->bobot_tugas_mandiri;

        $request->validate([
            'bobot_tugas' => [fn($attribute, $value, $fail) => abs($totalAkhir - 100) > 0.01
                ? $fail('Total bobot Tugas, UTS, dan UAS harus 100%.')
                : null],
            'bobot_tugas_kelas' => [fn($attribute, $value, $fail) => abs($totalTugas - 100) > 0.01
                ? $fail('Total bobot Tugas Kelas dan Tugas Mandiri harus 100%.')
                : null],
        ]);
    }

    private function validateKurikulumProdi(Request $request): void
    {
        if (!$request->filled('kurikulum_id')) {
            return;
        }

        $belongsToProdi = Kurikulum::whereKey($request->kurikulum_id)
            ->where('prodi_id', $request->prodi_id)
            ->exists();

        if (!$belongsToProdi) {
            $request->validate([
                'kurikulum_id' => [fn($attribute, $value, $fail) => $fail('Kurikulum harus sesuai dengan program studi yang dipilih.')],
            ]);
        }
    }

    private function authorizeProdiAccess(int $prodiId): void
    {
        $user = auth()->user();
        $prodi = Prodi::findOrFail($prodiId);

        if ($user->role === 'kaprodi') {
            if ((int) $user->dosen?->prodi_id !== $prodi->id) {
                abort(response()->view('errors.403', ['message' => 'Anda tidak memiliki akses ke prodi ini.'], 403));
            }
        }
    }

    private function authorizeMataKuliahAccess(MataKuliah $mataKuliah): void
    {
        $user = auth()->user();

        if ($user->role === 'kaprodi') {
            if ((int) $user->dosen?->prodi_id !== (int) $mataKuliah->prodi_id) {
                abort(response()->view('errors.403', ['message' => 'Anda tidak memiliki akses ke mata kuliah ini.'], 403));
            }
        }
    }
}
