@extends('layouts.app')

@section('title', 'Laporan Hasil Evaluasi — Faency.id')

@section('content')
@php
    $winner = $riwayatPerhitungan->hasilPerhitungans->first();
    $runnerUp = $riwayatPerhitungan->hasilPerhitungans->skip(1)->first();
@endphp

<div class="space-y-6">
    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <div class="no-print flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <a href="{{ route('riwayat-perhitungans.index') }}" class="hover:text-teal-700 font-medium">Hasil &amp; Riwayat</a>
                <span>/</span>
                <span class="text-slate-700 font-medium">Laporan Evaluasi</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">{{ $riwayatPerhitungan->sesiKeputusan->nama }}</h1>
            <p class="text-xs text-slate-500 mt-1">
                Dihitung pada {{ $riwayatPerhitungan->waktu->format('d M Y, H:i') }} WIB &middot; Oleh {{ $riwayatPerhitungan->user?->nama ?? '-' }}
            </p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('sesi-keputusans.show', $riwayatPerhitungan->sesiKeputusan) }}"
               class="px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                Ubah Nilai / Bobot
            </a>
            <button type="button" onclick="window.print()"
                    class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                <span>Cetak Laporan</span>
            </button>
        </div>
    </div>

    <!-- Executive Decision Summary -->
    @if ($winner)
        <div class="bg-white border border-slate-200 border-l-4 border-l-teal-700 rounded-lg p-5 print-flat">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="space-y-1">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-teal-700">Kesimpulan Rekomendasi</div>
                    <div class="text-base sm:text-lg font-bold text-slate-900">
                        {{ $winner->sesiAlternatif->alternatif->nama }} ({{ $winner->sesiAlternatif->alternatif->kode }}) direkomendasikan sebagai pemasok utama.
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed max-w-3xl">
                        Dari total {{ $riwayatPerhitungan->hasilPerhitungans->count() }} supplier yang dievaluasi pada {{ $sesiKriterias->count() }} kriteria,
                        <strong>{{ $winner->sesiAlternatif->alternatif->nama }}</strong> memperoleh skor kelayakan tertinggi sebesar
                        <strong class="tabular-nums text-slate-900">{{ number_format($winner->nilai_preferensi, 4) }}</strong>@if ($runnerUp), unggul selisih <strong class="tabular-nums">{{ number_format($winner->nilai_preferensi - $runnerUp->nilai_preferensi, 4) }}</strong> poin di atas peringkat kedua ({{ $runnerUp->sesiAlternatif->alternatif->nama }})@endif.
                    </p>
                </div>

                <div class="shrink-0 bg-slate-50 border border-slate-200 rounded-md px-4 py-3 text-right">
                    <div class="text-[11px] font-medium text-slate-500">Skor Peringkat #1</div>
                    <div class="text-2xl font-bold text-teal-700 tabular-nums mt-0.5">{{ number_format($winner->nilai_preferensi, 4) }}</div>
                </div>
            </div>

            <!-- Top 3 Summary Strip -->
            @if ($riwayatPerhitungan->hasilPerhitungans->count() >= 2)
                <div class="mt-4 pt-4 border-t border-slate-200/80 grid grid-cols-1 md:grid-cols-3 gap-3">
                    @foreach ($riwayatPerhitungan->hasilPerhitungans->take(3) as $top)
                        <div class="rounded-md border {{ $top->ranking === 1 ? 'border-teal-200 bg-teal-50/40' : 'border-slate-200 bg-slate-50/50' }} px-3.5 py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[11px] font-semibold {{ $top->ranking === 1 ? 'text-teal-800' : 'text-slate-500' }}">
                                    Peringkat #{{ $top->ranking }} &middot; {{ $top->sesiAlternatif->alternatif->kode }}
                                </div>
                                <div class="text-sm font-bold text-slate-900 truncate mt-0.5">{{ $top->sesiAlternatif->alternatif->nama }}</div>
                            </div>
                            <div class="text-right shrink-0 tabular-nums">
                                <div class="text-sm font-bold text-slate-900">{{ number_format($top->nilai_preferensi, 4) }}</div>
                                <div class="text-[10.5px] text-slate-400">{{ number_format($top->nilai_preferensi * 100, 1) }}%</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    <!-- View Mode Tabs -->
    <div class="no-print border-b border-slate-200 flex items-center gap-6 text-sm">
        <button type="button" id="res-tab-ranking" onclick="switchResultTab('ranking')"
                class="py-3 border-b-2 border-teal-700 text-teal-800 font-semibold text-[13.5px] transition cursor-pointer">
            Peringkat Lengkap ({{ $riwayatPerhitungan->hasilPerhitungans->count() }} Supplier)
        </button>
        <button type="button" id="res-tab-detail" onclick="switchResultTab('detail')"
                class="py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-800 font-semibold text-[13.5px] transition cursor-pointer">
            Rincian Perhitungan TOPSIS
        </button>
    </div>

    <!-- ========================================== -->
    <!-- PANEL 1: PERINGKAT AKHIR SUPPLIER          -->
    <!-- ========================================== -->
    <div id="res-panel-ranking" class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Tabel Pemeringkatan Supplier</h2>
                <p class="text-xs text-slate-500 mt-0.5">Skor akhir berkisar antara 0 sampai 1. Semakin mendekati 1 berarti supplier semakin mendekati kriteria ideal.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3 text-left w-20">Peringkat</th>
                        <th class="px-4 py-3 text-left w-20">Kode</th>
                        <th class="px-4 py-3 text-left">Nama Supplier</th>
                        <th class="px-4 py-3 text-right">Jarak Ideal Positif (D<sup>+</sup>)</th>
                        <th class="px-4 py-3 text-right">Jarak Ideal Negatif (D<sup>&minus;</sup>)</th>
                        <th class="px-4 py-3 text-right">Skor Akhir (V)</th>
                        <th class="px-5 py-3 text-left w-40 hidden sm:table-cell">Proporsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($riwayatPerhitungan->hasilPerhitungans as $hasil)
                        @php $pct = min(100, max(0, round($hasil->nilai_preferensi * 100, 1))); @endphp
                        <tr class="{{ $hasil->ranking === 1 ? 'bg-teal-50/40' : 'hover:bg-slate-50/70' }}">
                            <td class="px-4 py-3 tabular-nums whitespace-nowrap">
                                @if ($hasil->ranking === 1)
                                    <span class="inline-flex px-2 py-0.5 rounded bg-teal-700 text-white font-bold">#1</span>
                                @elseif ($hasil->ranking <= 3)
                                    <span class="inline-flex px-2 py-0.5 rounded bg-slate-200 text-slate-800 font-semibold">#{{ $hasil->ranking }}</span>
                                @else
                                    <span class="text-slate-500 font-medium pl-1.5">#{{ $hasil->ranking }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-500 tabular-nums">{{ $hasil->sesiAlternatif->alternatif->kode }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900 text-[13px]">
                                {{ $hasil->sesiAlternatif->alternatif->nama }}
                                @if ($hasil->ranking === 1)
                                    <span class="ml-1.5 px-2 py-0.5 rounded text-[10.5px] font-semibold bg-teal-100/80 text-teal-800">Rekomendasi Utama</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right text-slate-600 tabular-nums">{{ number_format($hasil->jarak_positif, 4) }}</td>
                            <td class="px-4 py-3 text-right text-slate-600 tabular-nums">{{ number_format($hasil->jarak_negatif, 4) }}</td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900 text-[13px] tabular-nums">{{ number_format($hasil->nilai_preferensi, 4) }}</td>
                            <td class="px-5 py-3 hidden sm:table-cell">
                                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="h-1.5 rounded-full {{ $hasil->ranking === 1 ? 'bg-teal-700' : 'bg-slate-400' }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- PANEL 2: RINCIAN PERHITUNGAN TEKNIS        -->
    <!-- ========================================== -->
    <div id="res-panel-detail" class="hidden print-show space-y-6">
        <!-- Bobot & Solusi Ideal -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">1. Bobot Ternormalisasi &amp; Solusi Ideal (A<sup>+</sup> dan A<sup>&minus;</sup>)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Nilai rujukan terbaik (A<sup>+</sup>) dan terendah (A<sup>&minus;</sup>) pada setiap kriteria setelah pembobotan.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Kode</th>
                            <th class="px-4 py-2.5 text-left">Nama Kriteria</th>
                            <th class="px-4 py-2.5 text-left">Sifat</th>
                            <th class="px-4 py-2.5 text-right">Bobot Awal</th>
                            <th class="px-4 py-2.5 text-right">Bobot Normal (W)</th>
                            <th class="px-4 py-2.5 text-right">Solusi Ideal Positif (A<sup>+</sup>)</th>
                            <th class="px-4 py-2.5 text-right">Solusi Ideal Negatif (A<sup>&minus;</sup>)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sesiKriterias as $sk)
                            @php $ideal = $idealsByKrit->get($sk->id); @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-2.5 font-semibold text-slate-600 tabular-nums">{{ $sk->kriteria->kode }}</td>
                                <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $sk->kriteria->nama }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-medium {{ $sk->tipe === 'cost' ? 'bg-amber-50 text-amber-800' : 'bg-teal-50 text-teal-800' }}">
                                        {{ $sk->tipe === 'cost' ? 'Biaya (Cost)' : 'Keuntungan (Benefit)' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ number_format($sk->bobot, 2) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-slate-700 font-medium">{{ number_format($totalBobot > 0 ? $sk->bobot / $totalBobot : 0, 4) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-teal-700">{{ $ideal ? number_format($ideal->ideal_positif, 4) : '-' }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-slate-600">{{ $ideal ? number_format($ideal->ideal_negatif, 4) : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Matriks X, R, Y -->
        @foreach ([
            ['title' => '2. Matriks Nilai Awal (X)', 'desc' => 'Skor mentah setiap supplier pada masing-masing kriteria.', 'field' => 'nilai_awal', 'decimals' => 2],
            ['title' => '3. Matriks Ternormalisasi (R)', 'desc' => 'Hasil pembagian nilai awal dengan akar jumlah kuadrat kolom kriteria.', 'field' => 'nilai_normalisasi', 'decimals' => 4],
            ['title' => '4. Matriks Ternormalisasi Terbobot (Y)', 'desc' => 'Hasil perkalian matriks normalisasi (R) dengan bobot normal (W).', 'field' => 'nilai_terbobot', 'decimals' => 4],
        ] as $matrix)
            <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
                <div class="px-5 py-3.5 border-b border-slate-200">
                    <h2 class="text-sm font-bold text-slate-900">{{ $matrix['title'] }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $matrix['desc'] }}</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-2.5 text-left w-16">Kode</th>
                                <th class="px-4 py-2.5 text-left">Nama Supplier</th>
                                @foreach ($sesiKriterias as $sk)
                                    <th class="px-3 py-2.5 text-right tabular-nums" title="{{ $sk->kriteria->nama }}">
                                        {{ $sk->kriteria->kode }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($sesiAlternatifs as $sa)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-4 py-2 font-semibold text-slate-500 tabular-nums">{{ $sa->alternatif->kode }}</td>
                                    <td class="px-4 py-2 font-medium text-slate-900">{{ $sa->alternatif->nama }}</td>
                                    @foreach ($sesiKriterias as $sk)
                                        @php $d = $detailsByAltKrit->get("{$sa->id}_{$sk->id}"); @endphp
                                        <td class="px-3 py-2 text-right tabular-nums text-slate-700">
                                            {{ $d ? number_format($d->{$matrix['field']}, $matrix['decimals']) : '-' }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
</div>

@push('scripts')
<script>
    function switchResultTab(tab) {
        const isRanking = tab === 'ranking';
        document.getElementById('res-panel-ranking').classList.toggle('hidden', !isRanking);
        document.getElementById('res-panel-detail').classList.toggle('hidden', isRanking);

        document.getElementById('res-tab-ranking').className = 'py-3 border-b-2 font-semibold text-[13.5px] transition cursor-pointer ' +
            (isRanking ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500 hover:text-slate-800');
        document.getElementById('res-tab-detail').className = 'py-3 border-b-2 font-semibold text-[13.5px] transition cursor-pointer ' +
            (!isRanking ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500 hover:text-slate-800');
    }
</script>
@endpush
@endsection
