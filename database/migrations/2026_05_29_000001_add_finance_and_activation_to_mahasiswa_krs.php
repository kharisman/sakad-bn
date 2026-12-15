<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->decimal('saldo', 15, 2)->default(0)->after('status');
            $table->decimal('biaya_semester', 15, 2)->default(0)->after('saldo');
        });

        Schema::table('krs', function (Blueprint $table) {
            $table->timestamp('activated_at')->nullable()->after('catatan');
        });
    }

    public function down(): void
    {
        Schema::table('krs', function (Blueprint $table) {
            $table->dropColumn('activated_at');
        });

        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->dropColumn(['saldo', 'biaya_semester']);
        });
    }
};
