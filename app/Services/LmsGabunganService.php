<?php

namespace App\Services;

use App\Models\LmsKonten;
use App\Models\LmsTopik;
use App\Models\MataKuliah;
use App\Models\Pertemuan;
use Illuminate\Support\Collection;

/**
 * Menggabungkan LMS mata kuliah (Materi Lengkap + topik per pertemuan) ke halaman Materi kelas.
 */
class LmsGabunganService
{
    /**
     * @return array{materiLengkap: Collection, lmsPerPertemuan: Collection, lmsLainnya: Collection}
     */
    public function untuk(MataKuliah $mataKuliah, Collection $pertemuanList): array
    {
        $topik = LmsTopik::where('mata_kuliah_id', $mataKuliah->id)
            ->with('konten')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $nomorAda = $pertemuanList->pluck('pertemuan_ke')->map(fn ($n) => (int) $n)->all();

        return [
            'materiLengkap' => LmsKonten::where('mata_kuliah_id', $mataKuliah->id)->whereNull('topik_id')->orderBy('urutan')->orderBy('id')->get(),
            'lmsPerPertemuan' => $topik->filter(fn ($t) => $t->pertemuan_ke && in_array((int) $t->pertemuan_ke, $nomorAda, true))
                ->groupBy(fn ($t) => (int) $t->pertemuan_ke),
            // Topik tanpa nomor pertemuan atau di luar jumlah pertemuan kelas.
            'lmsLainnya' => $topik->reject(fn ($t) => $t->pertemuan_ke && in_array((int) $t->pertemuan_ke, $nomorAda, true))->values(),
        ];
    }

    /** Kelas belum berjadwal: tampilkan Pertemuan 1–16 tanpa tanggal agar materi LMS tetap terbaca. */
    public function slotSementara(int $jumlah = 16): Collection
    {
        return collect(range(1, $jumlah))->map(function ($n) {
            $p = new Pertemuan();
            $p->forceFill(['pertemuan_ke' => $n]);
            $p->setRelation('materiList', collect());

            return $p;
        });
    }
}
