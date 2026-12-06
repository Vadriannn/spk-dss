@extends('layouts.app')

@section('title', 'Laporan Hasil Evaluasi — Faency.id')

@section('content')
@php
    $winner = $riwayatPerhitungan->hasilPerhitungans->first();
    $runnerUp = $riwayatPerhitungan->hasilPerhitungans->skip(1)->first();
    $topThree = $riwayatPerhitungan->hasilPerhitungans->take(3);

    $fmtNum = function (float $val, int $maxDec = 2): string {
        if (abs($val - round($val)) < 0.00001) {
            return number_format($val, 0, ',', '.');
        }
        return rtrim(rtrim(number_format($val, $maxDec, ',', '.'), '0'), ',');
    };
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
                Dihitung pada {{ $riwayatPerhitungan->waktu->format('d M Y, H:i') }} WIB &middot;
                Melibatkan <strong>{{ $riwayatPerhitungan->hasilPerhitungans->count() }} supplier</strong> dan <strong>{{ $sesiKriterias->count() }} kriteria</strong> &middot;
                Oleh {{ $riwayatPerhitungan->user?->nama ?? '-' }}
            </p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-2 shrink-0">
            @if (($siblingCount ?? 0) >= 2)
                <a href="{{ route('riwayat-perhitungans.compare', ['sesi_id' => $riwayatPerhitungan->sesi_keputusans_id]) }}"
                   class="px-3.5 py-2 rounded-md border border-teal-200 bg-teal-50/70 hover:bg-teal-100/70 text-teal-800 text-xs font-semibold transition">
                    Bandingkan {{ $siblingCount }} Skenario
                </a>
            @endif
            @if ($riwayatPerhitungan->sesiKeputusan->status !== 'selesai')
                <form action="{{ route('sesi-keputusans.toggle-status', $riwayatPerhitungan->sesiKeputusan) }}" method="POST" class="inline">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="px-3.5 py-2 rounded-md border border-teal-700 bg-white hover:bg-teal-50 text-teal-800 text-xs font-semibold transition cursor-pointer">
                        Tetapkan Keputusan Selesai
                    </button>
                </form>
            @endif
            <a href="{{ route('sesi-keputusans.show', $riwayatPerhitungan->sesiKeputusan) }}"
               class="px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                Ubah Kriteria / Hitung Ulang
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
                        Berdasarkan evaluasi {{ $riwayatPerhitungan->hasilPerhitungans->count() }} supplier menggunakan {{ $sesiKriterias->count() }} kriteria terpilih,
                        <strong>{{ $winner->sesiAlternatif->alternatif->nama }}</strong> memperoleh skor preferensi tertinggi sebesar
                        <strong class="tabular-nums text-slate-900">{{ number_format($winner->nilai_preferensi, 4) }}</strong>@if ($runnerUp), unggul selisih <strong class="tabular-nums">{{ number_format($winner->nilai_preferensi - $runnerUp->nilai_preferensi, 4) }}</strong> poin di atas peringkat kedua ({{ $runnerUp->sesiAlternatif->alternatif->nama }})@endif.
                    </p>
                </div>

                <div class="shrink-0 bg-slate-50 border border-slate-200 rounded-md px-4 py-3 text-right">
                    <div class="text-[11px] font-medium text-slate-500">Skor Peringkat #1</div>
                    <div class="text-2xl font-bold text-teal-700 tabular-nums mt-0.5">{{ number_format($winner->nilai_preferensi, 4) }}</div>
                </div>
            </div>

            <!-- Head-to-Head Comparison of Top 3 Suppliers -->
            @if ($topThree->count() >= 2)
                <div class="mt-5 pt-4 border-t border-slate-200/80">
                    <div class="text-xs font-bold text-slate-800 mb-2.5">Perbandingan Profil {{ $topThree->count() }} Kandidat Teratas</div>
                    <div class="overflow-x-auto border border-slate-200 rounded-md">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50/80 text-[11px] font-semibold text-slate-600">
                                <tr>
                                    <th class="px-3.5 py-2 text-left">Kriteria &amp; Bobot</th>
                                    @foreach ($topThree as $top)
                                        <th class="px-3.5 py-2 text-left {{ $top->ranking === 1 ? 'bg-teal-50/60 text-teal-900' : '' }}">
                                            #{{ $top->ranking }} {{ $top->sesiAlternatif->alternatif->nama }}
                                            <span class="font-normal text-slate-400 tabular-nums">({{ number_format($top->nilai_preferensi, 4) }})</span>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($sesiKriterias as $sk)
                                    @php $ideal = $idealsByKrit->get($sk->id); @endphp
                                    <tr>
                                        <td class="px-3.5 py-2 text-slate-700 font-medium whitespace-nowrap">
                                            {{ $sk->kriteria->nama }}
                                            <span class="text-[11px] text-slate-400 tabular-nums ml-1">
                                                (Bobot {{ $ideal ? $fmtNum($ideal->bobot, 1) : '-' }} &middot; {{ ($ideal?->tipe ?? $sk->tipe) === 'cost' ? 'Biaya' : 'Keuntungan' }})
                                            </span>
                                        </td>
                                        @foreach ($topThree as $top)
                                            @php
                                                $d = $detailsByAltKrit->get("{$top->sesi_alternatif_id}_{$sk->id}");
                                                $satuan = $sk->kriteria->satuan;
                                            @endphp
                                            <td class="px-3.5 py-2 whitespace-nowrap {{ $top->ranking === 1 ? 'bg-teal-50/30 font-semibold text-slate-900' : 'text-slate-700' }}">
                                                @if ($d)
                                                    @if ($d->nilai_label)
                                                        <span>{{ $d->nilai_label }}</span>
                                                        <span class="text-[11px] text-slate-400 font-normal tabular-nums">({{ $fmtNum($d->nilai_awal) }})</span>
                                                    @else
                                                        <span class="tabular-nums">{{ $satuan === 'Rp' ? 'Rp ' . $fmtNum($d->nilai_awal) : $fmtNum($d->nilai_awal) . ($satuan ? ' ' . $satuan : '') }}</span>
                                                    @endif
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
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
            Rincian Matriks Perhitungan TOPSIS
        </button>
    </div>

    <!-- ========================================== -->
    <!-- PANEL 1: PERINGKAT AKHIR SUPPLIER          -->
    <!-- ========================================== -->
    <div id="res-panel-ranking" class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">Tabel Pemeringkatan Supplier</h2>
            <p class="text-xs text-slate-500 mt-0.5">Skor akhir (V) berkisar antara 0 sampai 1. Semakin mendekati 1 berarti supplier semakin mendekati solusi ideal.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3 text-left w-20">Peringkat</th>
                        <th class="px-4 py-3 text-left w-20">Kode</th>
                        <th class="px-4 py-3 text-left">Nama Supplier</th>
                        <th class="px-4 py-3 text-right">Jarak Positif (D<sup>+</sup>)</th>
                        <th class="px-4 py-3 text-right">Jarak Negatif (D<sup>&minus;</sup>)</th>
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
        <!-- 1. Bobot & Solusi Ideal -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">1. Bobot Perhitungan (Skala 1&ndash;10) &amp; Solusi Ideal (A<sup>+</sup> / A<sup>&minus;</sup>)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Menampilkan kriteria yang dipilih beserta bobot yang dimasukkan saat perhitungan dijalankan.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Kode</th>
                            <th class="px-4 py-2.5 text-left">Nama Kriteria</th>
                            <th class="px-4 py-2.5 text-left">Sifat</th>
                            <th class="px-4 py-2.5 text-right">Bobot Input (1&ndash;10)</th>
                            <th class="px-4 py-2.5 text-right">Bobot Normalisasi (W)</th>
                            <th class="px-4 py-2.5 text-right">Ideal Positif (A<sup>+</sup>)</th>
                            <th class="px-4 py-2.5 text-right">Ideal Negatif (A<sup>&minus;</sup>)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sesiKriterias as $sk)
                            @php
                                $ideal = $idealsByKrit->get($sk->id);
                                $tipeSnap = $ideal?->tipe ?? $sk->tipe;
                                $bobotSnap = $ideal?->bobot ?? $sk->bobot;
                                $wSnap = ($ideal && $ideal->bobot_normalisasi > 0)
                                    ? $ideal->bobot_normalisasi
                                    : ($totalBobot > 0 ? $bobotSnap / $totalBobot : 0);
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-2.5 font-semibold text-slate-600 tabular-nums">{{ $sk->kriteria->kode }}</td>
                                <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $sk->kriteria->nama }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-medium {{ $tipeSnap === 'cost' ? 'bg-amber-50 text-amber-800' : 'bg-teal-50 text-teal-800' }}">
                                        {{ $tipeSnap === 'cost' ? 'Biaya (Cost)' : 'Keuntungan (Benefit)' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-slate-800">{{ $fmtNum((float) $bobotSnap, 2) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-slate-700">{{ number_format($wSnap, 4) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-teal-700">{{ $ideal ? number_format($ideal->ideal_positif, 4) : '-' }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-slate-600">{{ $ideal ? number_format($ideal->ideal_negatif, 4) : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. Matriks Keputusan Awal (X) dengan Label Kualitatif + Nilai Konversi -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">2. Matriks Nilai Awal &amp; Konversi Kualitatif (X)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Nilai mentah kuantitatif serta hasil konversi angka dari penilaian kualitatif tiap supplier.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-2.5 text-left w-16">Kode</th>
                            <th class="px-4 py-2.5 text-left">Nama Supplier</th>
                            @foreach ($sesiKriterias as $sk)
                                <th class="px-3 py-2.5 text-right" title="{{ $sk->kriteria->nama }}">{{ $sk->kriteria->kode }}</th>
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
                                    <td class="px-3 py-2 text-right tabular-nums text-slate-700 whitespace-nowrap">
                                        @if ($d)
                                            @if ($d->nilai_label)
                                                <span class="text-slate-600">{{ $d->nilai_label }}</span>
                                                <span class="font-semibold text-slate-900 ml-1">({{ $fmtNum($d->nilai_awal) }})</span>
                                            @else
                                                <span class="font-medium text-slate-900">{{ $fmtNum($d->nilai_awal) }}</span>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 3 & 4. Matriks R dan Y -->
        @foreach ([
            ['title' => '3. Matriks Ternormalisasi (R)', 'desc' => 'Hasil pembagian nilai matriks X dengan akar jumlah kuadrat kolom kriteria.', 'field' => 'nilai_normalisasi'],
            ['title' => '4. Matriks Ternormalisasi Terbobot (Y)', 'desc' => 'Hasil perkalian matriks normalisasi (R) dengan bobot ternormalisasi (W).', 'field' => 'nilai_terbobot'],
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
                                            {{ $d ? number_format($d->{$matrix['field']}, 4) : '-' }}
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
