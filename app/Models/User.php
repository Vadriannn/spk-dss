<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['nama', 'email', 'roles_id', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $with = ['role'];

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (empty($user->roles_id)) {
                $user->roles_id = Role::managerRole()->id;
            }
        });
    }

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
        ];
    }

    /**
     * Map `name` transparently to `nama` for compatibility with Laravel helpers.
     *
     * @return Attribute<string|null, string>
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value, array $attributes): ?string => $attributes['nama'] ?? null,
            set: fn (string $value): array => ['nama' => $value],
        );
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'roles_id');
    }

    public function isManager(): bool
    {
        return ($this->role?->kode ?? 'manager') === 'manager';
    }

    public function isStaff(): bool
    {
        return $this->role?->kode === 'staff';
    }

    public function roleLabel(): string
    {
        return $this->role?->nama ?? 'Manager';
    }

    public function sesiKeputusans(): HasMany
    {
        return $this->hasMany(SesiKeputusan::class, 'users_id');
    }

    public function riwayatPerhitungans(): HasMany
    {
        return $this->hasMany(RiwayatPerhitungan::class, 'users_id');
    }
}
