<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use Illuminate\Support\Facades\DB;

/**
 * Membuat kelas otomatis (1 kelas per mata kuliah) untuk semester yang sedang
 * ditempuh mahasiswa aktif di tahun akademik aktif, agar KRS otomatis terisi.
 */
class KelasGeneratorService
{
    public function __construct(
        protected AkademikService $akademikService,
        protected KrsService $krsService,
    ) {}

    /**
     * Rencana per prodi: [prodi, groups => [[semester, jumlah_mhs, mk_baru[], mk_ada[]]], tanpa_mk => [semester => jumlah]]
     */
    public function plan(TahunAkademik $ta): array
    {
        $default = (int) config('siakad.kelas_kapasitas_default', 40);
        $hasil = [];

        $mahasiswa = Mahasiswa::where('status', 'aktif')->get(['id', 'prodi_id', 'angkatan']);
        $perProdi = $mahasiswa->groupBy('prodi_id');

        foreach (Prodi::orderBy('nama')->get() as $prodi) {
            $mhs = $perProdi->get($prodi->id, collect());
            if ($mhs->isEmpty()) {
                continue;
            }

            $kelompok = $mhs->groupBy(fn ($m) => $this->krsService->getSemesterBerjalan($m, $ta))->sortKeys();
            $perSemester = $kelompok->map->count();

            $groups = [];
            $tanpaMk = [];
            foreach ($perSemester as $semester => $jumlah) {
                $mkList = MataKuliah::where('prodi_id', $prodi->id)
                    ->where('semester', $semester)
                    ->orderBy('kode_mk')
                    ->get();

                if ($mkList->isEmpty()) {
                    $tanpaMk[$semester] = $jumlah;
                    continue;
                }

                $sudahAda = Kelas::whereIn('mata_kuliah_id', $mkList->pluck('id'))
                    ->where(fn ($q) => $q->where('tahun_akademik_id', $ta->id)->orWhereNull('tahun_akademik_id'))
                    ->pluck('mata_kuliah_id')
                    ->unique()
                    ->all();

                $groups[] = [
                    'semester' => (int) $semester,
                    'jumlah_mahasiswa' => $jumlah,
                    'angkatan' => $kelompok[$semester]->pluck('angkatan')->unique()->sort()->values()->all(),
                    'kapasitas' => max($default, $jumlah),
                    'mk_baru' => $mkList->reject(fn ($mk) => in_array($mk->id, $sudahAda))->values(),
                    'mk_ada' => $mkList->filter(fn ($mk) => in_array($mk->id, $sudahAda))->values(),
                ];
            }

            $hasil[] = ['prodi' => $prodi, 'groups' => $groups, 'tanpa_mk' => $tanpaMk];
        }

        return $hasil;
    }

    /**
     * @param array<int,int> $dosenPerProdi prodi_id => dosen_id
     * @param int[]|null $mkDipilih hanya mata kuliah ini yang dibuka (null = semua)
     * @return int jumlah kelas dibuat
     */
    public function generate(TahunAkademik $ta, array $dosenPerProdi, string $namaKelas = 'A', ?array $mkDipilih = null): int
    {
        $plan = $this->plan($ta);
        $mkDipilih = $mkDipilih === null ? null : array_map('intval', $mkDipilih);

        return DB::transaction(function () use ($plan, $ta, $dosenPerProdi, $namaKelas, $mkDipilih) {
            $dibuat = 0;
            foreach ($plan as $p) {
                $dosenId = $dosenPerProdi[$p['prodi']->id] ?? null;
                if (!$dosenId) {
                    continue;
                }
                foreach ($p['groups'] as $g) {
                    foreach ($g['mk_baru'] as $mk) {
                        if ($mkDipilih !== null && !in_array((int) $mk->id, $mkDipilih, true)) {
                            continue;
                        }
                        Kelas::create([
                            'mata_kuliah_id' => $mk->id,
                            'dosen_id' => $dosenId,
                            'tahun_akademik_id' => $ta->id,
                            'nama_kelas' => $namaKelas,
                            'kapasitas' => $g['kapasitas'],
                        ]);
                        $dibuat++;
                    }
                }
            }

            return $dibuat;
        });
    }
}
