<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['nama', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_MAHASISWA = 'mahasiswa';
    public const ROLE_STAF = 'staf';
    public const ROLE_TEKNISI = 'teknisi';

    public const ROLES = [
        self::ROLE_MAHASISWA,
        self::ROLE_STAF,
        self::ROLE_TEKNISI,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function isMahasiswa(): bool
    {
        return $this->peran === self::ROLE_MAHASISWA;
    }

    public function isStaf(): bool
    {
        return $this->peran === self::ROLE_STAF;
    }

    public function isTeknisi(): bool
    {
        return $this->peran === self::ROLE_TEKNISI;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->peran, $roles, true);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'user_id');
    }

    public function assignedReports(): HasMany
    {
        return $this->hasMany(Report::class, 'teknisi_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'user_id');
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class, 'user_id');
    }
}
