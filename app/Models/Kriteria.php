<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kriteria extends Model
{
    protected $table = 'kriterias';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'enum',
        'jenis_input',
        'satuan',
        'bobot_default',
        'is_master',
    ];

    protected function casts(): array
    {
        return [
            'bobot_default' => 'float',
            'is_master' => 'boolean',
        ];
    }

    public function scopeMaster(Builder $query): Builder
    {
        return $query->where('is_master', true);
    }

    public static function generateNextCode(string $prefix = 'C'): string
    {
        $maxNum = 0;
        $pattern = '/^' . preg_quote($prefix, '/') . '(\d+)$/i';

        foreach (static::pluck('kode') as $kode) {
            if (preg_match($pattern, (string) $kode, $m)) {
                $maxNum = max($maxNum, (int) $m[1]);
            }
        }

        $next = max($maxNum + 1, static::master()->count() + 1);
        while (static::where('kode', $prefix . $next)->exists()) {
            $next++;
        }

        return $prefix . $next;
    }

    public function sesiKriterias(): HasMany
    {
        return $this->hasMany(SesiKriteria::class, 'kriterias_id');
    }
}
