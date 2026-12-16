<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Services\KrsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Tambah Kelas Massal: BAAK memilih prodi + angkatan, mencentang mata kuliah yang dibuka,
 * lalu membuat kelasnya sekaligus (satu dosen, nama kelas, kapasitas untuk semua).
 */
class KelasGenerateController extends Controller
{
    public function __construct(protected KrsService $krsService) {}

    public function create(Request $request)
    {
        $ta = TahunAkademik::where('is_active', true)->first();
        if (!$ta) {
            return redirect()->route('admin.kelas.index')->with('error', 'Belum ada tahun akademik aktif.');
        }

        $prodiList = Prodi::orderBy('nama')->get();
        $prodiId = (int) $request->query('prodi_id');
        $angkatanList = $prodiId
            ? Mahasiswa::where('prodi_id', $prodiId)->where('status', 'aktif')
                ->selectRaw('angkatan, COUNT(*) as jumlah')->groupBy('angkatan')->orderByDesc('angkatan')->get()
            : collect();
        $angkatan = (int) $request->query('angkatan');
        $jumlahMhs = (int) ($angkatanList->firstWhere('angkatan', $angkatan)->jumlah ?? 0);

        $semesterOtomatis = $angkatan ? $this->krsService->getSemesterBerjalan(tap(new Mahasiswa(), fn ($m) => $m->angkatan = $angkatan), $ta) : null;
        $semester = (int) ($request->query('semester') ?: $semesterOtomatis);

        $mataKuliah = collect();
        $sudahAda = [];
        if ($prodiId && $semester) {
            $mataKuliah = MataKuliah::where('prodi_id', $prodiId)->where('semester', $semester)->orderBy('kode_mk')->get();
            $sudahAda = Kelas::whereIn('mata_kuliah_id', $mataKuliah->pluck('id'))
                ->where('tahun_akademik_id', $ta->id)
                ->get()->groupBy('mata_kuliah_id')
                ->map(fn ($k) => $k->pluck('nama_kelas')->implode(', '))
                ->all();
        }

        $dosen = Dosen::with('user')->whereHas('user')->get()->sortBy(fn ($d) => $d->user->name ?? '');

        return view('admin.kelas.generate', compact(
            'ta', 'prodiList', 'prodiId', 'angkatanList', 'angkatan', 'jumlahMhs',
            'semester', 'semesterOtomatis', 'mataKuliah', 'sudahAda', 'dosen'
        ));
    }

    public function store(Request $request)
    {
        $ta = TahunAkademik::where('is_active', true)->firstOrFail();

        $data = $request->validate([
            'prodi_id' => 'required|exists:prodi,id',
            'mk' => 'required|array|min:1',
            'mk.*' => ['integer', Rule::exists('mata_kuliah', 'id')->where('prodi_id', $request->input('prodi_id'))],
            'nama_kelas' => 'array',
            'nama_kelas.*' => 'nullable|string|max:10',
            'dosen' => 'array',
            'dosen.*' => 'nullable|exists:dosen,id',
            'kapasitas' => 'array',
            'kapasitas.*' => 'nullable|integer|min:1|max:1000',
        ], [
            'mk.required' => 'Centang minimal satu mata kuliah.',
        ]);

        $tanpaDosen = collect($data['mk'])->reject(fn ($id) => !empty($data['dosen'][$id]) && !empty($data['kapasitas'][$id]) && trim($data['nama_kelas'][$id] ?? '') !== '');
        if ($tanpaDosen->isNotEmpty()) {
            $nama = MataKuliah::whereIn('id', $tanpaDosen)->pluck('kode_mk')->implode(', ');
            return back()->withInput()->withErrors(['dosen' => "Isi nama kelas, dosen, dan kapasitas untuk mata kuliah yang dicentang: {$nama}."]);
        }

        $dibuat = 0;
        $dilewati = 0;
        DB::transaction(function () use ($data, $ta, &$dibuat, &$dilewati) {
            foreach (array_unique($data['mk']) as $mkId) {
                $ada = Kelas::where('mata_kuliah_id', $mkId)->where('tahun_akademik_id', $ta->id)
                    ->where('nama_kelas', trim($data['nama_kelas'][$mkId]))->exists();
                if ($ada) {
                    $dilewati++;
                    continue;
                }
                Kelas::create([
                    'mata_kuliah_id' => $mkId,
                    'dosen_id' => $data['dosen'][$mkId],
                    'tahun_akademik_id' => $ta->id,
                    'nama_kelas' => trim($data['nama_kelas'][$mkId]),
                    'kapasitas' => $data['kapasitas'][$mkId],
                ]);
                $dibuat++;
            }
        });

        $pesan = "{$dibuat} kelas dibuat.";
        if ($dilewati) {
            $pesan .= " {$dilewati} dilewati karena kelas dengan nama yang sama sudah ada.";
        }

        return back()->with('success', $pesan);
    }
}
