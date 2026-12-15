<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class PmbPembayaran extends Model
{
    protected $table = 'pmb_pembayaran';

    protected $fillable = [
        'pendaftar_id',
        'nominal',
        'metode',
        'bukti_bayar',
        'tanggal_bayar',
        'status',
        'verified_by'
    ];

    protected $casts = [
        'tanggal_bayar' => 'datetime',
        'nominal' => 'decimal:2',
    ];

    public function pendaftar()
    {
        return $this->belongsTo(PmbPendaftar::class, 'pendaftar_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
