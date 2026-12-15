<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Krs extends Model
{
    use HasFactory;

    protected $table = 'krs';

    protected $fillable = [
        'mahasiswa_id',
        'tahun_akademik_id',
        'status',
        'catatan',
        'activated_at',
        'saldo_deducted_at',
    ];

    protected $casts = [
        'activated_at' => 'datetime',
        'saldo_deducted_at' => 'datetime',
    ];

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function tahunAkademik()
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function krsDetail()
    {
        return $this->hasMany(KrsDetail::class);
    }

    public function isActivated(): bool
    {
        return ! is_null($this->activated_at);
    }

    public function isSaldoDeducted(): bool
    {
        return ! is_null($this->saldo_deducted_at);
    }
}
