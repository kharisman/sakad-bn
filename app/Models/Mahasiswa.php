<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mahasiswa extends Model
{
    use HasFactory;

    protected $table = 'mahasiswa';

    protected $fillable = [
        'user_id',
        'nim',
        'prodi_id',
        'dosen_pa_id',
        'angkatan',
        'status',
        'saldo',
        'biaya_semester',
    ];

    protected $casts = [
        'saldo' => 'decimal:2',
        'biaya_semester' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class);
    }

    public function dosenPa()
    {
        return $this->belongsTo(Dosen::class, 'dosen_pa_id');
    }

    public function krs()
    {
        return $this->hasMany(Krs::class);
    }

    public function nilai()
    {
        return $this->hasMany(Nilai::class);
    }

    public function dokumenAkademikSementara()
    {
        return $this->hasMany(DokumenAkademikSementara::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'aktif';
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    public function hasSaldoMinimum(): bool
    {
        return (float) $this->biaya_semester > 0
            && (float) $this->saldo >= (float) $this->biaya_semester;
    }

    public function pembayaranSemester()
    {
        return $this->hasMany(PembayaranSemester::class);
    }

    public function presensi()
    {
        return $this->hasMany(Presensi::class);
    }

    public function tugasSubmissions()
    {
        return $this->hasMany(TugasSubmission::class);
    }
}
