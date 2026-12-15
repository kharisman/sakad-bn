<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mata_kuliah', function (Blueprint $table) {
            $table->string('jenis_mk', 20)->default('teori')->after('semester');
            $table->decimal('bobot_tugas', 5, 2)->default(40)->after('jenis_mk');
            $table->decimal('bobot_uts', 5, 2)->default(30)->after('bobot_tugas');
            $table->decimal('bobot_uas', 5, 2)->default(30)->after('bobot_uts');
            $table->decimal('bobot_tugas_kelas', 5, 2)->default(60)->after('bobot_uas');
            $table->decimal('bobot_tugas_mandiri', 5, 2)->default(40)->after('bobot_tugas_kelas');
        });
    }

    public function down(): void
    {
        Schema::table('mata_kuliah', function (Blueprint $table) {
            $table->dropColumn([
                'jenis_mk',
                'bobot_tugas',
                'bobot_uts',
                'bobot_uas',
                'bobot_tugas_kelas',
                'bobot_tugas_mandiri',
            ]);
        });
    }
};
