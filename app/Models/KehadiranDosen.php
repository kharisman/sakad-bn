<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KehadiranDosen extends Model
{
    use HasFactory;

    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_REJECTED = 'rejected';

    public const HONOR_NOT_FORWARDED = 'not_forwarded';

    public const HONOR_PENDING = 'pending';

    public const HONOR_PAID = 'paid';

    protected $table = 'kehadiran_dosen';

    protected $fillable = [
        'dosen_id',
        'jadwal_kuliah_id',
        'kelas_id',
        'pertemuan_id',
        'is_kelas_pengganti',
        'pertemuan_ke',
        'tanggal',
        'jam_masuk',
        'jam_keluar',
        'ruangan_id',
        'status',
        'keterangan',
        'bukti_file',
        'approval_status',
        'approved_by',
        'approved_at',
        'approval_note',
        'honor_status',
        'honor_amount',
        'paid_by',
        'paid_at',
        'payment_note',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'is_kelas_pengganti' => 'boolean',
        'pertemuan_ke' => 'integer',
        'approved_at' => 'datetime',
        'honor_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    const STATUS_HADIR = 'hadir';

    const STATUS_IZIN = 'izin';

    const STATUS_SAKIT = 'sakit';

    const STATUS_TUGAS = 'tugas';

    const STATUS_ALPA = 'alpa';

    public static function getStatusList(): array
    {
        return [
            self::STATUS_HADIR => 'Hadir',
            self::STATUS_IZIN => 'Izin',
            self::STATUS_SAKIT => 'Sakit',
            self::STATUS_TUGAS => 'Tugas Luar',
            self::STATUS_ALPA => 'Tidak Hadir',
        ];
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_HADIR => 'emerald',
            self::STATUS_IZIN => 'blue',
            self::STATUS_SAKIT => 'amber',
            self::STATUS_TUGAS => 'purple',
            self::STATUS_ALPA => 'red',
            default => 'slate'
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return self::getStatusList()[$this->status] ?? $this->status;
    }

    public function dosen()
    {
        return $this->belongsTo(Dosen::class);
    }

    public function jadwalKuliah()
    {
        return $this->belongsTo(JadwalKuliah::class);
    }

    public function pertemuan()
    {
        return $this->belongsTo(Pertemuan::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function payer()
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function scopeByDosen($query, $dosenId)
    {
        return $query->where('dosen_id', $dosenId);
    }

    public function scopeByMonth($query, $year, $month)
    {
        return $query->whereYear('tanggal', $year)->whereMonth('tanggal', $month);
    }
}
