<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Isi topik & materi memakai editor teks (HTML yang sudah dibersihkan). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_topik', function (Blueprint $table) {
            $table->renameColumn('deskripsi', 'isi');
        });
        Schema::table('lms_topik', function (Blueprint $table) {
            $table->longText('isi')->nullable()->change();
        });
        Schema::table('lms_konten', function (Blueprint $table) {
            $table->longText('isi')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('lms_konten', function (Blueprint $table) {
            $table->text('isi')->nullable()->change();
        });
        Schema::table('lms_topik', function (Blueprint $table) {
            $table->text('isi')->nullable()->change();
        });
        Schema::table('lms_topik', function (Blueprint $table) {
            $table->renameColumn('isi', 'deskripsi');
        });
    }
};
