<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\Ruangan;
use App\Models\TahunAkademik;
use App\Services\AkademikService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class KelasController extends Controller
{
    protected $akademikService;

    public function __construct(AkademikService $akademikService)
    {
        $this->akademikService = $akademikService;
    }

    public function index(Request $request)
    {
        $query = Kelas::with(['mataKuliah.prodi', 'dosen.user', 'dosen.prodi', 'jadwal.ruang', 'tahunAkademik']);

        // Periode dipilih dulu: tanpa pilihan = tahun akademik aktif; 'semua' = semua periode.
        $periode = $request->query('tahun_akademik_id') ?: (string) (TahunAkademik::where('is_active', true)->value('id') ?? 'semua');
        if ($periode !== 'semua') {
            $query->where('tahun_akademik_id', $periode);
        }

        if ($request->filled('prodi_id')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('mataKuliah', fn ($mk) => $mk->where('prodi_id', $request->prodi_id))
                    ->orWhereHas('dosen', fn ($dosen) => $dosen->where('prodi_id', $request->prodi_id));
            });
        }

        if ($request->filled('semester')) {
            $query->whereHas('mataKuliah', fn ($q) => $q->where('semester', $request->semester));
        }

        if ($request->filled('dosen_id')) {
            $query->where('dosen_id', $request->dosen_id);
        }

        if ($request->filled('hari')) {
            $query->whereHas('jadwal', fn ($q) => $q->where('hari', $request->hari));
        }

        if ($request->filled('jadwal_status')) {
            if ($request->jadwal_status === 'terjadwal') {
                $query->whereHas('jadwal');
            } elseif ($request->jadwal_status === 'belum') {
                $query->whereDoesntHave('jadwal');
            }
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_kelas', 'like', "%{$search}%")
                    ->orWhereHas('mataKuliah', fn ($q2) => $q2->where('nama_mk', 'like', "%{$search}%")->orWhere('kode_mk', 'like', "%{$search}%"))
                    ->orWhereHas('dosen.user', fn ($q3) => $q3->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->get('prodi_scoped') && $request->get('prodi_scope')) {
            $query->whereHas('mataKuliah', fn ($q) => $q->where('prodi_id', $request->get('prodi_scope')));
        }

        // Sorting
        $sortColumn = $request->get('sort', 'nama_kelas');
        $sortDirection = $request->get('order', 'asc');

        if ($sortColumn === 'mata_kuliah') {
            $query->join('mata_kuliah', 'kelas.mata_kuliah_id', '=', 'mata_kuliah.id')
                ->select('kelas.*')
                ->orderBy('mata_kuliah.nama_mk', $sortDirection);
        } elseif ($sortColumn === 'dosen') {
            $query->join('dosen', 'kelas.dosen_id', '=', 'dosen.id')
                ->join('users', 'dosen.user_id', '=', 'users.id')
                ->select('kelas.*')
                ->orderBy('users.name', $sortDirection);
        } elseif (in_array($sortColumn, ['nama_kelas', 'kapasitas'])) {
            $query->orderBy($sortColumn, $sortDirection);
        } else {
            $query->orderBy('nama_kelas', 'asc');
        }

        $kelas = $query->paginate(config('siakad.pagination', 15))->withQueryString();
        $mataKuliahQuery = MataKuliah::with('prodi')->orderBy('semester')->orderBy('kode_mk');
        if ($request->get('prodi_scoped') && $request->get('prodi_scope')) {
            $mataKuliahQuery->where('prodi_id', $request->get('prodi_scope'));
        }
        $mataKuliah = $mataKuliahQuery->get();
        $tahunAkademik = TahunAkademik::orderBy('tahun', 'desc')->orderBy('semester')->get();
        
        $prodiQuery = Prodi::orderBy('nama');
        if ($request->get('prodi_scoped') && $request->get('prodi_scope')) {
            $prodiQuery->where('id', $request->get('prodi_scope'));
        }
        $prodiList = $prodiQuery->get();

        // Scope dosen list for dropdown
        $dosenQuery = Dosen::with('user');
        if ($request->get('prodi_scoped') && $request->get('prodi_scope')) {
            $dosenQuery->where('prodi_id', $request->get('prodi_scope'));
        }
        $dosen = $dosenQuery->get()->sortBy(fn ($item) => $item->user->name ?? '');

        $ruanganList = Ruangan::active()->orderBy('kode_ruangan')->get();

        return view('admin.kelas.index', compact('kelas', 'mataKuliah', 'dosen', 'tahunAkademik', 'prodiList', 'ruanganList', 'periode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'mata_kuliah_id' => 'required|exists:mata_kuliah,id',
            'dosen_id' => 'required|exists:dosen,id',
            'nama_kelas' => 'required|string',
            'kapasitas' => 'nullable|integer|min:1',
            'hari' => 'nullable|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'nullable|date_format:H:i',
            'jam_selesai' => 'nullable|date_format:H:i',
            'ruangan_id' => 'nullable|exists:ruangan,id',
        ]);

        $this->authorizeKelasEntitiesAccess((int) $validated['mata_kuliah_id'], (int) $validated['dosen_id']);
        $ruangan = $this->validateRuangan($validated);

        $kelas = $this->akademikService->createKelas($validated);

        // Create jadwal if provided
        if (! empty($validated['hari']) && ! empty($validated['jam_mulai']) && ! empty($validated['jam_selesai'])) {
            JadwalKuliah::create([
                'kelas_id' => $kelas->id,
                'hari' => $validated['hari'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
                'ruangan_id' => $ruangan?->id,
                'ruangan' => $ruangan?->kode_ruangan,
            ]);
        }

        return redirect()->back()->with('success', 'Kelas berhasil ditambahkan');
    }

    public function update(Request $request, \App\Models\Kelas $kelas)
    {
        $this->authorizeKelasAccess($kelas);

        $validated = $request->validate([
            'mata_kuliah_id' => 'required|exists:mata_kuliah,id',
            'dosen_id' => 'required|exists:dosen,id',
            'nama_kelas' => 'required|string',
            'kapasitas' => 'nullable|integer|min:1',
            'hari' => 'nullable|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'nullable|date_format:H:i',
            'jam_selesai' => 'nullable|date_format:H:i',
            'ruangan_id' => 'nullable|exists:ruangan,id',
        ]);

        $this->authorizeKelasEntitiesAccess((int) $validated['mata_kuliah_id'], (int) $validated['dosen_id']);
        $ruangan = $this->validateRuangan($validated, $kelas->jadwal()->first()?->id, $kelas->tahun_akademik_id);

        $kelas->update([
            'mata_kuliah_id' => $validated['mata_kuliah_id'],
            'dosen_id' => $validated['dosen_id'],
            'nama_kelas' => $validated['nama_kelas'],
            'kapasitas' => $validated['kapasitas'],
        ]);

        // Update or create jadwal with notification
        if (! empty($validated['hari']) && ! empty($validated['jam_mulai']) && ! empty($validated['jam_selesai'])) {
            $oldJadwal = $kelas->jadwal()->first();

            // Track changes
            $changes = [];
            if ($oldJadwal) {
                if ($oldJadwal->hari !== $validated['hari']) {
                    $changes['hari'] = ['old' => $oldJadwal->hari, 'new' => $validated['hari']];
                }
                $oldJam = \Carbon\Carbon::parse($oldJadwal->jam_mulai)->format('H:i').'-'.\Carbon\Carbon::parse($oldJadwal->jam_selesai)->format('H:i');
                $newJam = $validated['jam_mulai'].'-'.$validated['jam_selesai'];
                if ($oldJam !== $newJam) {
                    $changes['jam'] = ['old' => $oldJam, 'new' => $newJam];
                }
                if (($oldJadwal->ruangan_id ?? null) !== $ruangan?->id) {
                    $changes['ruangan'] = ['old' => $oldJadwal->ruangan ?? '-', 'new' => $ruangan?->kode_ruangan ?? '-'];
                }
            }

            $jadwal = $kelas->jadwal()->updateOrCreate(
                ['kelas_id' => $kelas->id],
                [
                    'hari' => $validated['hari'],
                    'jam_mulai' => $validated['jam_mulai'],
                    'jam_selesai' => $validated['jam_selesai'],
                    'ruangan_id' => $ruangan?->id,
                    'ruangan' => $ruangan?->kode_ruangan,
                ]
            );

            // Send notification if there are changes
            if (! empty($changes)) {
                $kelas->load('mataKuliah');
                $notificationService = app(\App\Services\NotificationService::class);
                $count = $notificationService->notifyJadwalChange($kelas, $jadwal, $changes);

                if ($count > 0) {
                    return redirect()->back()->with('success', "Kelas berhasil diupdate. Notifikasi terkirim ke {$count} mahasiswa.");
                }
            }
        }

        return redirect()->back()->with('success', 'Kelas berhasil diupdate');
    }

    public function destroy(\App\Models\Kelas $kelas)
    {
        $this->authorizeKelasAccess($kelas);

        $kelas->delete();

        return redirect()->back()->with('success', 'Kelas berhasil dihapus');
    }

    private function authorizeKelasEntitiesAccess(int $mataKuliahId, int $dosenId): void
    {
        $user = auth()->user();

        if ($user->isSuperAdmin() || $user->isAdmin() || $user->role === 'baak') {
            return;
        }

        $mataKuliah = MataKuliah::with('prodi')->findOrFail($mataKuliahId);
        $dosen = Dosen::with('prodi')->findOrFail($dosenId);

        if ($user->role === 'kaprodi') {
            if (
                (int) $user->dosen?->prodi_id !== (int) $mataKuliah->prodi_id
                || (int) $user->dosen?->prodi_id !== (int) $dosen->prodi_id
            ) {
                abort(response()->view('errors.403', ['message' => 'Anda tidak memiliki akses ke data kelas ini.'], 403));
            }
        }
    }

    private function validateRuangan(array $data, ?int $excludeJadwalId = null, ?int $tahunAkademikId = null): ?Ruangan
    {
        if (empty($data['ruangan_id'])) {
            return null;
        }

        $ruangan = Ruangan::active()->findOrFail($data['ruangan_id']);

        if ((int) ($data['kapasitas'] ?? 0) > $ruangan->kapasitas) {
            throw ValidationException::withMessages([
                'ruangan_id' => "Kapasitas ruangan hanya {$ruangan->kapasitas} orang.",
            ]);
        }

        if (! empty($data['hari']) && ! empty($data['jam_mulai']) && ! empty($data['jam_selesai'])) {
            $tahunAkademikId ??= TahunAkademik::where('is_active', true)->value('id');
            $conflict = JadwalKuliah::where('ruangan_id', $ruangan->id)
                ->where('hari', $data['hari'])
                ->where('jam_mulai', '<', $data['jam_selesai'])
                ->where('jam_selesai', '>', $data['jam_mulai'])
                ->when($excludeJadwalId, fn ($query) => $query->whereKeyNot($excludeJadwalId))
                ->when($tahunAkademikId, fn ($query) => $query->whereHas('kelas', fn ($kelas) => $kelas->where('tahun_akademik_id', $tahunAkademikId)))
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'ruangan_id' => 'Ruangan sudah digunakan oleh kelas lain pada hari dan jam tersebut.',
                ]);
            }
        }

        return $ruangan;
    }

    private function authorizeKelasAccess(Kelas $kelas): void
    {
        $user = auth()->user();

        if ($user->isSuperAdmin() || $user->isAdmin() || $user->role === 'baak') {
            return;
        }

        $kelas->loadMissing(['mataKuliah.prodi', 'dosen.prodi']);

        if ($user->role === 'kaprodi') {
            if (
                (int) $user->dosen?->prodi_id !== (int) $kelas->mataKuliah?->prodi_id
                || (int) $user->dosen?->prodi_id !== (int) $kelas->dosen?->prodi_id
            ) {
                abort(response()->view('errors.403', ['message' => 'Anda tidak memiliki akses ke kelas ini.'], 403));
            }
        }
    }
}
