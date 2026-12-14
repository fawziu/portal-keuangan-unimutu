<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'jabatan', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }

    public function transferKas(): HasMany
    {
        return $this->hasMany(TransferKas::class);
    }

    public function rekonsiliasi(): HasMany
    {
        return $this->hasMany(RekonsiliasiKas::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isBendahara(): bool
    {
        return $this->role === 'bendahara';
    }

    public function isPimpinan(): bool
    {
        return $this->role === 'pimpinan';
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function canInputTransaksi(): bool
    {
        return in_array($this->role, ['admin', 'bendahara', 'operator'], true);
    }

    public function canManageKeuangan(): bool
    {
        return in_array($this->role, ['admin', 'bendahara'], true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Administrator',
            'bendahara' => 'Bendahara',
            'pimpinan' => 'Pimpinan',
            'operator' => 'Operator',
            default => ucfirst((string) $this->role),
        };
    }
}
