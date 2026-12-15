<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalKuliah extends Model
{
    protected $table = 'jadwal_kuliah';

    protected $fillable = [
        'kelas_id',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'ruangan_id',
        'ruangan',
    ];

    protected $casts = [
        'jam_mulai' => 'datetime:H:i',
        'jam_selesai' => 'datetime:H:i',
    ];

    protected static function booted(): void
    {
        static::created(function (JadwalKuliah $jadwal) {
            app(\App\Services\ElearningMeetingService::class)->ensureSlots($jadwal->kelas);
        });
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function ruang(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    /**
     * Check if this schedule conflicts with another
     */
    public function conflictsWith(JadwalKuliah $other): bool
    {
        if ($this->hari !== $other->hari) {
            return false;
        }

        return ! ($this->jam_selesai <= $other->jam_mulai || $this->jam_mulai >= $other->jam_selesai);
    }

    /**
     * Get all pertemuan (meetings) for this schedule
     */
    public function pertemuan(): HasMany
    {
        return $this->hasMany(Pertemuan::class);
    }
}
