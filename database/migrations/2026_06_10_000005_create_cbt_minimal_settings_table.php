<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbt_minimal_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->string('komponen', 30);
            $table->unsignedInteger('minimal_soal')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['prodi_id', 'mata_kuliah_id', 'komponen'], 'cbt_minimal_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbt_minimal_settings');
    }
};
