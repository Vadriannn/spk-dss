<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alternatif extends Model
{
    protected $table = 'alternatifs';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'is_master',
    ];

    protected function casts(): array
    {
        return [
            'is_master' => 'boolean',
        ];
    }

    public function scopeMaster(Builder $query): Builder
    {
        return $query->where('is_master', true);
    }

    public function sesiAlternatifs(): HasMany
    {
        return $this->hasMany(SesiAlternatif::class, 'alternatifs_id');
    }
}

