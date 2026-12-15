<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CbtMinimalSetting extends Model
{
    use HasFactory;

    protected $table = 'cbt_minimal_settings';

    protected $fillable = [
        'prodi_id',
        'mata_kuliah_id',
        'komponen',
        'minimal_soal',
        'bobot_cbt',
        'bobot_praktik',
        'updated_by',
    ];

    protected $casts = [
        'minimal_soal' => 'integer',
        'bobot_cbt' => 'float',
        'bobot_praktik' => 'float',
    ];

    public function prodi()
    {
        return $this->belongsTo(Prodi::class);
    }

    public function mataKuliah()
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function minimalFor(MataKuliah $mataKuliah, string $komponen): int
    {
        return (int) static::where('prodi_id', $mataKuliah->prodi_id)
            ->where('mata_kuliah_id', $mataKuliah->id)
            ->where('komponen', $komponen)
            ->value('minimal_soal');
    }

    public static function weightFor(MataKuliah $mataKuliah, string $komponen): array
    {
        $setting = static::where('prodi_id', $mataKuliah->prodi_id)
            ->where('mata_kuliah_id', $mataKuliah->id)
            ->where('komponen', $komponen)
            ->first();

        return [
            'cbt' => $setting?->bobot_cbt ?? 100,
            'praktik' => $setting?->bobot_praktik ?? 0,
        ];
    }
}
