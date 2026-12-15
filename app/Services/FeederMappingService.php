<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\FeederMapping;
use App\Models\Kelas;
use App\Models\KrsDetail;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Nilai;
use App\Models\Prodi;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class FeederMappingService
{
    public function rows(string $entity): EloquentCollection
    {
        return match ($entity) {
            FeederMapping::ENTITY_PRODI => Prodi::orderBy('nama')->get(),
            FeederMapping::ENTITY_DOSEN => Dosen::with(['user', 'prodi'])->get()->sortBy(fn($d) => $d->user->name ?? '')->values(),
            FeederMapping::ENTITY_MAHASISWA => Mahasiswa::with(['user', 'prodi'])->orderBy('nim')->get(),
            FeederMapping::ENTITY_MATA_KULIAH => MataKuliah::with('prodi')->orderBy('kode_mk')->get(),
            FeederMapping::ENTITY_KELAS => Kelas::with(['mataKuliah.prodi', 'dosen.user', 'tahunAkademik'])->orderByDesc('id')->get(),
            FeederMapping::ENTITY_KRS => KrsDetail::with(['krs.mahasiswa.user', 'krs.tahunAkademik', 'kelas.mataKuliah'])->orderByDesc('id')->get(),
            FeederMapping::ENTITY_NILAI => Nilai::with(['mahasiswa.user', 'kelas.mataKuliah'])->orderByDesc('id')->get(),
            default => collect(),
        };
    }

    public function mappingsFor(string $entity, Collection $rows): Collection
    {
        return FeederMapping::where('entity_type', $entity)
            ->whereIn('local_id', $rows->pluck('id'))
            ->get()
            ->keyBy('local_id');
    }

    public function payload(string $entity): array
    {
        $rows = $this->rows($entity);
        $mappings = $this->mappingsFor($entity, $rows);

        return $rows->map(fn($row) => $this->payloadRow($entity, $row, $mappings->get($row->id)))->values()->toArray();
    }

    public function payloadRow(string $entity, $row, ?FeederMapping $mapping): array
    {
        $base = [
            'entity' => $entity,
            'local_id' => $row->id,
            'feeder_id' => $mapping?->feeder_id,
            'feeder_code' => $mapping?->feeder_code,
        ];

        return $base + match ($entity) {
            FeederMapping::ENTITY_PRODI => [
                'nama_program_studi' => $row->nama,
            ],
            FeederMapping::ENTITY_DOSEN => [
                'nidn' => $row->nidn,
                'nama_dosen' => $row->user?->name,
                'prodi_feeder_id' => $this->mappingId(FeederMapping::ENTITY_PRODI, $row->prodi_id),
            ],
            FeederMapping::ENTITY_MAHASISWA => [
                'nim' => $row->nim,
                'nama_mahasiswa' => $row->user?->name,
                'angkatan' => $row->angkatan,
                'status' => $row->status,
                'prodi_feeder_id' => $this->mappingId(FeederMapping::ENTITY_PRODI, $row->prodi_id),
            ],
            FeederMapping::ENTITY_MATA_KULIAH => [
                'kode_mata_kuliah' => $row->kode_mk,
                'nama_mata_kuliah' => $row->nama_mk,
                'sks' => $row->sks,
                'semester' => $row->semester,
                'jenis_mk' => $row->jenis_mk,
                'prodi_feeder_id' => $this->mappingId(FeederMapping::ENTITY_PRODI, $row->prodi_id),
            ],
            FeederMapping::ENTITY_KELAS => [
                'nama_kelas' => $row->nama_kelas,
                'tahun_akademik' => $row->tahunAkademik?->display_name,
                'mata_kuliah_feeder_id' => $this->mappingId(FeederMapping::ENTITY_MATA_KULIAH, $row->mata_kuliah_id),
                'dosen_feeder_id' => $this->mappingId(FeederMapping::ENTITY_DOSEN, $row->dosen_id),
            ],
            FeederMapping::ENTITY_KRS => [
                'mahasiswa_feeder_id' => $this->mappingId(FeederMapping::ENTITY_MAHASISWA, $row->krs?->mahasiswa_id),
                'kelas_feeder_id' => $this->mappingId(FeederMapping::ENTITY_KELAS, $row->kelas_id),
                'nim' => $row->krs?->mahasiswa?->nim,
                'mata_kuliah' => $row->kelas?->mataKuliah?->kode_mk,
                'tahun_akademik' => $row->krs?->tahunAkademik?->display_name,
            ],
            FeederMapping::ENTITY_NILAI => [
                'mahasiswa_feeder_id' => $this->mappingId(FeederMapping::ENTITY_MAHASISWA, $row->mahasiswa_id),
                'kelas_feeder_id' => $this->mappingId(FeederMapping::ENTITY_KELAS, $row->kelas_id),
                'nim' => $row->mahasiswa?->nim,
                'mata_kuliah' => $row->kelas?->mataKuliah?->kode_mk,
                'nilai_angka' => $row->nilai_angka,
                'nilai_huruf' => $row->nilai_huruf,
            ],
            default => [],
        };
    }

    private function mappingId(string $entity, ?int $localId): ?string
    {
        if (!$localId) {
            return null;
        }

        return FeederMapping::where('entity_type', $entity)
            ->where('local_id', $localId)
            ->value('feeder_id');
    }
}
