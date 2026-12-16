<?php

namespace App\Services;

use App\Exceptions\KrsException;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\TahunAkademik;
use Illuminate\Support\Facades\DB;

class KrsService
{
    protected AkademikService $akademikService;
    protected AkademikCalculationService $calculationService;

    public function __construct(
        AkademikService $akademikService,
        AkademikCalculationService $calculationService
    ) {
        $this->akademikService = $akademikService;
        $this->calculationService = $calculationService;
    }

    public function getActiveKrsOrNew(Mahasiswa $mahasiswa)
    {
        // Use cached Tahun Akademik from AkademikService
        $tahunAktif = $this->akademikService->getActiveTahun();
        if (!$tahunAktif) {
            throw KrsException::noActiveSemester();
        }

        return Krs::firstOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->id,
                'tahun_akademik_id' => $tahunAktif->id
            ],
            ['status' => 'draft']
        );
    }

    public function getSemesterBerjalan(Mahasiswa $mahasiswa, ?TahunAkademik $tahunAkademik = null): int
    {
        $tahunAkademik ??= $this->akademikService->getActiveTahun();
        if (!$tahunAkademik) {
            throw KrsException::noActiveSemester();
        }

        preg_match('/\d{4}/', (string) $tahunAkademik->tahun, $matches);
        $tahunMulai = (int) ($matches[0] ?? now()->year);
        $angkatan = (int) $mahasiswa->angkatan;
        $semesterOffset = strtolower((string) $tahunAkademik->semester) === 'genap' ? 2 : 1;
        $semester = (($tahunMulai - $angkatan) * 2) + $semesterOffset;

        return max(1, min(14, $semester));
    }

    public function syncAutomaticKrsDetails(Krs $krs): array
    {
        if ($krs->status !== 'draft') {
            return ['added' => 0, 'removed' => 0, 'missing' => []];
        }

        return DB::transaction(function () use ($krs) {
            $krs->loadMissing('mahasiswa', 'tahunAkademik');

            $semester = $this->getSemesterBerjalan($krs->mahasiswa, $krs->tahunAkademik);
            $mataKuliah = MataKuliah::where('prodi_id', $krs->mahasiswa->prodi_id)
                ->where('semester', $semester)
                ->orderBy('kode_mk')
                ->get();

            $targetKelas = collect();
            $missing = [];
            $sudahDiambil = $krs->krsDetail()->pluck('kelas_id')->all();

            foreach ($mataKuliah as $mk) {
                $daftarKelas = Kelas::withCount('krsDetail')
                    ->where('mata_kuliah_id', $mk->id)
                    ->where(function ($q) use ($krs) {
                        $q->where('tahun_akademik_id', $krs->tahun_akademik_id)
                            ->orWhereNull('tahun_akademik_id');
                    })
                    ->orderByRaw('tahun_akademik_id IS NULL')
                    ->orderBy('nama_kelas')
                    ->get();

                // Tidak ada kelas = mata kuliah tidak dibuka BAAK semester ini: lewati tanpa peringatan.
                if ($daftarKelas->isEmpty()) {
                    continue;
                }

                // Pertahankan kelas yang sudah diambil (walau kini penuh), selain itu kelas pertama yang masih ada kursi.
                $kelas = $daftarKelas->first(fn($kelas) => in_array((int) $kelas->id, array_map('intval', $sudahDiambil), true))
                    ?? $daftarKelas->first(fn($kelas) => $kelas->krs_detail_count < $kelas->kapasitas);

                if ($kelas) {
                    $targetKelas->push($kelas);
                } else {
                    $missing[] = $mk->kode_mk . ' - ' . $mk->nama_mk . ' (kelas penuh)';
                }
            }

            $targetKelasIds = $targetKelas->pluck('id')->all();
            $removed = $krs->krsDetail()
                ->whereNotIn('kelas_id', $targetKelasIds)
                ->delete();

            $existingKelasIds = $krs->krsDetail()->pluck('kelas_id')->all();
            $added = 0;

            foreach ($targetKelasIds as $kelasId) {
                if (in_array($kelasId, $existingKelasIds, true)) {
                    continue;
                }

                KrsDetail::create([
                    'krs_id' => $krs->id,
                    'kelas_id' => $kelasId,
                ]);
                $added++;
            }

            $krs->unsetRelation('krsDetail');

            return [
                'added' => $added,
                'removed' => $removed,
                'missing' => $missing,
            ];
        });
    }

    /**
     * Calculate max SKS based on last semester's IPS
     */
    public function getMaxSksForMahasiswa(Mahasiswa $mahasiswa): int
    {
        // Get IPS history to find last semester's IPS
        $ipsHistory = $this->calculationService->getIPSHistory($mahasiswa);
        
        // Filter only semesters with actual grades (IPS > 0)
        $semestersWithGrades = $ipsHistory->filter(fn($s) => $s['ips'] > 0);
        
        if ($semestersWithGrades->isEmpty()) {
            // New student (semester 1) - use default max SKS
            return config('siakad.maks_sks.default', 24);
        }

        // Get the last semester's IPS
        $lastSemester = $semestersWithGrades->last();
        $lastIps = $lastSemester['ips'] ?? 0;

        // Calculate max SKS based on IPS using rules from config
        return $this->calculationService->getMaxSKS($lastIps);
    }

    public function addKelas(Krs $krs, $kelasId)
    {
        return DB::transaction(function () use ($krs, $kelasId) {
            if ($krs->status !== 'draft') {
                throw KrsException::alreadySubmitted();
            }

            $this->ensureSaldoMinimum($krs->mahasiswa);

            $kelas = Kelas::with('mataKuliah')->findOrFail($kelasId);
            
            // 1. Cek Kapasitas
            $terisi = KrsDetail::where('kelas_id', $kelasId)->count();
            if ($terisi >= $kelas->kapasitas) {
                throw KrsException::classFull($kelas->nama_kelas, $kelas->kapasitas);
            }

            // 2. Cek apakah mata kuliah sudah diambil di KRS ini (beda kelas)
            $mkTaken = $krs->krsDetail()->whereHas('kelas', function($q) use ($kelas) {
                $q->where('mata_kuliah_id', $kelas->mata_kuliah_id);
            })->exists();

            if ($mkTaken) {
                throw KrsException::courseAlreadyTaken($kelas->mataKuliah->nama_mk);
            }

            // 3. Cek Batas SKS berdasarkan IPS semester lalu
            $sksSaatIni = $krs->krsDetail->sum(fn($detail) => $detail->kelas->mataKuliah->sks);
            $sksBaru = $kelas->mataKuliah->sks;
            
            // Get mahasiswa from KRS and calculate max SKS based on IPS
            $mahasiswa = $krs->mahasiswa;
            $maxSks = $this->getMaxSksForMahasiswa($mahasiswa);

            if (($sksSaatIni + $sksBaru) > $maxSks) {
                throw KrsException::sksLimitExceeded($sksSaatIni, $sksBaru, $maxSks);
            }

            // Add
            return KrsDetail::create([
                'krs_id' => $krs->id,
                'kelas_id' => $kelasId
            ]);
        });
    }

    public function removeKelas(Krs $krs, $detailId)
    {
        if ($krs->status !== 'draft') {
            throw KrsException::locked();
        }

        $detail = $krs->krsDetail()->findOrFail($detailId);
        $detail->delete();
    }

    public function submitKrs(Krs $krs)
    {
        $this->syncAutomaticKrsDetails($krs);

        if ($krs->krsDetail()->count() === 0) {
            throw KrsException::emptyKrs();
        }

        DB::transaction(function () use ($krs) {
            $krs->refresh();
            if ($krs->status !== 'draft') {
                throw KrsException::alreadySubmitted();
            }

            $this->deductSaldoIfNeeded($krs);
            $krs->update(['status' => 'pending']);
        });
    }

    public function approveKrs(Krs $krs)
    {
        if ($krs->status !== 'pending') {
            throw KrsException::invalidStatus($krs->status, 'pending');
        }
        $krs->update(['status' => 'approved']);
    }

    public function rejectKrs(Krs $krs)
    {
        if ($krs->status !== 'pending') {
            throw KrsException::invalidStatus($krs->status, 'pending');
        }
        $krs->update(['status' => 'rejected']);
    }

    public function activateKrs(Krs $krs): void
    {
        DB::transaction(function () use ($krs) {
            $krs->refresh();

            if ($krs->status !== 'approved') {
                throw KrsException::invalidStatus($krs->status, 'approved');
            }

            if ($krs->isActivated()) {
                throw KrsException::alreadyActivated();
            }

            $this->deductSaldoIfNeeded($krs);
            $krs->update(['activated_at' => now()]);
        });
    }

    private function deductSaldoIfNeeded(Krs $krs): void
    {
        $lockedKrs = Krs::whereKey($krs->id)->lockForUpdate()->firstOrFail();
        if ($lockedKrs->isSaldoDeducted()) {
            return;
        }

        $mahasiswa = $lockedKrs->mahasiswa()->lockForUpdate()->firstOrFail();
        $this->ensureSaldoMinimum($mahasiswa);

        $mahasiswa->decrement('saldo', (float) $mahasiswa->biaya_semester);
        $lockedKrs->update(['saldo_deducted_at' => now()]);
        $krs->forceFill(['saldo_deducted_at' => $lockedKrs->saldo_deducted_at]);
    }

    public function ensureSaldoMinimum(Mahasiswa $mahasiswa): void
    {
        if (! $mahasiswa->hasSaldoMinimum()) {
            throw KrsException::insufficientBalance(
                (float) $mahasiswa->saldo,
                (float) $mahasiswa->biaya_semester
            );
        }
    }
}
