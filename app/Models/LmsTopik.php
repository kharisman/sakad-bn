<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LmsTopik extends Model
{
    protected $table = 'lms_topik';

    protected $fillable = ['mata_kuliah_id', 'pertemuan_ke', 'judul', 'deskripsi', 'urutan', 'created_by'];

    public function mataKuliah()
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function konten()
    {
        return $this->hasMany(LmsKonten::class, 'topik_id')->orderBy('urutan')->orderBy('id');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
