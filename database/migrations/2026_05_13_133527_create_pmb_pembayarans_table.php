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
        Schema::create('pmb_pembayaran', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pendaftar_id')
                ->constrained('pmb_pendaftar')
                ->cascadeOnDelete();
            $table->unique('pendaftar_id');

            $table->decimal('nominal', 12, 2);
            $table->string('metode')->nullable();
            $table->string('bukti_bayar')->nullable();

            $table->dateTime('tanggal_bayar')->nullable();

            $table->enum('status', [
                'pending',
                'valid',
                'ditolak'
            ])->default('pending');

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pmb_pembayaran');
    }
};
