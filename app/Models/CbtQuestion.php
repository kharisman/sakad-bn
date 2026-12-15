<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CbtQuestion extends Model
{
    public const TARGET_PER_SEMESTER = 10;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    use HasFactory;

    public const KOMPONEN_TUGAS_KELAS = 'tugas_kelas';

    public const KOMPONEN_UTS = 'uts';

    public const KOMPONEN_UAS = 'uas';

    public const KOMPONEN_LABELS = [
        self::KOMPONEN_TUGAS_KELAS => 'Tugas / Quiz',
        self::KOMPONEN_UTS => 'UTS',
        self::KOMPONEN_UAS => 'UAS',
    ];

    protected $table = 'cbt_questions';

    protected $fillable = [
        'kelas_id',
        'dosen_id',
        'komponen',
        'nomor_tugas',
        'pertanyaan',
        'pembahasan',
        'is_active',
        'approval_status',
        'approved_by',
        'approved_at',
        'rejection_note',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'nomor_tugas' => 'integer',
        'approved_at' => 'datetime',
    ];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function dosen()
    {
        return $this->belongsTo(Dosen::class);
    }

    public function options()
    {
        return $this->hasMany(CbtOption::class)->orderBy('label');
    }

    public function correctOption()
    {
        return $this->hasOne(CbtOption::class)->where('is_correct', true);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->approval_status === self::STATUS_APPROVED;
    }

    public function getKomponenLabelAttribute(): string
    {
        $label = self::KOMPONEN_LABELS[$this->komponen] ?? $this->komponen;

        if ($this->komponen === self::KOMPONEN_TUGAS_KELAS && $this->nomor_tugas) {
            return "{$label} {$this->nomor_tugas}";
        }

        return $label;
    }
}
