<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LMS terbuka: materi per mata kuliah, tidak terikat kelas/KRS.
 * Mata kuliah -> topik/pertemuan -> konten (pdf/file/link/teks).
 * Konten tanpa topik = "Materi Lengkap" mata kuliah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_topik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->unsignedSmallInteger('pertemuan_ke')->nullable();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['mata_kuliah_id', 'urutan']);
        });

        Schema::create('lms_konten', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->foreignId('topik_id')->nullable()->constrained('lms_topik')->cascadeOnDelete();
            $table->string('tipe', 10); // pdf, file, link, teks
            $table->string('judul');
            $table->text('isi')->nullable();
            $table->string('url', 1000)->nullable();
            $table->string('file_path', 500)->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('mime', 100)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['mata_kuliah_id', 'topik_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_konten');
        Schema::dropIfExists('lms_topik');
    }
};
