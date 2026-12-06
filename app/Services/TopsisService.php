<?php

namespace App\Services;

use App\Models\DetailPerhitungan;
use App\Models\HasilPerhitungan;
use App\Models\IdealPerhitungan;
use App\Models\Penilaian;
use App\Models\RiwayatPerhitungan;
use App\Models\SesiKeputusan;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TopsisService
{
    /**
     * Execute TOPSIS calculation for selected criteria & alternatives with per-calculation weights (scale 1..10).
     *
     * @param  array<int, float>|null  $kriteriaWeights  Map of [sesi_kriteria_id => bobot (1..10)] for active criteria
     * @param  array<int>|null         $selectedAltIds   List of active sesi_alternatif_id values
     */
    public function calculate(
        SesiKeputusan $sesi,
        ?int $userId = null,
        ?array $kriteriaWeights = null,
        ?array $selectedAltIds = null
    ): RiwayatPerhitungan {
        $allKriterias = $sesi->sesiKriterias()->with('kriteria')->orderBy('id')->get();
        $allAlternatifs = $sesi->sesiAlternatifs()->with('alternatif')->orderBy('id')->get();

        if ($kriteriaWeights !== null) {
            $activeKritIds = array_map('intval', array_keys($kriteriaWeights));
            $sesiKriterias = $allKriterias->filter(fn ($sk) => in_array((int) $sk->id, $activeKritIds, true))->values();
        } else {
            $sesiKriterias = $allKriterias->filter(fn ($sk) => (bool) $sk->digunakan)->values();
            if ($sesiKriterias->isEmpty()) {
                $sesiKriterias = $allKriterias;
            }
        }

        if ($selectedAltIds !== null) {
            $activeAltIds = array_map('intval', $selectedAltIds);
            $sesiAlternatifs = $allAlternatifs->filter(fn ($sa) => in_array((int) $sa->id, $activeAltIds, true))->values();
        } else {
            $sesiAlternatifs = $allAlternatifs->filter(fn ($sa) => (bool) $sa->digunakan)->values();
            if ($sesiAlternatifs->isEmpty()) {
                $sesiAlternatifs = $allAlternatifs;
            }
        }

        if ($sesiKriterias->isEmpty()) {
            throw new InvalidArgumentException('Pilih minimal 1 kriteria untuk menjalankan perhitungan.');
        }

        if ($sesiAlternatifs->isEmpty()) {
            throw new InvalidArgumentException('Pilih minimal 1 alternatif supplier untuk menjalankan perhitungan.');
        }

        // Resolve raw weights (scale 1..10) per active criterion
        $rawWeights = [];
        foreach ($sesiKriterias as $sk) {
            $w = $kriteriaWeights !== null
                ? (float) ($kriteriaWeights[$sk->id] ?? 0)
                : (float) ($sk->bobot ?? 5);

            if ($w < 0.01 || $w > 10) {
                throw new InvalidArgumentException("Bobot untuk kriteria {$sk->kriteria->nama} harus bernilai antara 1 sampai 10.");
            }
            $rawWeights[$sk->id] = $w;
        }

        $totalBobot = array_sum($rawWeights);
        if ($totalBobot <= 0.0) {
            throw new InvalidArgumentException('Total bobot kriteria harus lebih besar dari 0.');
        }

        $weights = [];
        foreach ($sesiKriterias as $sk) {
            $weights[$sk->id] = $rawWeights[$sk->id] / $totalBobot;
        }

        $penilaians = Penilaian::query()
            ->whereIn('sesi_alternatif_id', $sesiAlternatifs->pluck('id'))
            ->whereIn('sesi_kriterias_id', $sesiKriterias->pluck('id'))
            ->get()
            ->keyBy(fn (Penilaian $p): string => "{$p->sesi_alternatif_id}_{$p->sesi_kriterias_id}");

        // Step 1: Decision Matrix X_ij (resolving qualitative labels dynamically) & Sum of Squares
        $matrixX = [];
        $matrixLabels = [];
        $divisors = [];

        foreach ($sesiKriterias as $sk) {
            $sumSquares = 0.0;
            $opsiMap = $sk->opsiMap();

            foreach ($sesiAlternatifs as $sa) {
                $key = "{$sa->id}_{$sk->id}";
                $p = $penilaians[$key] ?? null;

                if ($sk->jenis_input === 'kualitatif') {
                    $label = trim((string) ($p?->nilai_teks ?? ''));
                    $lower = mb_strtolower($label);

                    if ($label !== '' && isset($opsiMap[$lower])) {
                        $val = (float) $opsiMap[$lower];
                    } elseif ($p && $p->nilai !== null && (float) $p->nilai > 0) {
                        $val = (float) $p->nilai;
                    } else {
                        $supplierName = $sa->alternatif->nama;
                        $kritName = $sk->kriteria->nama;
                        $detail = $label !== '' ? " (label \"{$label}\" belum diberi nilai angka)" : ' (belum diisi)';
                        throw new InvalidArgumentException("Penilaian kualitatif pada kriteria {$kritName} untuk supplier {$supplierName} belum lengkap{$detail}.");
                    }

                    $matrixX[$sa->id][$sk->id] = $val;
                    $matrixLabels[$sa->id][$sk->id] = $label !== '' ? $label : null;
                } else {
                    $val = ($p && $p->nilai !== null) ? (float) $p->nilai : 0.0;
                    if ($val <= 0.0) {
                        throw new InvalidArgumentException("Nilai kuantitatif pada kriteria {$sk->kriteria->nama} untuk supplier {$sa->alternatif->nama} harus lebih dari 0.");
                    }
                    $matrixX[$sa->id][$sk->id] = $val;
                    $matrixLabels[$sa->id][$sk->id] = null;
                }

                $sumSquares += $val * $val;
            }

            $divisors[$sk->id] = $sumSquares > 0.0 ? sqrt($sumSquares) : 1.0;
        }

        // Step 2 & 3: Normalized Matrix R_ij & Weighted Normalized Matrix Y_ij
        $matrixR = [];
        $matrixY = [];

        foreach ($sesiAlternatifs as $sa) {
            foreach ($sesiKriterias as $sk) {
                $r = $matrixX[$sa->id][$sk->id] / $divisors[$sk->id];
                $y = $r * $weights[$sk->id];
                $matrixR[$sa->id][$sk->id] = $r;
                $matrixY[$sa->id][$sk->id] = $y;
            }
        }

        // Step 4: Positive Ideal Solution (A+) and Negative Ideal Solution (A-)
        $idealPositif = [];
        $idealNegatif = [];

        foreach ($sesiKriterias as $sk) {
            $columnValues = [];
            foreach ($sesiAlternatifs as $sa) {
                $columnValues[] = $matrixY[$sa->id][$sk->id];
            }

            if ($sk->tipe === 'cost') {
                $idealPositif[$sk->id] = min($columnValues);
                $idealNegatif[$sk->id] = max($columnValues);
            } else {
                $idealPositif[$sk->id] = max($columnValues);
                $idealNegatif[$sk->id] = min($columnValues);
            }
        }

        // Step 5 & 6: Euclidean Distances (D+, D-) and Preference Value (V)
        $results = [];
        foreach ($sesiAlternatifs as $sa) {
            $sumPos = 0.0;
            $sumNeg = 0.0;

            foreach ($sesiKriterias as $sk) {
                $y = $matrixY[$sa->id][$sk->id];
                $sumPos += ($y - $idealPositif[$sk->id]) ** 2;
                $sumNeg += ($y - $idealNegatif[$sk->id]) ** 2;
            }

            $dPos = sqrt($sumPos);
            $dNeg = sqrt($sumNeg);
            $denom = $dPos + $dNeg;
            $preferensi = $denom > 0.0 ? ($dNeg / $denom) : ($sesiAlternatifs->count() === 1 ? 1.0 : 0.0);

            $results[] = [
                'sesi_alternatif_id' => $sa->id,
                'jarak_positif' => $dPos,
                'jarak_negatif' => $dNeg,
                'nilai_preferensi' => $preferensi,
            ];
        }

        usort($results, static function (array $a, array $b): int {
            $cmp = $b['nilai_preferensi'] <=> $a['nilai_preferensi'];
            if ($cmp !== 0) {
                return $cmp;
            }

            return $a['sesi_alternatif_id'] <=> $b['sesi_alternatif_id'];
        });

        // Step 7: Persist Snapshot to Database inside a Transaction
        return DB::transaction(function () use (
            $sesi,
            $userId,
            $allKriterias,
            $allAlternatifs,
            $sesiKriterias,
            $sesiAlternatifs,
            $rawWeights,
            $weights,
            $matrixX,
            $matrixLabels,
            $matrixR,
            $matrixY,
            $idealPositif,
            $idealNegatif,
            $results
        ): RiwayatPerhitungan {
            $now = now();

            // Persist latest active flags & weights on session records for convenience
            $activeSkIds = $sesiKriterias->pluck('id')->flip();
            foreach ($allKriterias as $sk) {
                $isActive = isset($activeSkIds[$sk->id]);
                $sk->update([
                    'digunakan' => $isActive,
                    'bobot' => $isActive ? $rawWeights[$sk->id] : $sk->bobot,
                ]);
            }

            $activeSaIds = $sesiAlternatifs->pluck('id')->flip();
            foreach ($allAlternatifs as $sa) {
                $sa->update([
                    'digunakan' => isset($activeSaIds[$sa->id]),
                ]);
            }

            $riwayat = RiwayatPerhitungan::create([
                'waktu' => $now,
                'users_id' => $userId ?? $sesi->users_id,
                'sesi_keputusans_id' => $sesi->id,
            ]);

            $idealRows = [];
            foreach ($sesiKriterias as $sk) {
                $idealRows[] = [
                    'ideal_positif' => round($idealPositif[$sk->id], 6),
                    'ideal_negatif' => round($idealNegatif[$sk->id], 6),
                    'bobot' => round($rawWeights[$sk->id], 4),
                    'bobot_normalisasi' => round($weights[$sk->id], 6),
                    'tipe' => $sk->tipe,
                    'sesi_kriterias_id' => $sk->id,
                    'riwayat_perhitungans_id' => $riwayat->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            IdealPerhitungan::insert($idealRows);

            $detailRows = [];
            foreach ($sesiAlternatifs as $sa) {
                foreach ($sesiKriterias as $sk) {
                    $detailRows[] = [
                        'nilai_awal' => round($matrixX[$sa->id][$sk->id], 6),
                        'nilai_label' => $matrixLabels[$sa->id][$sk->id],
                        'nilai_normalisasi' => round($matrixR[$sa->id][$sk->id], 6),
                        'nilai_terbobot' => round($matrixY[$sa->id][$sk->id], 6),
                        'riwayat_perhitungans_id' => $riwayat->id,
                        'sesi_kriterias_id' => $sk->id,
                        'sesi_alternatif_id' => $sa->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            DetailPerhitungan::insert($detailRows);

            $hasilRows = [];
            foreach ($results as $index => $row) {
                $hasilRows[] = [
                    'jarak_positif' => round($row['jarak_positif'], 6),
                    'jarak_negatif' => round($row['jarak_negatif'], 6),
                    'nilai_preferensi' => round($row['nilai_preferensi'], 6),
                    'ranking' => $index + 1,
                    'riwayat_perhitungans_id' => $riwayat->id,
                    'sesi_alternatif_id' => $row['sesi_alternatif_id'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            HasilPerhitungan::insert($hasilRows);

            $sesi->update(['status' => 'selesai']);

            return $riwayat;
        });
    }
}
