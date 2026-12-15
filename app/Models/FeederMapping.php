<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeederMapping extends Model
{
    use HasFactory;

    public const ENTITY_PRODI = 'prodi';
    public const ENTITY_DOSEN = 'dosen';
    public const ENTITY_MAHASISWA = 'mahasiswa';
    public const ENTITY_MATA_KULIAH = 'mata_kuliah';
    public const ENTITY_KELAS = 'kelas';
    public const ENTITY_KRS = 'krs';
    public const ENTITY_NILAI = 'nilai';

    public const ENTITY_LABELS = [
        self::ENTITY_PRODI => 'Program Studi',
        self::ENTITY_DOSEN => 'Dosen',
        self::ENTITY_MAHASISWA => 'Mahasiswa',
        self::ENTITY_MATA_KULIAH => 'Mata Kuliah',
        self::ENTITY_KELAS => 'Kelas Kuliah',
        self::ENTITY_KRS => 'Peserta KRS',
        self::ENTITY_NILAI => 'Nilai',
    ];

    protected $fillable = [
        'entity_type',
        'local_id',
        'feeder_id',
        'feeder_code',
        'metadata',
        'notes',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];
}
