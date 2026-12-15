<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class LmsKonten extends Model
{
    public const DISK = 'local';

    protected $table = 'lms_konten';

    protected $fillable = [
        'mata_kuliah_id', 'topik_id', 'tipe', 'judul', 'isi', 'url',
        'file_path', 'file_name', 'file_size', 'mime', 'urutan', 'created_by',
    ];

    protected static function booted(): void
    {
        static::deleting(function (LmsKonten $konten) {
            if ($konten->file_path) {
                Storage::disk(self::DISK)->delete($konten->file_path);
            }
        });
    }

    public function mataKuliah()
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function topik()
    {
        return $this->belongsTo(LmsTopik::class, 'topik_id');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPdf(): bool
    {
        return $this->tipe === 'pdf';
    }

    public function ukuranLabel(): string
    {
        $b = (int) $this->file_size;
        if ($b >= 1048576) {
            return number_format($b / 1048576, 1, ',', '.').' MB';
        }

        return number_format(max(1, $b / 1024), 0, ',', '.').' KB';
    }
}
