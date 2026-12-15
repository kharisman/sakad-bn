<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\TahunAkademik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class MonitoringController extends Controller
{
    public function dashboard()
    {
        $prodi = $this->currentProdi();
        $activeYear = TahunAkademik::active();

        $stats = [
            'mahasiswa' => Mahasiswa::where('prodi_id', $prodi->id)->count(),
            'mahasiswa_aktif' => Mahasiswa::where('prodi_id', $prodi->id)->where('status', 'aktif')->count(),
            'dosen' => Dosen::where('prodi_id', $prodi->id)->count(),
            'mata_kuliah' => MataKuliah::where('prodi_id', $prodi->id)->count(),
            'kurikulum' => Kurikulum::where('prodi_id', $prodi->id)->count(),
            'kelas' => Kelas::whereHas('mataKuliah', fn ($query) => $query->where('prodi_id', $prodi->id))
                ->when($activeYear, fn ($query) => $query->where('tahun_akademik_id', $activeYear->id))
                ->count(),
        ];

        $mahasiswaByAngkatan = Mahasiswa::query()
            ->selectRaw('angkatan, count(*) as total')
            ->where('prodi_id', $prodi->id)
            ->groupBy('angkatan')
            ->orderByDesc('angkatan')
            ->get();

        $dosenList = Dosen::with('user')
            ->where('prodi_id', $prodi->id)
            ->withCount(['kelas', 'mahasiswaBimbingan'])
            ->get()
            ->sortBy(fn ($dosen) => $dosen->user->name ?? '')
            ->values();

        $kurikulumAktif = Kurikulum::withCount('mataKuliah')
            ->where('prodi_id', $prodi->id)
            ->where('status', 'aktif')
            ->orderByDesc('tahun_mulai')
            ->first();

        $recentKelas = Kelas::with(['mataKuliah', 'dosen.user', 'tahunAkademik'])
            ->withCount('krsDetail')
            ->whereHas('mataKuliah', fn ($query) => $query->where('prodi_id', $prodi->id))
            ->when($activeYear, fn ($query) => $query->where('tahun_akademik_id', $activeYear->id))
            ->latest()
            ->limit(8)
            ->get();

        return view('kaprodi.monitoring.dashboard', compact(
            'prodi',
            'activeYear',
            'stats',
            'mahasiswaByAngkatan',
            'dosenList',
            'kurikulumAktif',
            'recentKelas'
        ));
    }

    public function mahasiswa(Request $request)
    {
        $prodi = $this->currentProdi();

        $query = Mahasiswa::with(['user', 'dosenPa.user'])
            ->where('prodi_id', $prodi->id);

        if ($search = $request->get('search')) {
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('nim', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
            });
        }

        if ($angkatan = $request->get('angkatan')) {
            $query->where('angkatan', $angkatan);
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $mahasiswa = $query->orderBy('angkatan', 'desc')
            ->orderBy('nim')
            ->paginate(config('siakad.pagination', 15))
            ->withQueryString();

        $angkatanList = Mahasiswa::where('prodi_id', $prodi->id)
            ->distinct()
            ->pluck('angkatan')
            ->sortDesc()
            ->values();

        $dosenList = Dosen::with('user')
            ->where('prodi_id', $prodi->id)
            ->get()
            ->sortBy(fn ($dosen) => $dosen->user->name ?? '')
            ->values();

        return view('kaprodi.monitoring.mahasiswa', compact('prodi', 'mahasiswa', 'angkatanList', 'dosenList'));
    }

    public function updateDosenPa(Request $request, Mahasiswa $mahasiswa)
    {
        $prodi = $this->currentProdi();

        abort_unless((int) $mahasiswa->prodi_id === (int) $prodi->id, 403);

        $validated = $request->validate([
            'dosen_pa_id' => [
                'nullable',
                Rule::exists('dosen', 'id')->where(
                    fn ($query) => $query->where('prodi_id', $prodi->id)
                ),
            ],
        ], [
            'dosen_pa_id.exists' => 'Dosen PA harus berasal dari program studi Anda.',
        ]);

        $mahasiswa->update([
            'dosen_pa_id' => $validated['dosen_pa_id'] ?? null,
        ]);

        return back()->with(
            'success',
            ($validated['dosen_pa_id'] ?? null)
                ? 'Dosen PA mahasiswa berhasil diperbarui.'
                : 'Penugasan Dosen PA mahasiswa berhasil dihapus.'
        );
    }

    public function dosen(Request $request)
    {
        $prodi = $this->currentProdi();

        $query = Dosen::with('user')
            ->withCount(['kelas', 'mahasiswaBimbingan', 'cbtQuestionAssignments'])
            ->where('prodi_id', $prodi->id);

        if ($search = $request->get('search')) {
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('nidn', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
            });
        }

        $dosen = $query->get()
            ->sortBy(fn ($item) => $item->user->name ?? '')
            ->values();

        return view('kaprodi.monitoring.dosen', compact('prodi', 'dosen'));
    }

    public function kurikulum()
    {
        $prodi = $this->currentProdi();

        $kurikulum = Kurikulum::withCount('mataKuliah')
            ->where('prodi_id', $prodi->id)
            ->orderByDesc('tahun_mulai')
            ->orderBy('nama')
            ->get();

        return view('kaprodi.monitoring.kurikulum', compact('prodi', 'kurikulum'));
    }

    public function mataKuliah(Request $request)
    {
        $prodi = $this->currentProdi();

        $query = MataKuliah::with('kurikulum')
            ->withCount('kelas')
            ->where('prodi_id', $prodi->id);

        if ($search = $request->get('search')) {
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('kode_mk', 'like', "%{$search}%")
                    ->orWhere('nama_mk', 'like', "%{$search}%");
            });
        }

        if ($semester = $request->get('semester')) {
            $query->where('semester', $semester);
        }

        if ($kurikulumId = $request->get('kurikulum_id')) {
            $query->where('kurikulum_id', $kurikulumId);
        }

        $mataKuliah = $query->orderBy('semester')
            ->orderBy('kode_mk')
            ->paginate(config('siakad.pagination', 15))
            ->withQueryString();

        $kurikulumList = Kurikulum::where('prodi_id', $prodi->id)
            ->orderByDesc('tahun_mulai')
            ->orderBy('nama')
            ->get();

        return view('kaprodi.monitoring.mata-kuliah', compact('prodi', 'mataKuliah', 'kurikulumList'));
    }

    public function kelas(Request $request)
    {
        $prodi = $this->currentProdi();

        $query = Kelas::with(['mataKuliah', 'dosen.user', 'tahunAkademik'])
            ->withCount('krsDetail')
            ->whereHas('mataKuliah', fn ($mataKuliahQuery) => $mataKuliahQuery->where('prodi_id', $prodi->id));

        if ($tahunAkademikId = $request->get('tahun_akademik_id')) {
            $query->where('tahun_akademik_id', $tahunAkademikId);
        }

        if ($search = $request->get('search')) {
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('nama_kelas', 'like', "%{$search}%")
                    ->orWhereHas('mataKuliah', fn ($mataKuliahQuery) => $mataKuliahQuery
                        ->where('kode_mk', 'like', "%{$search}%")
                        ->orWhere('nama_mk', 'like', "%{$search}%"))
                    ->orWhereHas('dosen.user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
            });
        }

        $kelas = $query->orderByDesc('tahun_akademik_id')
            ->orderBy('nama_kelas')
            ->paginate(config('siakad.pagination', 15))
            ->withQueryString();

        $tahunAkademikList = TahunAkademik::orderByDesc('tahun')
            ->orderByDesc('semester')
            ->get();

        return view('kaprodi.monitoring.kelas', compact('prodi', 'kelas', 'tahunAkademikList'));
    }

    private function currentProdi()
    {
        $dosen = Auth::user()->dosen;

        if (! $dosen || ! $dosen->prodi) {
            abort(403, 'Akun kaprodi belum terhubung dengan data dosen/prodi.');
        }

        return $dosen->prodi;
    }
}
