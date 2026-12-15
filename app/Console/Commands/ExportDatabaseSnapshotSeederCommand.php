<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ExportDatabaseSnapshotSeederCommand extends Command
{
    protected $signature = 'db:export-snapshot-seeder
        {--class=DatabaseSnapshotSeeder : Seeder class name}
        {--path= : Output path relative to project root}
        {--table=* : Export only selected table(s)}';

    protected $description = 'Export current database rows into an idempotent Laravel seeder snapshot';

    private array $excludedTables = [
        'migrations',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'sessions',
        'password_reset_tokens',
        'personal_access_tokens',
    ];

    private array $preferredOrder = [
        'permissions',
        'roles',
        'role_has_permissions',
        'users',
        'model_has_roles',
        'model_has_permissions',
        'prodi',
        'kurikulum',
        'dosen',
        'mahasiswa',
        'tahun_akademik',
        'ruangan',
        'mata_kuliah',
        'kelas',
        'jadwal_kuliah',
        'krs',
        'krs_detail',
        'nilai',
        'pertemuan',
        'presensi',
        'notifications',
        'activity_log',
        'materi',
        'tugas',
        'tugas_submissions',
        'skripsi',
        'bimbingan_skripsi',
        'kerja_praktek',
        'logbook_kp',
        'kehadiran_dosen',
        'ai_conversation_logs',
        'pmb_gelombangs',
        'pmb_pendaftars',
        'pmb_berkas',
        'pmb_pembayarans',
        'pmb_seleksis',
        'cbt_questions',
        'cbt_options',
        'cbt_minimal_settings',
        'pembayaran_semester',
        'cbt_question_assignments',
        'feeder_mappings',
    ];

    public function handle(): int
    {
        $class = (string) $this->option('class');
        $path = $this->option('path') ?: "database/seeders/{$class}.php";

        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $class)) {
            $this->error('Invalid seeder class name.');
            return Command::FAILURE;
        }

        $tables = $this->orderedTables($this->option('table'));

        if (empty($tables)) {
            $this->warn('No tables found to export.');
            return Command::SUCCESS;
        }

        $export = [];
        foreach ($tables as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $rows = DB::table($table)->orderBy($this->orderColumn($table))->get()
                ->map(fn($row) => (array) $row)
                ->values()
                ->all();

            if ($rows === []) {
                continue;
            }

            $export[$table] = [
                'has_id' => Schema::hasColumn($table, 'id'),
                'columns' => Schema::getColumnListing($table),
                'rows' => $rows,
            ];

            $this->line("Exported {$table}: " . count($rows) . ' row(s)');
        }

        $content = $this->renderSeeder($class, $export);
        $absolutePath = base_path($path);

        File::ensureDirectoryExists(dirname($absolutePath));
        File::put($absolutePath, $content);

        $this->newLine();
        $this->info("Seeder snapshot written to {$path}");

        return Command::SUCCESS;
    }

    private function orderedTables(array $onlyTables): array
    {
        $tables = collect(DB::select('SHOW TABLES'))
            ->map(fn($row) => array_values((array) $row)[0])
            ->reject(fn($table) => in_array($table, $this->excludedTables, true));

        if ($onlyTables !== []) {
            $requested = collect($onlyTables);
            $tables = $tables->filter(fn($table) => $requested->contains($table));
        }

        $preferred = collect($this->preferredOrder)->filter(fn($table) => $tables->contains($table));
        $remaining = $tables->diff($preferred)->sort()->values();

        return $preferred->merge($remaining)->values()->all();
    }

    private function orderColumn(string $table): string
    {
        return Schema::hasColumn($table, 'id') ? 'id' : Schema::getColumnListing($table)[0];
    }

    private function renderSeeder(string $class, array $export): string
    {
        $exportedAt = now()->toDateTimeString();
        $data = $this->shortArrayExport($export);

        return <<<PHP
<?php

namespace Database\\Seeders;

use Illuminate\\Database\\Seeder;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

class {$class} extends Seeder
{
    /**
     * Snapshot generated from the current database at {$exportedAt}.
     *
     * Run after migrations with:
     * php artisan db:seed --class={$class}
     */
    public function run(): void
    {
        \$data = {$data};

        \$driver = DB::getDriverName();
        if (\$driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        foreach (\$data as \$table => \$payload) {
            if (!Schema::hasTable(\$table)) {
                continue;
            }

            \$columns = Schema::getColumnListing(\$table);
            \$rows = collect(\$payload['rows'])
                ->map(fn(array \$row) => array_intersect_key(\$row, array_flip(\$columns)))
                ->values()
                ->all();

            if (\$rows === []) {
                continue;
            }

            foreach (array_chunk(\$rows, 200) as \$chunk) {
                if (\$payload['has_id'] && in_array('id', \$columns, true)) {
                    \$updateColumns = array_values(array_diff(array_keys(\$chunk[0]), ['id']));
                    DB::table(\$table)->upsert(\$chunk, ['id'], \$updateColumns);
                } else {
                    DB::table(\$table)->insertOrIgnore(\$chunk);
                }
            }

            if (\$driver === 'mysql' && \$payload['has_id'] && in_array('id', \$columns, true)) {
                \$nextId = ((int) DB::table(\$table)->max('id')) + 1;
                DB::statement("ALTER TABLE `{\$table}` AUTO_INCREMENT = {\$nextId}");
            }
        }

        if (\$driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
}

PHP;
    }

    private function shortArrayExport(array $data): string
    {
        $export = var_export($data, true);

        return Str::of($export)
            ->replace('array (', '[')
            ->replaceMatches('/^([ ]*)\\)(,?)$/m', '$1]$2')
            ->toString();
    }
}
