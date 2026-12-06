<?php

namespace App\Http\Controllers;

use App\Models\RiwayatPerhitungan;
use Illuminate\Http\RedirectResponse;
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

        return view('riwayat_perhitungans.index', compact('riwayats'));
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

        return view('riwayat_perhitungans.show', compact(
            'riwayatPerhitungan',
            'sesiKriterias',
            'sesiAlternatifs',
            'totalBobot',
            'detailsByAltKrit',
            'idealsByKrit'
        ));
    }

    public function destroy(RiwayatPerhitungan $riwayatPerhitungan): RedirectResponse
    {
        $riwayatPerhitungan->delete();

        return redirect()->route('riwayat-perhitungans.index')
            ->with('success', 'Riwayat perhitungan berhasil dihapus.');
    }
}
