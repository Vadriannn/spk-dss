@extends('layouts.app')

@section('title', 'Ringkasan — Evaluasi Supplier Faency.id')

@section('content')
@php
    $topWinner = ($latestRiwayat && $latestRiwayat->hasilPerhitungans->isNotEmpty())
        ? $latestRiwayat->hasilPerhitungans->first()
        : null;
    $activeSesi = $recentSesis->first();
@endphp

<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Ringkasan Evaluasi Pemasok</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pantau hasil rekomendasi pemasok pakaian thrift dan kelola sesi penilaian.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('sesi-keputusans.index', ['buat' => 1]) }}"
               class="px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                + Sesi Penilaian Baru
            </a>
            @if ($activeSesi)
                <a href="{{ route('sesi-keputusans.show', $activeSesi) }}"
                   class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition">
                    Buka Penilaian Aktif
                </a>
            @endif
        </div>
    </div>

    <!-- Unified KPI Strip -->
    <div class="bg-white border border-slate-200 rounded-lg grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
        <div class="p-4 sm:p-5">
            <div class="text-xs font-medium text-slate-500">Rekomendasi Utama Saat Ini</div>
            @if ($topWinner)
                <div class="mt-1.5 flex items-baseline justify-between gap-2">
                    <div class="text-lg font-bold text-slate-900 truncate" title="{{ $topWinner->sesiAlternatif->alternatif->nama }}">
                        {{ $topWinner->sesiAlternatif->alternatif->nama }}
                    </div>
                    <span class="text-xs font-semibold text-teal-700 tabular-nums shrink-0">
                        {{ number_format($topWinner->nilai_preferensi * 100, 1) }}%
                    </span>
                </div>
                <div class="mt-1 text-xs text-slate-500 flex items-center justify-between">
                    <span>Kode {{ $topWinner->sesiAlternatif->alternatif->kode }} &middot; Skor {{ number_format($topWinner->nilai_preferensi, 4) }}</span>
                    <a href="{{ route('riwayat-perhitungans.show', $latestRiwayat) }}" class="font-medium text-teal-700 hover:underline">Detail</a>
                </div>
            @else
                <div class="mt-1.5 text-base font-semibold text-slate-400">Belum ada hasil</div>
                <div class="mt-1 text-xs text-slate-500">Jalankan penilaian untuk melihat hasil</div>
            @endif
        </div>

        <div class="p-4 sm:p-5">
            <div class="text-xs font-medium text-slate-500">Total Supplier Terdaftar</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-slate-900 tabular-nums">{{ $totalAlternatif }}</div>
                <a href="{{ route('alternatifs.index') }}" class="text-xs font-medium text-teal-700 hover:underline">Kelola data</a>
            </div>
            <div class="mt-1 text-xs text-slate-500">Pemasok aktif dalam basis data</div>
        </div>

        <div class="p-4 sm:p-5 border-t lg:border-t-0 border-slate-200">
            <div class="text-xs font-medium text-slate-500">Kriteria Penilaian</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-slate-900 tabular-nums">{{ $totalKriteria }}</div>
                <a href="{{ route('kriterias.index') }}" class="text-xs font-medium text-teal-700 hover:underline">Atur kriteria</a>
            </div>
            <div class="mt-1 text-xs text-slate-500">Parameter biaya &amp; kualitas</div>
        </div>

        <div class="p-4 sm:p-5 border-t lg:border-t-0 border-slate-200">
            <div class="text-xs font-medium text-slate-500">Sesi &amp; Riwayat Evaluasi</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-slate-900 tabular-nums">{{ $totalSesi }}</div>
                <a href="{{ route('riwayat-perhitungans.index') }}" class="text-xs font-medium text-teal-700 hover:underline">{{ $totalRiwayat }} laporan</a>
            </div>
            <div class="mt-1 text-xs text-slate-500">Tersimpan otomatis setiap hitung</div>
        </div>
    </div>

    <!-- Quick Workflow Guide (Helps first-time users understand the system immediately) -->
    <div class="bg-white border border-slate-200 rounded-lg px-5 py-4">
        <div class="text-xs font-semibold text-slate-700 mb-3">Alur Kerja Seleksi Supplier</div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <a href="{{ route('alternatifs.index') }}" class="flex items-start gap-3 group">
                <span class="w-6 h-6 rounded-full bg-slate-100 border border-slate-200 text-slate-700 font-bold flex items-center justify-center shrink-0 group-hover:bg-teal-700 group-hover:text-white group-hover:border-teal-700 transition">1</span>
                <div>
                    <div class="font-semibold text-slate-800 group-hover:text-teal-700 transition">Siapkan Supplier &amp; Kriteria</div>
                    <p class="text-slate-500 mt-0.5 leading-relaxed">Daftarkan kandidat toko pemasok beserta kriteria acuan seperti harga, kualitas grade, dan stok.</p>
                </div>
            </a>
            <a href="{{ $activeSesi ? route('sesi-keputusans.show', $activeSesi) : route('sesi-keputusans.index') }}" class="flex items-start gap-3 group">
                <span class="w-6 h-6 rounded-full bg-slate-100 border border-slate-200 text-slate-700 font-bold flex items-center justify-center shrink-0 group-hover:bg-teal-700 group-hover:text-white group-hover:border-teal-700 transition">2</span>
                <div>
                    <div class="font-semibold text-slate-800 group-hover:text-teal-700 transition">Isi Skor pada Sesi Penilaian</div>
                    <p class="text-slate-500 mt-0.5 leading-relaxed">Atur bobot prioritas lalu beri nilai tiap supplier pada tabel matriks yang tersedia.</p>
                </div>
            </a>
            <a href="{{ $latestRiwayat ? route('riwayat-perhitungans.show', $latestRiwayat) : route('riwayat-perhitungans.index') }}" class="flex items-start gap-3 group">
                <span class="w-6 h-6 rounded-full bg-slate-100 border border-slate-200 text-slate-700 font-bold flex items-center justify-center shrink-0 group-hover:bg-teal-700 group-hover:text-white group-hover:border-teal-700 transition">3</span>
                <div>
                    <div class="font-semibold text-slate-800 group-hover:text-teal-700 transition">Tinjau Peringkat &amp; Laporan</div>
                    <p class="text-slate-500 mt-0.5 leading-relaxed">Sistem mengurutkan supplier terbaik dari skor tertinggi hingga terendah secara objektif.</p>
                </div>
            </a>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left 2/3: Latest Ranking -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Peringkat Supplier Terbaik</h2>
                    @if ($latestRiwayat)
                        <p class="text-xs text-slate-500 mt-0.5">
                            Berdasarkan sesi <span class="font-medium text-slate-700">{{ $latestRiwayat->sesiKeputusan->nama }}</span> &middot; {{ $latestRiwayat->waktu->format('d M Y, H:i') }}
                        </p>
                    @endif
                </div>
                @if ($latestRiwayat)
                    <a href="{{ route('riwayat-perhitungans.show', $latestRiwayat) }}"
                       class="text-xs font-semibold text-teal-700 hover:text-teal-800 hover:underline">
                        Buka Laporan Lengkap &rarr;
                    </a>
                @endif
            </div>

            @if ($latestRiwayat && $latestRiwayat->hasilPerhitungans->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-left w-20">Peringkat</th>
                                <th class="px-4 py-3 text-left">Nama Supplier</th>
                                <th class="px-4 py-3 text-left w-44 hidden sm:table-cell">Proporsi Skor</th>
                                <th class="px-4 py-3 text-right w-28">Skor Akhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($latestRiwayat->hasilPerhitungans->take(10) as $hasil)
                                @php $pct = min(100, max(0, round($hasil->nilai_preferensi * 100, 1))); @endphp
                                <tr class="{{ $hasil->ranking === 1 ? 'bg-teal-50/40' : 'hover:bg-slate-50/80' }}">
                                    <td class="px-4 py-3 whitespace-nowrap tabular-nums">
                                        @if ($hasil->ranking === 1)
                                            <span class="inline-flex items-center justify-center px-2 py-0.5 rounded bg-teal-700 text-white text-xs font-bold">#1</span>
                                        @elseif ($hasil->ranking <= 3)
                                            <span class="inline-flex items-center justify-center px-2 py-0.5 rounded bg-slate-200 text-slate-800 text-xs font-semibold">#{{ $hasil->ranking }}</span>
                                        @else
                                            <span class="text-xs font-medium text-slate-500 pl-1.5">#{{ $hasil->ranking }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold text-slate-900 text-[13.5px]">{{ $hasil->sesiAlternatif->alternatif->nama }}</span>
                                            <span class="text-xs text-slate-400 tabular-nums">({{ $hasil->sesiAlternatif->alternatif->kode }})</span>
                                            @if ($hasil->ranking === 1)
                                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-teal-100/80 text-teal-800">Rekomendasi Utama</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 hidden sm:table-cell">
                                        <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                            <div class="h-1.5 rounded-full {{ $hasil->ranking === 1 ? 'bg-teal-700' : 'bg-slate-400' }}"
                                                 style="width: {{ $pct }}%"></div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                        <span class="font-bold text-slate-900 text-[13.5px]">{{ number_format($hasil->nilai_preferensi, 4) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($latestRiwayat->hasilPerhitungans->count() > 10)
                    <div class="px-5 py-3 bg-slate-50/70 border-t border-slate-200 text-xs text-slate-500 flex items-center justify-between">
                        <span>Menampilkan 10 teratas dari total {{ $latestRiwayat->hasilPerhitungans->count() }} supplier.</span>
                        <a href="{{ route('riwayat-perhitungans.show', $latestRiwayat) }}" class="font-semibold text-teal-700 hover:underline">
                            Lihat semua ({{ $latestRiwayat->hasilPerhitungans->count() }}) &rarr;
                        </a>
                    </div>
                @endif
            @else
                <div class="p-10 text-center">
                    <p class="text-sm font-medium text-slate-700">Belum ada perhitungan peringkat</p>
                    <p class="text-xs text-slate-500 mt-1 mb-4">Buka salah satu sesi penilaian lalu klik tombol Hitung Peringkat.</p>
                    <a href="{{ route('sesi-keputusans.index') }}" class="inline-flex px-4 py-2 rounded-md bg-teal-700 text-white text-xs font-semibold hover:bg-teal-800">
                        Ke Penilaian Supplier
                    </a>
                </div>
            @endif
        </div>

        <!-- Right 1/3: Active Sessions -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden h-fit">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Sesi Penilaian</h2>
                <a href="{{ route('sesi-keputusans.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Semua sesi</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($recentSesis as $sesi)
                    <div class="p-4 hover:bg-slate-50/70 transition">
                        <div class="flex items-start justify-between gap-2">
                            <a href="{{ route('sesi-keputusans.show', $sesi) }}" class="text-[13.5px] font-semibold text-slate-900 hover:text-teal-700 leading-snug">
                                {{ $sesi->nama }}
                            </a>
                            <span class="shrink-0 px-2 py-0.5 rounded text-[11px] font-semibold {{ $sesi->status === 'selesai' ? 'bg-teal-50 text-teal-800 border border-teal-200' : 'bg-slate-100 text-slate-700' }}">
                                {{ ucfirst($sesi->status) }}
                            </span>
                        </div>
                        <div class="mt-1.5 text-xs text-slate-500 tabular-nums">
                            {{ $sesi->sesi_alternatifs_count }} supplier &middot; {{ $sesi->sesi_kriterias_count }} kriteria
                        </div>
                        <div class="mt-3 flex items-center gap-3 text-xs">
                            <a href="{{ route('sesi-keputusans.show', $sesi) }}" class="font-semibold text-teal-700 hover:underline">
                                Input &amp; Hitung &rarr;
                            </a>
                            @if ($sesi->latestRiwayat)
                                <span class="text-slate-300">|</span>
                                <a href="{{ route('riwayat-perhitungans.show', $sesi->latestRiwayat) }}" class="text-slate-600 hover:text-slate-900 hover:underline">
                                    Lihat Hasil
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-500">
                        Belum ada sesi penilaian dibuat.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
