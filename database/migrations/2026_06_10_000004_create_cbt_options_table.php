<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbt_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cbt_question_id')->constrained('cbt_questions')->cascadeOnDelete();
            $table->string('label', 5);
            $table->text('jawaban');
            $table->boolean('is_correct')->default(false);
            $table->timestamps();

            $table->unique(['cbt_question_id', 'label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbt_options');
    }
};
