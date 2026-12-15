<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PmbGelombang extends Model
{
    use HasFactory;

    protected $table = 'pmb_gelombang';

    protected $fillable = [
        'nama_gelombang',
        'tahun_ajaran',
        'tahun_akademik_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'biaya_pendaftaran',
        'biaya_spp_semester',
        'status',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'biaya_pendaftaran' => 'decimal:2',
        'biaya_spp_semester' => 'decimal:2',
    ];

    public function pendaftar()
    {
        return $this->hasMany(PmbPendaftar::class, 'gelombang_id');
    }

    public function tahunAkademik()
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'aktif'
            && $this->tanggal_mulai->startOfDay()->lte(now())
            && $this->tanggal_selesai->endOfDay()->gte(now());
    }

    public static function activeRegistration(): ?self
    {
        return static::query()
            ->with('tahunAkademik')
            ->where('status', 'aktif')
            ->whereNotNull('tahun_akademik_id')
            ->whereDate('tanggal_mulai', '<=', today())
            ->whereDate('tanggal_selesai', '>=', today())
            ->orderByDesc('tanggal_mulai')
            ->first();
    }
}
