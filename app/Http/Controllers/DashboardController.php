<?php

namespace App\Http\Controllers;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\RiwayatPerhitungan;
use App\Models\SesiKeputusan;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $isManager = auth()->user()?->isManager() ?? false;
        $totalKriteria = Kriteria::master()->count();
        $totalAlternatif = Alternatif::master()->count();
        $totalSesi = SesiKeputusan::count();
        $totalRiwayat = $isManager ? RiwayatPerhitungan::count() : 0;

        $latestRiwayat = $isManager
            ? RiwayatPerhitungan::with([
                'sesiKeputusan',
                'user',
                'hasilPerhitungans' => fn ($q) => $q->orderBy('ranking')->with('sesiAlternatif.alternatif'),
            ])->latest('id')->first()
            : null;

        $recentSesis = SesiKeputusan::with(['user', 'latestRiwayat'])
            ->withCount(['sesiKriterias', 'sesiAlternatifs', 'riwayatPerhitungans'])
            ->latest('id')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalKriteria',
            'totalAlternatif',
            'totalSesi',
            'totalRiwayat',
            'latestRiwayat',
            'recentSesis'
        ));
    }
}

