<?php

namespace App\Services;

use App\Models\CbtMinimalSetting;
use App\Models\GradeScale;
use App\Models\Kelas;
use App\Models\Nilai;
use Illuminate\Support\Facades\DB;

class PenilaianService
{
    public function inputNilai($mahasiswaId, $kelasId, $nilaiAngka)
    {
        // Cari konversi
        $konversi = $this->getNilaiHuruf($nilaiAngka);

        return Nilai::updateOrCreate(
            [
                'mahasiswa_id' => $mahasiswaId,
                'kelas_id' => $kelasId,
            ],
            [
                'nilai_angka' => $nilaiAngka,
                'nilai_huruf' => $konversi['huruf'],
            ]
        );
    }

    public function inputNilaiKomponen($mahasiswaId, $kelasId, array $komponen)
    {
        $kelas = Kelas::with('mataKuliah')->findOrFail($kelasId);
        $hasil = $this->hitungNilaiAkhir($kelas->mataKuliah, $komponen);
        $konversi = is_null($hasil['nilai_angka'])
            ? ['huruf' => null, 'bobot' => 0]
            : $this->getNilaiHuruf($hasil['nilai_angka']);

        return Nilai::updateOrCreate(
            [
                'mahasiswa_id' => $mahasiswaId,
                'kelas_id' => $kelasId,
            ],
            [
                'nilai_tugas_kelas' => $hasil['komponen']['tugas_kelas'],
                'nilai_tugas_mandiri' => $this->normalizeNilai($komponen['tugas_mandiri'] ?? null),
                'nilai_tugas' => $hasil['nilai_tugas'],
                'nilai_uts' => $hasil['komponen']['uts'],
                'nilai_uas' => $hasil['komponen']['uas'],
                'nilai_angka' => $hasil['nilai_angka'],
                'nilai_huruf' => $konversi['huruf'],
            ]
        );
    }

    private function getNilaiHuruf($angka)
    {
        return GradeScale::forScore((float) $angka);
    }

    public function bulkInputNilai($kelasId, array $dataNilai)
    {
        return DB::transaction(function () use ($kelasId, $dataNilai) {
            $updated = 0;
            foreach ($dataNilai as $mahasiswaId => $nilaiAngka) {
                if (is_null($nilaiAngka)) {
                    continue;
                }

                $this->inputNilai($mahasiswaId, $kelasId, $nilaiAngka);
                $updated++;
            }

            return $updated;
        });
    }

    public function bulkInputNilaiKomponen($kelasId, array $dataNilai)
    {
        return DB::transaction(function () use ($kelasId, $dataNilai) {
            $updated = 0;

            foreach ($dataNilai as $mahasiswaId => $komponen) {
                if (! $this->hasAnyKomponen($komponen)) {
                    continue;
                }

                $this->inputNilaiKomponen($mahasiswaId, $kelasId, $komponen);
                $updated++;
            }

            return $updated;
        });
    }

    private function hitungNilaiAkhir($mataKuliah, array $komponen): array
    {
        $bobot = $mataKuliah->bobot_penilaian;

        $tugasKelas = $this->resolveNilaiKomponen($mataKuliah, $komponen, 'tugas_kelas');
        $tugasMandiri = $this->normalizeNilai($komponen['tugas_mandiri'] ?? null);
        $uts = $this->resolveNilaiKomponen($mataKuliah, $komponen, 'uts');
        $uas = $this->resolveNilaiKomponen($mataKuliah, $komponen, 'uas');

        $nilaiTugas = null;
        if (! is_null($tugasKelas) || ! is_null($tugasMandiri)) {
            $nilaiTugas = round(
                (($tugasKelas ?? 0) * ($bobot['tugas_kelas'] / 100)) +
                (($tugasMandiri ?? 0) * ($bobot['tugas_mandiri'] / 100)),
                2
            );
        }

        $nilaiAkhir = null;
        if (! is_null($nilaiTugas) || ! is_null($uts) || ! is_null($uas)) {
            $nilaiAkhir = round(
                (($nilaiTugas ?? 0) * ($bobot['tugas'] / 100)) +
                (($uts ?? 0) * ($bobot['uts'] / 100)) +
                (($uas ?? 0) * ($bobot['uas'] / 100)),
                2
            );
        }

        return [
            'komponen' => [
                'tugas_kelas' => $tugasKelas,
                'uts' => $uts,
                'uas' => $uas,
            ],
            'nilai_tugas' => $nilaiTugas,
            'nilai_angka' => $nilaiAkhir,
        ];
    }

    private function resolveNilaiKomponen($mataKuliah, array $komponen, string $key): ?float
    {
        $cbt = $this->normalizeNilai($komponen["{$key}_cbt"] ?? null);
        $praktik = $this->normalizeNilai($komponen["{$key}_praktik"] ?? null);

        if (! is_null($cbt) || ! is_null($praktik)) {
            $bobot = CbtMinimalSetting::weightFor($mataKuliah, $key);

            return round(
                (($cbt ?? 0) * ($bobot['cbt'] / 100)) +
                (($praktik ?? 0) * ($bobot['praktik'] / 100)),
                2
            );
        }

        return $this->normalizeNilai($komponen[$key] ?? null);
    }

    private function normalizeNilai($nilai): ?float
    {
        return $nilai === '' || is_null($nilai) ? null : (float) $nilai;
    }

    private function hasAnyKomponen(array $komponen): bool
    {
        foreach (['tugas_kelas', 'tugas_kelas_cbt', 'tugas_kelas_praktik', 'tugas_mandiri', 'uts', 'uts_cbt', 'uts_praktik', 'uas', 'uas_cbt', 'uas_praktik'] as $key) {
            if (array_key_exists($key, $komponen) && $komponen[$key] !== '' && ! is_null($komponen[$key])) {
                return true;
            }
        }

        return false;
    }
}
