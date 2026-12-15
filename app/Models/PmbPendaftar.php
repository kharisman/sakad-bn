<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PmbPendaftar extends Model
{
    use HasFactory;

    protected $table = 'pmb_pendaftar';

    protected $fillable = [
        'user_id',
        'no_pendaftaran',
        'nama_lengkap',
        'nik',
        'nisn',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat',
        'no_hp',
        'email',
        'sekolah_asal',
        'jurusan_sekolah',
        'tahun_lulus',
        'prodi_pilihan_1',
        'prodi_pilihan_2',
        'gelombang_id',
        'tahun_akademik_id',
        'biaya_spp_semester',
        'status',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'biaya_spp_semester' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function prodi1()
    {
        return $this->belongsTo(Prodi::class, 'prodi_pilihan_1');
    }

    public function prodi2()
    {
        return $this->belongsTo(Prodi::class, 'prodi_pilihan_2');
    }

    public function gelombang()
    {
        return $this->belongsTo(PmbGelombang::class, 'gelombang_id');
    }

    public function tahunAkademik()
    {
        return $this->belongsTo(TahunAkademik::class, 'tahun_akademik_id');
    }

    public function berkas()
    {
        return $this->hasMany(PmbBerkas::class, 'pendaftar_id');
    }

    public function pembayaran()
    {
        return $this->hasOne(PmbPembayaran::class, 'pendaftar_id');
    }

    public function pembayaranSpp()
    {
        return $this->hasOne(PmbSppPayment::class, 'pendaftar_id');
    }

    public function seleksi()
    {
        return $this->hasOne(PmbSeleksi::class, 'pendaftar_id');
    }
}
