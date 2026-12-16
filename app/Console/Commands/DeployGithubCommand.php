<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * "git pull" tanpa git/SSH: ambil daftar file yang berubah antara commit terakhir yang
 * terpasang dan ujung branch lewat GitHub API, unduh/hapus file itu, lalu bersihkan cache.
 * Hosting mematikan exec/proc_open sehingga git & composer tidak bisa dijalankan.
 */
class DeployGithubCommand extends Command
{
    protected $signature = 'deploy:github
        {--since= : SHA commit yang sedang terpasang (wajib pada pemakaian pertama)}
        {--dry-run : hanya tampilkan file yang akan berubah}
        {--no-migrate : jangan jalankan migrate}';

    protected $description = 'Perbarui aplikasi dari GitHub (pengganti git pull di hosting tanpa SSH)';

    /** Path yang tidak boleh disentuh walau ada di repo. */
    private const DILARANG = ['.env', 'vendor/', 'node_modules/', 'storage/', 'bootstrap/cache/', '.git/'];

    public function handle(): int
    {
        $cfg = config('services.github_deploy');
        $shaFile = storage_path('app/deploy-github.sha');
        $since = $this->option('since') ?: (File::exists($shaFile) ? trim(File::get($shaFile)) : null);

        if (!$since) {
            $this->error('Commit terpasang belum diketahui. Jalankan sekali dengan --since=<sha>.');
            return self::FAILURE;
        }

        $api = $this->api($cfg);
        $res = $api->get("repos/{$cfg['repo']}/commits/{$cfg['branch']}");
        if (in_array($res->status(), [401, 403, 404])) {
            $this->error("GitHub menolak akses ke {$cfg['repo']} (HTTP {$res->status()}). Repo privat: isi GITHUB_DEPLOY_TOKEN di .env (token fine-grained, Contents: read-only), lalu php artisan config:clear.");
            return self::FAILURE;
        }
        $head = $res->throw()->json('sha');

        if (str_starts_with($head, $since) || $since === $head) {
            $this->info("Sudah terbaru ({$head}).");
            File::put($shaFile, $head);
            return self::SUCCESS;
        }

        $compare = $api->get("repos/{$cfg['repo']}/compare/{$since}...{$head}")->throw()->json();
        if (($compare['status'] ?? '') === 'behind' || ($compare['status'] ?? '') === 'diverged') {
            $this->error("Commit terpasang {$since} tidak berada di belakang {$cfg['branch']} (status {$compare['status']}).");
            return self::FAILURE;
        }
        $files = $compare['files'] ?? [];
        if (count($files) >= 300) {
            $this->error('Perubahan ≥ 300 file (batas API compare). Deploy bertahap atau lewat FTP.');
            return self::FAILURE;
        }

        $tulis = [];
        $hapus = [];
        foreach ($files as $f) {
            if ($f['status'] === 'renamed' && !empty($f['previous_filename'])) {
                $hapus[] = $f['previous_filename'];
            }
            if ($f['status'] === 'removed') {
                $hapus[] = $f['filename'];
            } else {
                $tulis[] = $f['filename'];
            }
        }
        $tulis = array_values(array_filter($tulis, fn ($p) => $this->boleh($p)));
        $hapus = array_values(array_filter($hapus, fn ($p) => $this->boleh($p)));

        $this->info(sprintf('%s → %s: %d file ditulis, %d dihapus', substr($since, 0, 7), substr($head, 0, 7), count($tulis), count($hapus)));
        foreach ($tulis as $p) $this->line("  + {$p}");
        foreach ($hapus as $p) $this->line("  - {$p}");

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        // Unduh semua dulu; baru tulis bila semua berhasil.
        $isi = [];
        foreach ($tulis as $p) {
            $isi[$p] = $api->withHeaders(['Accept' => 'application/vnd.github.raw'])
                ->get("repos/{$cfg['repo']}/contents/" . implode('/', array_map('rawurlencode', explode('/', $p))), ['ref' => $head])
                ->throw()->body();
        }

        $backup = storage_path('app/deploy-backup/' . now()->format('Ymd-His'));
        foreach (array_merge($tulis, $hapus) as $p) {
            foreach ($this->target($p) as $dst) {
                if (File::exists($dst)) {
                    File::ensureDirectoryExists(dirname("{$backup}/{$p}"));
                    File::copy($dst, "{$backup}/{$p}");
                }
            }
        }

        foreach ($isi as $p => $body) {
            foreach ($this->target($p) as $dst) {
                File::ensureDirectoryExists(dirname($dst));
                File::put($dst, $body);
            }
        }
        foreach ($hapus as $p) {
            foreach ($this->target($p) as $dst) {
                File::delete($dst);
            }
        }

        File::put($shaFile, $head);
        $this->info("File lama disimpan di {$backup}");

        if (!$this->option('no-migrate')) {
            Artisan::call('migrate', ['--force' => true]);
            $this->line(trim(Artisan::output()));
        }
        foreach (['config:clear', 'route:clear', 'view:clear'] as $c) {
            Artisan::call($c);
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        $this->info("Selesai. Terpasang: {$head}");

        return self::SUCCESS;
    }

    private function api(array $cfg): PendingRequest
    {
        $req = Http::baseUrl('https://api.github.com/')
            ->withHeaders(['Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2022-11-28'])
            ->withUserAgent('siakad-deploy')
            ->timeout(60);

        return $cfg['token'] ? $req->withToken($cfg['token']) : $req;
    }

    private function boleh(string $path): bool
    {
        if (str_contains($path, '..') || str_starts_with($path, '/')) {
            return false;
        }
        foreach (self::DILARANG as $d) {
            if ($path === rtrim($d, '/') || str_starts_with($path, $d) || str_starts_with($path, '.env')) {
                return false;
            }
        }
        return true;
    }

    /** Lokasi tujuan; aset build juga disalin ke build/ di root situs (yang dimuat browser). */
    private function target(string $path): array
    {
        $dst = [base_path($path)];
        if (str_starts_with($path, 'public/build/')) {
            $dst[] = dirname(base_path()) . '/build/' . substr($path, strlen('public/build/'));
        }
        return $dst;
    }
}
