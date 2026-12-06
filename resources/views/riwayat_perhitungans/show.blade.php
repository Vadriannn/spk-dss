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

    <!-- ============================================================ -->
    <!-- PANEL 2: RINCIAN PERHITUNGAN TOPSIS (TAHAP 0 s/d TAHAP 6)    -->
    <!-- ============================================================ -->
    <div id="res-panel-detail" class="hidden print-show space-y-6">
        <!-- TAHAP 0: Bobot & Matriks Nilai Awal -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Tahap 0 &mdash; Bobot &amp; Nilai Awal</h2>
                <p class="text-xs text-slate-500 mt-0.5">Nilai awal tiap supplier beserta bobot dan sifat masing-masing kriteria.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr class="bg-teal-50/50 text-teal-900">
                            <th colspan="2" class="px-4 py-2 text-left font-bold normal-case">Bobot</th>
                            @foreach ($sesiKriterias as $sk)
                                @php
                                    $ideal = $idealsByKrit->get($sk->id);
                                    $bobotSnap = $ideal?->bobot ?? $sk->bobot;
                                    $wSnap = ($ideal && $ideal->bobot_normalisasi > 0)
                                        ? $ideal->bobot_normalisasi
                                        : ($totalBobot > 0 ? $bobotSnap / $totalBobot : 0);
                                @endphp
                                <th class="px-3 py-2 text-right tabular-nums normal-case">
                                    <div>{{ number_format($wSnap, 2) }} <span class="text-[10px] font-normal text-slate-500">({{ number_format($wSnap, 4) }})</span></div>
                                    <div class="text-[10px] font-normal text-slate-500">Input: {{ $fmtNum((float) $bobotSnap, 2) }}</div>
                                </th>
                            @endforeach
                        </tr>
                        <tr>
                            <th class="px-4 py-2.5 text-left w-16">Kode</th>
                            <th class="px-4 py-2.5 text-left">Nama Supplier</th>
                            @foreach ($sesiKriterias as $sk)
                                @php
                                    $ideal = $idealsByKrit->get($sk->id);
                                    $tipeSnap = $ideal?->tipe ?? $sk->tipe;
                                @endphp
                                <th class="px-3 py-2.5 text-right">
                                    <div>{{ $sk->kriteria->nama }} ({{ $sk->kriteria->kode }})</div>
                                    <div class="mt-0.5 font-normal normal-case">
                                        <span class="px-1.5 py-0.2 rounded text-[10px] {{ $tipeSnap === 'cost' ? 'bg-amber-50 text-amber-800' : 'bg-teal-50 text-teal-800' }}">
                                            {{ $tipeSnap === 'cost' ? 'Cost (Terendah)' : 'Benefit (Tertinggi)' }}
                                        </span>
                                    </div>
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

        <!-- TAHAP 1: Kuadrat Nilai Awal, Jumlah, dan Akar -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Tahap 1 &mdash; Kuadrat Nilai Awal, Jumlah, &amp; Akar Pembagi</h2>
                <p class="text-xs text-slate-500 mt-0.5">Nilai awal dikuadratkan, dijumlahkan per kriteria, lalu diakarkan.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-2.5 text-left w-16">Kode</th>
                            <th class="px-4 py-2.5 text-left">Nama Supplier</th>
                            @foreach ($sesiKriterias as $sk)
                                <th class="px-3 py-2.5 text-right" title="{{ $sk->kriteria->nama }}">
                                    {{ $sk->kriteria->nama }} ({{ $sk->kriteria->kode }})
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
                                    @php
                                        $d = $detailsByAltKrit->get("{$sa->id}_{$sk->id}");
                                        $sq = $d ? ((float) $d->nilai_awal) ** 2 : null;
                                    @endphp
                                    <td class="px-3 py-2 text-right tabular-nums text-slate-700">
                                        {{ $sq !== null ? $fmtNum($sq, 4) : '-' }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-slate-200 bg-slate-50/90 font-semibold">
                        <tr>
                            <td colspan="2" class="px-4 py-2.5 text-slate-700">Jumlah</td>
                            @foreach ($sesiKriterias as $sk)
                                <td class="px-3 py-2.5 text-right tabular-nums text-slate-900">
                                    {{ $fmtNum($sumSquares[$sk->id] ?? 0, 4) }}
                                </td>
                            @endforeach
                        </tr>
                        <tr class="bg-teal-50/50 text-teal-900">
                            <td colspan="2" class="px-4 py-2.5">Akar dari Jumlah</td>
                            @foreach ($sesiKriterias as $sk)
                                <td class="px-3 py-2.5 text-right tabular-nums">
                                    {{ number_format($sqrtSumSquares[$sk->id] ?? 1, 3) }}
                                    <span class="text-[10px] font-normal text-slate-500">({{ number_format($sqrtSumSquares[$sk->id] ?? 1, 4) }})</span>
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- TAHAP 2: Normalisasi Matriks Keputusan -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Tahap 2 &mdash; Normalisasi Matriks Keputusan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Hasil pembagian nilai awal dengan akar dari jumlah pada Tahap 1.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-2.5 text-left w-16">Kode</th>
                            <th class="px-4 py-2.5 text-left">Nama Supplier</th>
                            @foreach ($sesiKriterias as $sk)
                                <th class="px-3 py-2.5 text-right tabular-nums">{{ $sk->kriteria->nama }} ({{ $sk->kriteria->kode }})</th>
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
                                        {{ $d ? number_format($d->nilai_normalisasi, 4) : '-' }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAHAP 3: Matriks Terbobot & Penentuan Solusi Ideal -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Tahap 3 &mdash; Matriks Terbobot &amp; Solusi Ideal</h2>
                <p class="text-xs text-slate-500 mt-0.5">Hasil Tahap 2 dikali bobot, lalu ditentukan nilai Ideal Positif dan Ideal Negatif tiap kriteria.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-2.5 text-left w-16">Kode</th>
                            <th class="px-4 py-2.5 text-left">Nama Supplier</th>
                            @foreach ($sesiKriterias as $sk)
                                @php $tipeSnap = $idealsByKrit->get($sk->id)?->tipe ?? $sk->tipe; @endphp
                                <th class="px-3 py-2.5 text-right">
                                    <div>{{ $sk->kriteria->nama }} ({{ $sk->kriteria->kode }})</div>
                                    <div class="text-[10px] font-normal normal-case text-slate-400">
                                        {{ $tipeSnap === 'cost' ? 'Ideal = Terendah' : 'Ideal = Tertinggi' }}
                                    </div>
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
                                        {{ $d ? number_format($d->nilai_terbobot, 4) : '-' }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-slate-200 font-semibold">
                        <tr class="bg-teal-50/60 text-teal-900">
                            <td colspan="2" class="px-4 py-2.5">Solusi Ideal Positif</td>
                            @foreach ($sesiKriterias as $sk)
                                @php $ideal = $idealsByKrit->get($sk->id); @endphp
                                <td class="px-3 py-2.5 text-right tabular-nums">
                                    {{ $ideal ? number_format($ideal->ideal_positif, 4) : '-' }}
                                </td>
                            @endforeach
                        </tr>
                        <tr class="bg-amber-50/40 text-slate-700">
                            <td colspan="2" class="px-4 py-2.5">Solusi Ideal Negatif</td>
                            @foreach ($sesiKriterias as $sk)
                                @php $ideal = $idealsByKrit->get($sk->id); @endphp
                                <td class="px-3 py-2.5 text-right tabular-nums">
                                    {{ $ideal ? number_format($ideal->ideal_negatif, 4) : '-' }}
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- TAHAP 4: Kuadrat Selisih Terhadap Solusi Ideal & Total -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Tahap 4 &mdash; Kuadrat Selisih terhadap Solusi Ideal &amp; Totalnya</h2>
                <p class="text-xs text-slate-500 mt-0.5">Selisih nilai terbobot terhadap solusi ideal yang dikuadratkan lalu dijumlahkan per supplier.</p>
            </div>

            <div class="divide-y divide-slate-200">
                <!-- 4A. Terhadap Ideal Positif -->
                <div>
                    <div class="px-5 py-2.5 bg-teal-50/40 border-b border-slate-200 text-xs font-bold text-teal-900">
                        4A. Terhadap Ideal Positif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-2.5 text-left w-16">Kode</th>
                                    <th class="px-4 py-2.5 text-left">Nama Supplier</th>
                                    @foreach ($sesiKriterias as $sk)
                                        <th class="px-3 py-2.5 text-right tabular-nums">{{ $sk->kriteria->kode }}</th>
                                    @endforeach
                                    <th class="px-4 py-2.5 text-right bg-slate-100/70 text-slate-800">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($sesiAlternatifs as $sa)
                                    <tr class="hover:bg-slate-50/60">
                                        <td class="px-4 py-2 font-semibold text-slate-500 tabular-nums">{{ $sa->alternatif->kode }}</td>
                                        <td class="px-4 py-2 font-medium text-slate-900">{{ $sa->alternatif->nama }}</td>
                                        @foreach ($sesiKriterias as $sk)
                                            <td class="px-3 py-2 text-right tabular-nums text-slate-700">
                                                {{ number_format($diffSqPos[$sa->id][$sk->id] ?? 0, 6) }}
                                            </td>
                                        @endforeach
                                        <td class="px-4 py-2 text-right tabular-nums font-bold text-slate-900 bg-slate-50/70">
                                            {{ number_format($totalDiffSqPos[$sa->id] ?? 0, 6) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 4B. Terhadap Ideal Negatif -->
                <div>
                    <div class="px-5 py-2.5 bg-amber-50/40 border-b border-slate-200 text-xs font-bold text-slate-800">
                        4B. Terhadap Ideal Negatif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-2.5 text-left w-16">Kode</th>
                                    <th class="px-4 py-2.5 text-left">Nama Supplier</th>
                                    @foreach ($sesiKriterias as $sk)
                                        <th class="px-3 py-2.5 text-right tabular-nums">{{ $sk->kriteria->kode }}</th>
                                    @endforeach
                                    <th class="px-4 py-2.5 text-right bg-slate-100/70 text-slate-800">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($sesiAlternatifs as $sa)
                                    <tr class="hover:bg-slate-50/60">
                                        <td class="px-4 py-2 font-semibold text-slate-500 tabular-nums">{{ $sa->alternatif->kode }}</td>
                                        <td class="px-4 py-2 font-medium text-slate-900">{{ $sa->alternatif->nama }}</td>
                                        @foreach ($sesiKriterias as $sk)
                                            <td class="px-3 py-2 text-right tabular-nums text-slate-700">
                                                {{ number_format($diffSqNeg[$sa->id][$sk->id] ?? 0, 6) }}
                                            </td>
                                        @endforeach
                                        <td class="px-4 py-2 text-right tabular-nums font-bold text-slate-900 bg-slate-50/70">
                                            {{ number_format($totalDiffSqNeg[$sa->id] ?? 0, 6) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAHAP 5: Akar Total Kuadrat -> Jarak Positif & Jarak Negatif -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Tahap 5 &mdash; Akar dari Total (Jarak Solusi Ideal)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Hasil akar dari total Tahap 4 untuk masing-masing jarak ideal positif dan negatif.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-2.5 text-left w-16">Kode</th>
                            <th class="px-4 py-2.5 text-left">Nama Supplier</th>
                            <th class="px-4 py-2.5 text-right">Total Ideal Positif</th>
                            <th class="px-4 py-2.5 text-right text-teal-800">Akar (Jarak Positif)</th>
                            <th class="px-4 py-2.5 text-right">Total Ideal Negatif</th>
                            <th class="px-4 py-2.5 text-right text-slate-800">Akar (Jarak Negatif)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sesiAlternatifs as $sa)
                            @php $h = $hasilByAlt->get($sa->id); @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-2 font-semibold text-slate-500 tabular-nums">{{ $sa->alternatif->kode }}</td>
                                <td class="px-4 py-2 font-medium text-slate-900">{{ $sa->alternatif->nama }}</td>
                                <td class="px-4 py-2 text-right tabular-nums text-slate-600">{{ number_format($totalDiffSqPos[$sa->id] ?? 0, 6) }}</td>
                                <td class="px-4 py-2 text-right tabular-nums font-bold text-teal-800">{{ $h ? number_format($h->jarak_positif, 6) : '-' }}</td>
                                <td class="px-4 py-2 text-right tabular-nums text-slate-600">{{ number_format($totalDiffSqNeg[$sa->id] ?? 0, 6) }}</td>
                                <td class="px-4 py-2 text-right tabular-nums font-bold text-slate-900">{{ $h ? number_format($h->jarak_negatif, 6) : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAHAP 6: Hasil Akhir -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Tahap 6 &mdash; Hasil Akhir &amp; Peringkat</h2>
                <p class="text-xs text-slate-500 mt-0.5">Skor akhir preferensi setiap pemasok beserta urutan peringkatnya.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-2.5 text-left w-16">Kode</th>
                            <th class="px-4 py-2.5 text-left">Nama Supplier</th>
                            <th class="px-4 py-2.5 text-right">Nilai Preferensi</th>
                            <th class="px-4 py-2.5 text-center w-24">Peringkat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sesiAlternatifs as $sa)
                            @php $h = $hasilByAlt->get($sa->id); @endphp
                            <tr class="{{ $h && $h->ranking === 1 ? 'bg-teal-50/40' : 'hover:bg-slate-50/60' }}">
                                <td class="px-4 py-2.5 font-semibold text-slate-500 tabular-nums">{{ $sa->alternatif->kode }}</td>
                                <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $sa->alternatif->nama }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-bold text-slate-900 text-[13px]">
                                    {{ $h ? number_format($h->nilai_preferensi, 6) : '-' }}
                                </td>
                                <td class="px-4 py-2.5 text-center tabular-nums">
                                    @if ($h)
                                        <span class="inline-flex px-2 py-0.5 rounded font-bold {{ $h->ranking === 1 ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-700' }}">
                                            #{{ $h->ranking }}
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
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
