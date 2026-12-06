@extends('layouts.app')

@section('title', 'Perbandingan Skenario TOPSIS — ' . $sesi->nama)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
        <div>
            <div class="no-print flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <a href="{{ route('riwayat-perhitungans.index') }}" class="hover:text-teal-700 font-medium">Hasil &amp; Riwayat</a>
                <span>/</span>
                <a href="{{ route('sesi-keputusans.show', $sesi) }}" class="hover:text-teal-700 font-medium">{{ $sesi->nama }}</a>
                <span>/</span>
                <span class="text-slate-700 font-medium">Perbandingan Skenario</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Analisis Sensitivitas &amp; Perbandingan Skenario</h1>
            <p class="text-xs text-slate-500 mt-1">
                Sesi: <strong class="text-slate-800">{{ $sesi->nama }}</strong> &middot;
                Membandingkan <strong>{{ $selectedRuns->count() }} perhitungan</strong> untuk menguji stabilitas rekomendasi supplier terhadap perubahan bobot/kriteria.
            </p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-2 shrink-0">
            @if ($allSesisWithMultiple->count() > 1)
                <form method="GET" action="{{ route('riwayat-perhitungans.compare') }}" class="inline">
                    <select name="sesi_id" onchange="this.form.submit()"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 focus:border-teal-700 focus:outline-none">
                        @foreach ($allSesisWithMultiple as $s)
                            <option value="{{ $s->id }}" {{ $s->id === $sesi->id ? 'selected' : '' }}>
                                {{ $s->nama }} ({{ $s->riwayat_perhitungans_count }}x)
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
            <a href="{{ route('sesi-keputusans.show', $sesi) }}"
               class="px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                Buat Skenario Baru
            </a>
            <button type="button" onclick="window.print()"
                    class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer">
                Cetak Perbandingan
            </button>
        </div>
    </div>

    <!-- Scenario Picker (if session has > 2 runs) -->
    @if ($allRuns->count() > 2)
        <form method="GET" action="{{ route('riwayat-perhitungans.compare') }}" class="no-print bg-white border border-slate-200 rounded-lg p-4 space-y-3 text-xs">
            <input type="hidden" name="sesi_id" value="{{ $sesi->id }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-semibold text-slate-800">Pilih 2&ndash;4 riwayat perhitungan yang ingin dibandingkan:</span>
                <button type="submit" class="px-3 py-1.5 rounded-md bg-teal-700 hover:bg-teal-800 text-white font-semibold cursor-pointer">
                    Terapkan Pilihan
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                @foreach ($allRuns as $idx => $run)
                    @php
                        $isChecked = $selectedRuns->contains('id', $run->id);
                        $top = $run->hasilPerhitungans->first();
                    @endphp
                    <label class="flex items-start gap-2.5 p-2.5 rounded-md border {{ $isChecked ? 'border-teal-600 bg-teal-50/40' : 'border-slate-200 hover:bg-slate-50' }} cursor-pointer">
                        <input type="checkbox" name="ids[]" value="{{ $run->id }}" {{ $isChecked ? 'checked' : '' }}
                               class="mt-0.5 rounded border-slate-300 text-teal-700 focus:ring-teal-700">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 tabular-nums">{{ $run->waktu->format('d M Y, H:i') }}</div>
                            <div class="text-[11px] text-slate-500 truncate">
                                #1: {{ $top?->sesiAlternatif?->alternatif?->nama ?? '-' }} ({{ $top ? number_format($top->nilai_preferensi, 4) : '-' }})
                            </div>
                        </div>
                    </label>
                @endforeach
            </div>
        </form>
    @endif

    <!-- Stability Banner -->
    <div class="bg-white border border-slate-200 border-l-4 {{ $isConsistentWinner ? 'border-l-teal-700' : 'border-l-amber-500' }} rounded-lg p-5 print-flat">
        @if ($isConsistentWinner && $consistentWinnerAlt)
            <div class="text-[11px] font-bold uppercase tracking-wider text-teal-700">Rekomendasi Stabil / Konsisten</div>
            <div class="text-base font-bold text-slate-900 mt-0.5">
                {{ $consistentWinnerAlt->nama }} ({{ $consistentWinnerAlt->kode }}) tetap bertahan di Peringkat #1 pada seluruh {{ $selectedRuns->count() }} skenario!
            </div>
            <p class="text-xs text-slate-600 mt-1">
                Perubahan bobot maupun konfigurasi kriteria antar-skenario tidak menggeser posisi kandidat teratas, sehingga rekomendasi ini memiliki tingkat keyakinan tinggi.
            </p>
        @else
            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Rekomendasi Sensitif Terhadap Bobot</div>
            <div class="text-base font-bold text-slate-900 mt-0.5">
                Peringkat #1 berubah bergantung pada prioritas bobot kriteria yang dipilih.
            </div>
            <p class="text-xs text-slate-600 mt-1">
                Perhatikan perbandingan bobot di bawah untuk memilih skenario yang paling mencerminkan prioritas bisnis Faency.id saat ini.
            </p>
        @endif
    </div>

    <!-- Table 1: Weight Configuration Comparison -->
    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
        <div class="px-5 py-3.5 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">1. Perbandingan Bobot Kriteria Antar-Skenario</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3 text-left">Kriteria</th>
                        @foreach ($selectedRuns as $idx => $run)
                            <th class="px-4 py-3 text-center">
                                <div>Skenario {{ $idx + 1 }}</div>
                                <div class="text-[10px] font-normal text-slate-400 normal-case tabular-nums">{{ $run->waktu->format('d M, H:i') }}</div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($kriteriaList as $skId => $sk)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-2.5 font-medium text-slate-800">
                                <span class="font-semibold text-slate-500 mr-1">{{ $sk->kriteria->kode }}</span>
                                {{ $sk->kriteria->nama }}
                            </td>
                            @foreach ($selectedRuns as $run)
                                @php
                                    $ideal = $run->idealPerhitungans->firstWhere('sesi_kriterias_id', $skId);
                                @endphp
                                <td class="px-4 py-2.5 text-center tabular-nums">
                                    @if ($ideal)
                                        <span class="font-semibold text-slate-900">{{ rtrim(rtrim(number_format((float) $ideal->bobot, 2, ',', '.'), '0'), ',') }}</span>
                                        <span class="text-[11px] text-slate-400 ml-1">({{ number_format((float) $ideal->bobot_normalisasi * 100, 1) }}%)</span>
                                    @else
                                        <span class="text-slate-400 italic">Tidak dipakai</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Table 2: Ranking & Preference Score Comparison -->
    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden print-flat">
        <div class="px-5 py-3.5 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">2. Perbandingan Peringkat &amp; Nilai Preferensi Supplier</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3 text-left w-16">Kode</th>
                        <th class="px-4 py-3 text-left">Nama Supplier</th>
                        @foreach ($selectedRuns as $idx => $run)
                            <th class="px-4 py-3 text-center">
                                <a href="{{ route('riwayat-perhitungans.show', $run) }}" class="hover:text-teal-700 underline decoration-dotted">
                                    Skenario {{ $idx + 1 }}
                                </a>
                            </th>
                        @endforeach
                        <th class="px-5 py-3 text-center w-32">Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @php
                        $firstRunId = $selectedRuns->first()->id;
                        $lastRunId = $selectedRuns->last()->id;
                    @endphp
                    @foreach ($supplierRows as $row)
                        @php
                            $firstRank = $row['runs'][$firstRunId]->ranking ?? null;
                            $lastRank = $row['runs'][$lastRunId]->ranking ?? null;
                            $diff = ($firstRank !== null && $lastRank !== null) ? ($firstRank - $lastRank) : null;
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3 font-semibold text-slate-500 tabular-nums">{{ $row['alternatif']->kode }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $row['alternatif']->nama }}</td>
                            @foreach ($selectedRuns as $run)
                                @php $h = $row['runs'][$run->id] ?? null; @endphp
                                <td class="px-4 py-3 text-center tabular-nums {{ $h && $h->ranking === 1 ? 'bg-teal-50/50' : '' }}">
                                    @if ($h)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold {{ $h->ranking === 1 ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-700' }}">
                                            #{{ $h->ranking }}
                                        </span>
                                        <span class="ml-1.5 font-medium text-slate-600">{{ number_format($h->nilai_preferensi, 4) }}</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-5 py-3 text-center tabular-nums font-semibold">
                                @if ($diff === null)
                                    <span class="text-slate-400">-</span>
                                @elseif ($diff > 0)
                                    <span class="text-emerald-700">&uarr; Naik {{ $diff }}</span>
                                @elseif ($diff < 0)
                                    <span class="text-rose-600">&darr; Turun {{ abs($diff) }}</span>
                                @else
                                    <span class="text-slate-500">Tetap</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
