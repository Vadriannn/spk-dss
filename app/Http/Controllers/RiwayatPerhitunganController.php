<?php

namespace App\Http\Controllers;

use App\Models\RiwayatPerhitungan;
use App\Models\SesiKeputusan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatPerhitunganController extends Controller
{
    public function index(): View
    {
        $riwayats = RiwayatPerhitungan::with([
            'sesiKeputusan',
            'user',
            'hasilPerhitungans' => fn ($q) => $q->orderBy('ranking')->with('sesiAlternatif.alternatif'),
        ])
            ->withCount(['hasilPerhitungans', 'idealPerhitungans'])
            ->latest('id')
            ->paginate(15);

        $sesiRunCounts = RiwayatPerhitungan::query()
            ->selectRaw('sesi_keputusans_id, COUNT(*) as total')
            ->groupBy('sesi_keputusans_id')
            ->pluck('total', 'sesi_keputusans_id');

        return view('riwayat_perhitungans.index', compact('riwayats', 'sesiRunCounts'));
    }

    public function show(RiwayatPerhitungan $riwayatPerhitungan): View
    {
        $riwayatPerhitungan->load([
            'sesiKeputusan',
            'user',
            'idealPerhitungans' => fn ($q) => $q->orderBy('sesi_kriterias_id')->with('sesiKriteria.kriteria'),
            'detailPerhitungans',
            'hasilPerhitungans' => fn ($q) => $q->orderBy('ranking')->with('sesiAlternatif.alternatif'),
        ]);

        // Only criteria & alternatives actually included in THIS calculation snapshot
        $ideals = $riwayatPerhitungan->idealPerhitungans;
        $sesiKriterias = $ideals->map(fn ($i) => $i->sesiKriteria)->filter()->values();
        $sesiAlternatifs = $riwayatPerhitungan->hasilPerhitungans
            ->sortBy('sesi_alternatif_id')
            ->map(fn ($h) => $h->sesiAlternatif)
            ->filter()
            ->values();

        $totalBobot = (float) $ideals->sum('bobot');

        $detailsByAltKrit = $riwayatPerhitungan->detailPerhitungans->keyBy(
            fn ($d): string => "{$d->sesi_alternatif_id}_{$d->sesi_kriterias_id}"
        );

        $idealsByKrit = $ideals->keyBy('sesi_kriterias_id');
        $siblingCount = RiwayatPerhitungan::where('sesi_keputusans_id', $riwayatPerhitungan->sesi_keputusans_id)->count();

        return view('riwayat_perhitungans.show', compact(
            'riwayatPerhitungan',
            'sesiKriterias',
            'sesiAlternatifs',
            'totalBobot',
            'detailsByAltKrit',
            'idealsByKrit',
            'siblingCount'
        ));
    }

    public function compare(Request $request): View|RedirectResponse
    {
        $sesiId = $request->integer('sesi_id');
        $requestedIds = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

        $sesi = null;
        if ($sesiId) {
            $sesi = SesiKeputusan::find($sesiId);
        } elseif ($requestedIds !== []) {
            $firstRun = RiwayatPerhitungan::find($requestedIds[0]);
            $sesi = $firstRun?->sesiKeputusan;
        } else {
            $sesiWithMultiple = RiwayatPerhitungan::query()
                ->selectRaw('sesi_keputusans_id, COUNT(*) as total')
                ->groupBy('sesi_keputusans_id')
                ->havingRaw('COUNT(*) >= 2')
                ->orderByDesc('sesi_keputusans_id')
                ->value('sesi_keputusans_id');
            $sesi = $sesiWithMultiple ? SesiKeputusan::find($sesiWithMultiple) : SesiKeputusan::latest('id')->first();
        }

        if (! $sesi) {
            return redirect()->route('riwayat-perhitungans.index')
                ->withErrors(['perbandingan' => 'Belum ada sesi evaluasi yang dapat dibandingkan.']);
        }

        $allSesisWithMultiple = SesiKeputusan::whereHas('riwayatPerhitungans', operator: '>=', count: 2)
            ->withCount('riwayatPerhitungans')
            ->latest('id')
            ->get();

        $allRuns = RiwayatPerhitungan::where('sesi_keputusans_id', $sesi->id)
            ->with([
                'user',
                'idealPerhitungans.sesiKriteria.kriteria',
                'hasilPerhitungans' => fn ($q) => $q->orderBy('ranking')->with('sesiAlternatif.alternatif'),
            ])
            ->orderByDesc('id')
            ->get();

        if ($allRuns->count() < 2) {
            return redirect()->route('sesi-keputusans.show', $sesi)
                ->withErrors(['perbandingan' => 'Sesi ini baru memiliki ' . $allRuns->count() . ' riwayat perhitungan. Jalankan minimal 2 perhitungan dengan bobot berbeda untuk membandingkan skenario.']);
        }

        $selectedRuns = $requestedIds !== []
            ? $allRuns->whereIn('id', $requestedIds)->take(4)->values()
            : $allRuns->take(3)->values();

        if ($selectedRuns->count() < 2) {
            $selectedRuns = $allRuns->take(2)->values();
        }

        // Display oldest -> newest left-to-right for intuitive progression
        $selectedRuns = $selectedRuns->sortBy('id')->values();

        // Collect union of criteria & suppliers across compared runs
        $kriteriaList = collect();
        $supplierRows = [];

        foreach ($selectedRuns as $run) {
            foreach ($run->idealPerhitungans as $ideal) {
                $sk = $ideal->sesiKriteria;
                if ($sk && ! $kriteriaList->has($sk->id)) {
                    $kriteriaList->put($sk->id, $sk);
                }
            }

            foreach ($run->hasilPerhitungans as $hasil) {
                $sa = $hasil->sesiAlternatif;
                if (! $sa || ! $sa->alternatif) {
                    continue;
                }
                if (! isset($supplierRows[$sa->id])) {
                    $supplierRows[$sa->id] = [
                        'sa' => $sa,
                        'alternatif' => $sa->alternatif,
                        'runs' => [],
                        'best_rank' => $hasil->ranking,
                    ];
                }
                $supplierRows[$sa->id]['runs'][$run->id] = $hasil;
                $supplierRows[$sa->id]['best_rank'] = min($supplierRows[$sa->id]['best_rank'], $hasil->ranking);
            }
        }

        $latestComparedRun = $selectedRuns->last();
        usort($supplierRows, function (array $a, array $b) use ($latestComparedRun): int {
            $rankA = $a['runs'][$latestComparedRun->id]->ranking ?? 9999;
            $rankB = $b['runs'][$latestComparedRun->id]->ranking ?? 9999;
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            return $a['best_rank'] <=> $b['best_rank'];
        });

        $winnerIds = $selectedRuns
            ->map(fn ($r) => $r->hasilPerhitungans->first()?->sesi_alternatif_id)
            ->filter()
            ->unique()
            ->values();
        $isConsistentWinner = $winnerIds->count() === 1;
        $consistentWinnerAlt = $isConsistentWinner
            ? $selectedRuns->last()->hasilPerhitungans->first()?->sesiAlternatif?->alternatif
            : null;

        return view('riwayat_perhitungans.compare', compact(
            'sesi',
            'allSesisWithMultiple',
            'allRuns',
            'selectedRuns',
            'kriteriaList',
            'supplierRows',
            'isConsistentWinner',
            'consistentWinnerAlt'
        ));
    }

    public function destroy(RiwayatPerhitungan $riwayatPerhitungan): RedirectResponse
    {
        $riwayatPerhitungan->delete();

        return redirect()->route('riwayat-perhitungans.index')
            ->with('success', 'Riwayat perhitungan berhasil dihapus.');
    }
}
