<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $table = 'roles';

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'roles_id');
    }

    public static function managerRole(): self
    {
        return static::firstOrCreate(
            ['kode' => 'manager'],
            ['nama' => 'Manager']
        );
    }

    public static function staffRole(): self
    {
        return static::firstOrCreate(
            ['kode' => 'staff'],
            ['nama' => 'Staff']
        );
    }
}
