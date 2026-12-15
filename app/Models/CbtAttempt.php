<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CbtAttempt extends Model
{
    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_SUBMITTED = 'submitted';

    protected $fillable = [
        'mahasiswa_id',
        'kelas_id',
        'komponen',
        'jumlah_soal',
        'status',
        'started_at',
        'submitted_at',
        'score',
    ];

    protected $casts = [
        'jumlah_soal' => 'integer',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'score' => 'decimal:2',
    ];

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function questions()
    {
        return $this->hasMany(CbtAttemptQuestion::class)->orderBy('position');
    }
}
