<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use App\Models\Prodi;
use App\Models\MataKuliah;
use App\Models\Dosen;
use App\Models\TahunAkademik;

/**
 * Centralized Cache Service for SIAKAD
 * 
 * Provides unified caching for frequently accessed data with automatic
 * invalidation and cache warming capabilities.
 */
class CacheService
{
    // Cache TTL constants (in seconds)
    public const TTL_SHORT = 300;      // 5 minutes - for volatile data
    public const TTL_MEDIUM = 3600;    // 1 hour - for master data
    public const TTL_LONG = 86400;     // 24 hours - for rarely changing data

    // Cache key prefixes
    private const PREFIX_MASTER = 'master';
    private const PREFIX_USER = 'user';
    private const PREFIX_STATS = 'stats';

    /**
     * ==========================================
     * MASTER DATA CACHING
     * ==========================================
     */

    /**
     * Get cached Tahun Akademik Aktif
     */
    public function getActiveTahunAkademik(): ?TahunAkademik
    {
        return Cache::remember(
            self::PREFIX_MASTER . '.tahun_aktif',
            self::TTL_MEDIUM,
            fn() => TahunAkademik::where('is_active', true)->first()
        );
    }

    /**
     * Get cached Prodi list
     */
    public function getProdiList()
    {
        return Cache::remember(
            self::PREFIX_MASTER . '.prodi',
            self::TTL_MEDIUM,
            fn() => Prodi::orderBy('nama')->get()
        );
    }

    /**
     * Get cached Mata Kuliah list
     */
    public function getMataKuliahList()
    {
        return Cache::remember(
            self::PREFIX_MASTER . '.mata_kuliah',
            self::TTL_MEDIUM,
            fn() => MataKuliah::with('prodi')->orderBy('kode_mk')->get()
        );
    }

    /**
     * Get cached Dosen list
     */
    public function getDosenList()
    {
        return Cache::remember(
            self::PREFIX_MASTER . '.dosen',
            self::TTL_MEDIUM,
            fn() => Dosen::with(['user', 'prodi'])->get()
        );
    }

    /**
     * ==========================================
     * CACHE INVALIDATION
     * ==========================================
     */

    /**
     * Clear Tahun Akademik cache (call when activating new semester)
     */
    public function clearTahunAkademikCache(): void
    {
        Cache::forget(self::PREFIX_MASTER . '.tahun_aktif');
    }

    /**
     * Clear Prodi related caches
     */
    public function clearProdiCache(): void
    {
        Cache::forget(self::PREFIX_MASTER . '.prodi');
    }

    /**
     * Clear Mata Kuliah cache
     */
    public function clearMataKuliahCache(): void
    {
        Cache::forget(self::PREFIX_MASTER . '.mata_kuliah');
    }

    /**
     * Clear Dosen cache
     */
    public function clearDosenCache(): void
    {
        Cache::forget(self::PREFIX_MASTER . '.dosen');
    }

    /**
     * Clear ALL master data caches
     */
    public function clearAllMasterCache(): void
    {
        $this->clearTahunAkademikCache();
        $this->clearProdiCache();
        $this->clearMataKuliahCache();
        $this->clearDosenCache();
    }

    /**
     * ==========================================
     * CACHE WARMING
     * ==========================================
     */

    /**
     * Warm up all frequently used caches
     * Call this after deployment or cache clear
     */
    public function warmUp(): array
    {
        $warmed = [];

        $this->getActiveTahunAkademik();
        $warmed[] = 'tahun_aktif';

        $this->getProdiList();
        $warmed[] = 'prodi';

        $this->getMataKuliahList();
        $warmed[] = 'mata_kuliah';

        $this->getDosenList();
        $warmed[] = 'dosen';

        return $warmed;
    }

    /**
     * ==========================================
     * USER-SPECIFIC CACHING
     * ==========================================
     */

    /**
     * Cache user's mahasiswa data
     */
    public function getMahasiswaByUserId(int $userId)
    {
        return Cache::remember(
            self::PREFIX_USER . ".mahasiswa.{$userId}",
            self::TTL_SHORT,
            fn() => \App\Models\Mahasiswa::where('user_id', $userId)->with('prodi')->first()
        );
    }

    /**
     * Cache user's dosen data
     */
    public function getDosenByUserId(int $userId)
    {
        return Cache::remember(
            self::PREFIX_USER . ".dosen.{$userId}",
            self::TTL_SHORT,
            fn() => \App\Models\Dosen::where('user_id', $userId)->with('prodi')->first()
        );
    }

    /**
     * Clear user-specific cache
     */
    public function clearUserCache(int $userId): void
    {
        Cache::forget(self::PREFIX_USER . ".mahasiswa.{$userId}");
        Cache::forget(self::PREFIX_USER . ".dosen.{$userId}");
    }

    /**
     * ==========================================
     * STATISTICS CACHING
     * ==========================================
     */

    /**
     * Get cached dashboard statistics
     */
    public function getDashboardStats(?int $prodiId = null): array
    {
        $key = $prodiId 
            ? self::PREFIX_STATS . ".dashboard.prodi.{$prodiId}"
            : self::PREFIX_STATS . '.dashboard.global';

        return Cache::remember($key, self::TTL_SHORT, function () use ($prodiId) {
            $mahasiswaQuery = \App\Models\Mahasiswa::query();
            $dosenQuery = \App\Models\Dosen::query();
            $prodiQuery = \App\Models\Prodi::query();

            if ($prodiId) {
                $mahasiswaQuery->where('prodi_id', $prodiId);
                $dosenQuery->where('prodi_id', $prodiId);
                $prodiQuery->where('id', $prodiId);
            }

            return [
                'total_mahasiswa' => $mahasiswaQuery->count(),
                'total_dosen' => $dosenQuery->count(),
                'total_prodi' => $prodiQuery->count(),
                'total_mata_kuliah' => \App\Models\MataKuliah::count(),
            ];
        });
    }

    /**
     * Clear dashboard stats cache
     */
    public function clearDashboardStats(?int $prodiId = null): void
    {
        if ($prodiId) {
            Cache::forget(self::PREFIX_STATS . ".dashboard.prodi.{$prodiId}");
        }
        Cache::forget(self::PREFIX_STATS . '.dashboard.global');
    }
}
