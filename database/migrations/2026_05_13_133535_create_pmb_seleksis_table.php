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
        Schema::create('pmb_seleksi', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pendaftar_id')
                ->constrained('pmb_pendaftar')
                ->cascadeOnDelete();
            $table->unique('pendaftar_id');

            $table->decimal('nilai_ujian', 5, 2)->nullable();

            $table->enum('hasil', [
                'lulus',
                'cadangan',
                'tidak_lulus'
            ])->nullable();

            $table->text('catatan')->nullable();

            $table->date('tanggal_pengumuman')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pmb_seleksi');
    }
};
