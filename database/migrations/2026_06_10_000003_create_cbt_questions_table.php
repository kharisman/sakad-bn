<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbt_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('dosen')->cascadeOnDelete();
            $table->string('komponen', 30);
            $table->text('pertanyaan');
            $table->text('pembahasan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['kelas_id', 'komponen']);
            $table->index(['dosen_id', 'komponen']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbt_questions');
    }
};
