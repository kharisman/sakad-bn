<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DokumenAkademikSementara extends Model
{
    public const JENIS_TRANSKRIP = 'transkrip_sementara';
    public const JENIS_IJAZAH = 'ijazah_sementara';

    protected $table = 'dokumen_akademik_sementara';

    protected $fillable = [
        'mahasiswa_id',
        'created_by',
        'jenis',
        'nomor_dokumen',
        'status',
        'tanggal_terbit',
        'tanggal_lulus',
        'nomor_sk_yudisium',
        'gelar',
        'judul_tugas_akhir',
        'catatan',
        'snapshot_nilai',
        'diterbitkan_at',
        'dibatalkan_at',
    ];

    protected $casts = [
        'tanggal_terbit' => 'date',
        'tanggal_lulus' => 'date',
        'snapshot_nilai' => 'array',
        'diterbitkan_at' => 'datetime',
        'dibatalkan_at' => 'datetime',
    ];

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }
}
