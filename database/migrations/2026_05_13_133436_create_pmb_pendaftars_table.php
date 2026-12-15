<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('pmb_pendaftar', function (Blueprint $table) {
        $table->id();

        $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

        $table->string('no_pendaftaran')->unique();

        $table->string('nama_lengkap');
        $table->string('nik')->nullable();
        $table->string('nisn')->nullable();

        $table->string('tempat_lahir')->nullable();
        $table->date('tanggal_lahir')->nullable();

        $table->enum('jenis_kelamin', ['L', 'P'])->nullable();

        $table->text('alamat')->nullable();
        $table->string('no_hp')->nullable();

        $table->string('email');

        $table->string('sekolah_asal')->nullable();
        $table->string('jurusan_sekolah')->nullable();
        $table->string('tahun_lulus')->nullable();

        $table->foreignId('fakultas_id')->nullable()->constrained('fakultas')->nullOnDelete();

        $table->foreignId('prodi_pilihan_1')->nullable()->constrained('prodi')->nullOnDelete();
        $table->foreignId('prodi_pilihan_2')->nullable()->constrained('prodi')->nullOnDelete();

        $table->foreignId('gelombang_id')->nullable()->constrained('pmb_gelombang')->nullOnDelete();

        $table->enum('status', [
            'draft',
            'submit',
            'verifikasi',
            'lulus',
            'tidak_lulus',
            'registrasi_ulang'
        ])->default('draft');

        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pmb_pendaftar');
    }
};
