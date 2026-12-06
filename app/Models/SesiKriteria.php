<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiKriteria extends Model
{
    protected $table = 'sesi_kriterias';

    protected $fillable = [
        'bobot',
        'tipe',
        'digunakan',
        'jenis_input',
        'opsi_kualitatif',
        'sesi_keputusans_id',
        'kriterias_id',
    ];

    protected function casts(): array
    {
        return [
            'bobot' => 'float',
            'digunakan' => 'boolean',
            'opsi_kualitatif' => 'array',
        ];
    }

    /**
     * Map qualitative label (case-insensitive) to its configured numeric score in this session.
     *
     * @return array<string, float>
     */
    public function opsiMap(): array
    {
        $map = [];
        foreach ($this->opsi_kualitatif ?? [] as $item) {
            $label = trim((string) ($item['label'] ?? ''));
            if ($label !== '' && isset($item['nilai']) && is_numeric($item['nilai'])) {
                $map[mb_strtolower($label)] = (float) $item['nilai'];
            }
        }

        return $map;
    }

    public function sesiKeputusan(): BelongsTo
    {
        return $this->belongsTo(SesiKeputusan::class, 'sesi_keputusans_id');
    }

    public function kriteria(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class, 'kriterias_id');
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'sesi_kriterias_id');
    }

    public function idealPerhitungans(): HasMany
    {
        return $this->hasMany(IdealPerhitungan::class, 'sesi_kriterias_id');
    }

    public function detailPerhitungans(): HasMany
    {
        return $this->hasMany(DetailPerhitungan::class, 'sesi_kriterias_id');
    }
}
