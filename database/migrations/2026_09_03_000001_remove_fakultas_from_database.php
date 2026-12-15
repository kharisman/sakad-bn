<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = ['pmb_pendaftar', 'pmb_pendaftars', 'ruangan', 'users', 'prodi'];

        foreach ($tables as $table) {
            $this->dropFakultasColumnSafely($table);
        }

        // Drop fakultas table
        Schema::dropIfExists('fakultas');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('fakultas')) {
            Schema::create('fakultas', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 20)->nullable()->unique();
                $table->string('nama', 100);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('prodi') && !Schema::hasColumn('prodi', 'fakultas_id')) {
            Schema::table('prodi', function (Blueprint $table) {
                $table->foreignId('fakultas_id')->nullable()->constrained('fakultas')->nullOnDelete();
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'fakultas_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('fakultas_id')->nullable()->constrained('fakultas')->nullOnDelete();
            });
        }

        if (Schema::hasTable('ruangan') && !Schema::hasColumn('ruangan', 'fakultas_id')) {
            Schema::table('ruangan', function (Blueprint $table) {
                $table->foreignId('fakultas_id')->nullable()->constrained('fakultas')->nullOnDelete();
            });
        }

        foreach (['pmb_pendaftar', 'pmb_pendaftars'] as $pmbTable) {
            if (Schema::hasTable($pmbTable) && !Schema::hasColumn($pmbTable, 'fakultas_id')) {
                Schema::table($pmbTable, function (Blueprint $table) {
                    $table->foreignId('fakultas_id')->nullable()->constrained('fakultas')->nullOnDelete();
                });
            }
        }
    }

    private function dropFakultasColumnSafely(string $tableName): void
    {
        if (!Schema::hasTable($tableName)) {
            return;
        }

        // Query information_schema for any foreign keys on fakultas_id
        try {
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                  AND TABLE_NAME = ? 
                  AND COLUMN_NAME = 'fakultas_id' 
                  AND REFERENCED_TABLE_NAME IS NOT NULL
            ", [$tableName]);

            foreach ($foreignKeys as $fk) {
                DB::statement("ALTER TABLE `{$tableName}` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
            }
        } catch (\Throwable $e) {
            // Ignore in non-MySQL environments
        }

        if (Schema::hasColumn($tableName, 'fakultas_id')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('fakultas_id');
            });
        }
    }
};

