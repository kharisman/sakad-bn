<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicDataController extends Controller
{
    private const MODULES = ['mahasiswa', 'dosen', 'kurikulum', 'mata-kuliah', 'kelas', 'krs'];

    public function index(Request $request): View
    {
        $module = in_array($request->string('module')->toString(), self::MODULES, true)
            ? $request->string('module')->toString()
            : 'mahasiswa';

        $search = $request->string('search')->trim()->toString();
        $query = $this->queryFor($module, $search);

        $rows = $query->paginate(config('siakad.pagination', 15))->withQueryString();
        $counts = collect(self::MODULES)->mapWithKeys(fn (string $item) => [
            $item => $this->queryFor($item)->count(),
        ]);

        return view('academic-data.index', compact('module', 'rows', 'counts', 'search'));
    }

    private function queryFor(string $module, string $search = ''): Builder
    {
        $query = match ($module) {
            'dosen' => Dosen::with(['user', 'prodi'])->orderBy('nidn'),
            'kurikulum' => Kurikulum::with('prodi')->orderByDesc('tahun_mulai'),
            'mata-kuliah' => MataKuliah::with(['prodi', 'kurikulum'])->orderBy('kode_mk'),
            'kelas' => Kelas::with(['mataKuliah.prodi', 'dosen.user', 'tahunAkademik', 'jadwal.ruang'])->latest(),
            'krs' => Krs::with(['mahasiswa.user', 'mahasiswa.prodi', 'tahunAkademik'])->latest(),
            default => Mahasiswa::with(['user', 'prodi'])->orderBy('nim'),
        };

        return $query;
    }

    private function applyScope(Builder $query, string $module): void
    {
        $user = auth()->user();

        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return;
        }

        if ($user->role === 'kaprodi') {
            $prodiId = $user->dosen?->prodi_id;
            abort_unless($prodiId, 403, 'Akun kaprodi belum terhubung dengan program studi.');
            match ($module) {
                'kelas' => $query->whereHas('mataKuliah', fn (Builder $q) => $q->where('prodi_id', $prodiId)),
                'krs' => $query->whereHas('mahasiswa', fn (Builder $q) => $q->where('prodi_id', $prodiId)),
                default => $query->where('prodi_id', $prodiId),
            };
        }
    }

    private function applySearch(Builder $query, string $module, string $search): void
    {
        match ($module) {
            'mahasiswa' => $query->where(fn (Builder $q) => $q
                ->where('nim', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))),
            'dosen' => $query->where(fn (Builder $q) => $q
                ->where('nidn', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))),
            'kurikulum' => $query->where(fn (Builder $q) => $q
                ->where('kode', 'like', "%{$search}%")->orWhere('nama', 'like', "%{$search}%")),
            'mata-kuliah' => $query->where(fn (Builder $q) => $q
                ->where('kode_mk', 'like', "%{$search}%")->orWhere('nama_mk', 'like', "%{$search}%")),
            'kelas' => $query->where(fn (Builder $q) => $q
                ->where('nama_kelas', 'like', "%{$search}%")
                ->orWhereHas('mataKuliah', fn (Builder $mk) => $mk->where('nama_mk', 'like', "%{$search}%"))),
            'krs' => $query->whereHas('mahasiswa', fn (Builder $q) => $q
                ->where('nim', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))),
        };
    }
}
