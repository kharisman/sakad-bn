<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PmbSeleksi extends Model
{
    protected $table = 'pmb_seleksi';

    protected $fillable = [
        'pendaftar_id',
        'nilai_ujian',
        'hasil',
        'catatan',
        'tanggal_pengumuman',
    ];

    protected $casts = [
        'tanggal_pengumuman' => 'date',
        'nilai_ujian' => 'decimal:2',
    ];

    public function pendaftar()
    {
        return $this->belongsTo(PmbPendaftar::class, 'pendaftar_id');
    }
}
