<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PmbSppPayment extends Model
{
    protected $fillable = [
        'pendaftar_id',
        'nominal',
        'bukti_transfer',
        'tanggal_transfer',
        'status',
        'catatan',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tanggal_transfer' => 'date',
        'verified_at' => 'datetime',
    ];

    public function pendaftar()
    {
        return $this->belongsTo(PmbPendaftar::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
