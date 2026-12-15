<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    /** Role yang wajib ganti password awal saat login pertama. */
    public const ROLES_WAJIB_GANTI_PASSWORD = ['dosen', 'mahasiswa'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Akun dosen/mahasiswa baru (dibuat admin/import) wajib ganti password saat login pertama.
        // Pimpinan/staf sementara dikecualikan (permintaan PIC, 2026-12-15).
        static::creating(function (User $user) {
            if ($user->must_change_password === null) {
                $user->must_change_password = in_array($user->role, self::ROLES_WAJIB_GANTI_PASSWORD, true);
            }
        });
    }

    public function mahasiswa()
    {
        return $this->hasOne(Mahasiswa::class);
    }

    public function dosen()
    {
        return $this->hasOne(Dosen::class);
    }

    public function pmbPendaftar()
    {
        return $this->hasOne(PmbPendaftar::class);
    }

    /**
     * Check if user is superadmin (can access all data)
     */
    public function isSuperAdmin(): bool
    {
        return $this->effectiveRole() === 'superadmin';
    }

    /**
     * Resolve legacy role values and fall back to the Spatie role assignment.
     */
    public function effectiveRole(): ?string
    {
        $role = filled($this->role)
            ? $this->role
            : $this->getRoleNames()->first();

        if (! $role) {
            return null;
        }

        $role = Str::of($role)
            ->trim()
            ->lower()
            ->replace([' ', '-'], '_')
            ->toString();

        return match ($role) {
            'super_admin' => 'superadmin',
            default => $role,
        };
    }

    /**
     * Check if user is admin (superadmin or baak)
     */
    public function isAdmin(): bool
    {
        return in_array($this->effectiveRole(), ['superadmin', 'baak'], true);
    }
}
