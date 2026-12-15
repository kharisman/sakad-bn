<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PmbBerkas extends Model
{
    protected $table = 'pmb_berkas';

    protected $fillable = [
        'pendaftar_id',
        'jenis_berkas',
        'file_path',
        'status_verifikasi',
        'catatan'
    ];

    public function pendaftar()
    {
        return $this->belongsTo(PmbPendaftar::class);
    }
}
