<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Nilai extends Model
{
    use HasFactory;

    protected $table = 'nilai';

    protected $fillable = [
        'mahasiswa_id',
        'kelas_id',
        'nilai_tugas_kelas',
        'nilai_tugas_mandiri',
        'nilai_tugas',
        'nilai_uts',
        'nilai_uas',
        'nilai_angka',
        'nilai_huruf',
    ];

    protected $casts = [
        'nilai_tugas_kelas' => 'float',
        'nilai_tugas_mandiri' => 'float',
        'nilai_tugas' => 'float',
        'nilai_uts' => 'float',
        'nilai_uas' => 'float',
        'nilai_angka' => 'float',
    ];

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }
}
