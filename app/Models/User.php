<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /** Nilai bawaan akun baru: role "user" (anggota biasa). */
    protected $attributes = [
        'role' => 'user',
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
            'is_active' => 'boolean',
        ];
    }

    public function simpananDibuat(): HasMany
    {
        return $this->hasMany(Simpanan::class, 'dibuat_oleh');
    }

    public function simpananDiverifikasi(): HasMany
    {
        return $this->hasMany(Simpanan::class, 'diverifikasi_oleh');
    }

    /** URL foto profil, atau null bila belum punya foto / file-nya hilang. */
    public function fotoUrl(): ?string
    {
        if (! $this->foto || ! is_file(public_path($this->foto))) {
            return null;
        }

        return asset($this->foto);
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPengurus(): bool
    {
        return $this->role === 'pengurus';
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }
}