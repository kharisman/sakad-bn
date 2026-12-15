<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\PmbPendaftar;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PmbAdmissionService
{
    public function admit(PmbPendaftar $pendaftar): Mahasiswa
    {
        if (! $pendaftar->prodi_pilihan_1) {
            throw ValidationException::withMessages(['prodi_pilihan_1' => 'Program studi wajib tersedia sebelum aktivasi mahasiswa.']);
        }

        $user = $pendaftar->user ?: User::create([
            'name' => $pendaftar->nama_lengkap,
            'email' => $pendaftar->email,
            'password' => Hash::make(Str::random(32)),
            'role' => 'pmb',
        ]);

        $pendaftar->update(['user_id' => $user->id, 'status' => 'registrasi_ulang']);
        $user->update(['name' => $pendaftar->nama_lengkap, 'email' => $pendaftar->email, 'role' => 'mahasiswa']);

        return Mahasiswa::firstOrCreate(['user_id' => $user->id], [
            'nim' => $this->generateNim($pendaftar),
            'prodi_id' => $pendaftar->prodi_pilihan_1,
            'angkatan' => now()->year,
            'status' => 'aktif',
            'saldo' => 0,
            'biaya_semester' => $pendaftar->biaya_spp_semester,
        ]);
    }

    private function generateNim(PmbPendaftar $pendaftar): string
    {
        $prefix = now()->year.str_pad((string) $pendaftar->prodi_pilihan_1, 3, '0', STR_PAD_LEFT);
        $lastNim = Mahasiswa::where('nim', 'like', $prefix.'%')->orderByDesc('nim')->value('nim');
        $next = $lastNim ? ((int) substr($lastNim, strlen($prefix))) + 1 : 1;

        do {
            $nim = $prefix.str_pad((string) $next++, 3, '0', STR_PAD_LEFT);
        } while (Mahasiswa::where('nim', $nim)->exists());

        return $nim;
    }
}
