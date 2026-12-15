<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MataKuliah extends Model
{
    use HasFactory;

    protected $table = 'mata_kuliah';

    protected $fillable = [
        'kode_mk',
        'nama_mk',
        'sks',
        'semester',
        'prodi_id',
        'kurikulum_id',
        'jenis_mk',
        'bobot_tugas',
        'bobot_uts',
        'bobot_uas',
        'bobot_tugas_kelas',
        'bobot_tugas_mandiri',
    ];

    protected $casts = [
        'bobot_tugas' => 'float',
        'bobot_uts' => 'float',
        'bobot_uas' => 'float',
        'bobot_tugas_kelas' => 'float',
        'bobot_tugas_mandiri' => 'float',
    ];

    public function getJenisMkLabelAttribute(): string
    {
        return match ($this->jenis_mk) {
            'praktik' => 'Praktik',
            'praktikum' => 'Praktikum',
            default => 'Teori',
        };
    }

    public function getBobotPenilaianAttribute(): array
    {
        return [
            'tugas' => $this->bobot_tugas ?? 40,
            'uts' => $this->bobot_uts ?? 30,
            'uas' => $this->bobot_uas ?? 30,
            'tugas_kelas' => $this->bobot_tugas_kelas ?? (in_array($this->jenis_mk, ['praktik', 'praktikum'], true) ? 40 : 60),
            'tugas_mandiri' => $this->bobot_tugas_mandiri ?? (in_array($this->jenis_mk, ['praktik', 'praktikum'], true) ? 60 : 40),
        ];
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class);
    }

    public function kurikulum()
    {
        return $this->belongsTo(Kurikulum::class);
    }

    public function kelas()
    {
        return $this->hasMany(Kelas::class);
    }

    public function cbtMinimalSettings()
    {
        return $this->hasMany(CbtMinimalSetting::class);
    }

    public function cbtQuestionAssignments()
    {
        return $this->hasMany(CbtQuestionAssignment::class);
    }

    public function lmsTopik()
    {
        return $this->hasMany(LmsTopik::class);
    }

    public function lmsKonten()
    {
        return $this->hasMany(LmsKonten::class);
    }
}
