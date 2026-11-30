<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property UserRole $role
 */
#[Fillable(['nama_lengkap', 'username', 'email', 'google_id', 'password', 'role', 'aktif', 'no_kontak'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'aktif' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function handledOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'kasir_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class, 'user_id');
    }

    /**
     * Nilai role sebagai string, aman sebelum/sesudah enum cast.
     */
    public function roleValue(): ?string
    {
        $role = $this->getAttribute('role');

        if ($role instanceof \BackedEnum) {
            return (string) $role->value;
        }

        return is_string($role) ? $role : null;
    }

    public function hasRole(UserRole|string $role): bool
    {
        $value = $role instanceof UserRole ? $role->value : $role;

        return $this->roleValue() === $value;
    }

    /**
     * Akun yang hanya masuk lewat Google belum punya kata sandi.
     */
    public function hasPassword(): bool
    {
        return $this->getAttribute('password') !== null;
    }

    /**
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
