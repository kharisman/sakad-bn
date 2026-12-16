<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KrsDetail extends Model
{
    use HasFactory;

    protected $table = 'krs_detail';

    protected $fillable = [
        'krs_id',
        'kelas_id',
        'is_mengulang',
    ];

    protected $casts = [
        'is_mengulang' => 'boolean',
    ];

    public function krs()
    {
        return $this->belongsTo(Krs::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }
}
