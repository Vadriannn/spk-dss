@extends('layouts.app')

@section('title', $sesiKeputusan->nama . ' — Penilaian Supplier')

@section('content')
@php
    $activeTab = request('tab') === 'bobot' ? 'bobot' : 'matriks';
    $totalBobot = max(0.0001, (float) $sesiKeputusan->sesiKriterias->sum('bobot'));
    $canCalculate = $sesiKeputusan->sesiAlternatifs->isNotEmpty() && $sesiKeputusan->sesiKriterias->isNotEmpty();
@endphp

<div class="space-y-5">
    <!-- Top Breadcrumb & Session Header -->
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <a href="{{ route('sesi-keputusans.index') }}" class="hover:text-teal-700 font-medium">Penilaian Supplier</a>
                <span>/</span>
                <span class="text-slate-700 font-medium truncate max-w-xs">{{ $sesiKeputusan->nama }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">{{ $sesiKeputusan->nama }}</h1>
                <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $sesiKeputusan->status === 'selesai' ? 'bg-teal-50 text-teal-800 border border-teal-200' : 'bg-slate-200/70 text-slate-700' }}">
                    {{ ucfirst($sesiKeputusan->status) }}
                </span>
                <button type="button" onclick="openModal('modal-edit-sesi')"
                        class="text-xs font-medium text-slate-500 hover:text-teal-700 underline underline-offset-2 cursor-pointer">
                    Ubah Info
                </button>
            </div>
            @if ($sesiKeputusan->deskripsi)
                <p class="text-xs text-slate-500 mt-1 max-w-3xl">{{ $sesiKeputusan->deskripsi }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if ($latestRiwayat)
                <a href="{{ route('riwayat-perhitungans.show', $latestRiwayat) }}"
                   class="px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                    Lihat Hasil Terakhir
                </a>
            @endif
            @if ($canCalculate)
                <button type="button" onclick="submitSaveAndCalculate()"
                        class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer">
                    Simpan &amp; Hitung Peringkat
                </button>
            @endif
        </div>
    </div>

    <!-- Step Tabs -->
    <div class="border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-6 -mb-px text-sm">
            <button type="button" id="tab-btn-matriks" onclick="switchWorkspaceTab('matriks')"
                    class="py-3 border-b-2 font-semibold text-[13.5px] transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'matriks' ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <span>1. Tabel Skor Supplier</span>
                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] tabular-nums">{{ $sesiKeputusan->sesiAlternatifs->count() }}</span>
            </button>

            <button type="button" id="tab-btn-bobot" onclick="switchWorkspaceTab('bobot')"
                    class="py-3 border-b-2 font-semibold text-[13.5px] transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'bobot' ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <span>2. Bobot &amp; Kriteria</span>
                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] tabular-nums">{{ $sesiKeputusan->sesiKriterias->count() }}</span>
            </button>
        </div>

        @if ($latestRiwayat)
            <a href="{{ route('riwayat-perhitungans.show', $latestRiwayat) }}"
               class="text-xs font-semibold text-teal-700 hover:text-teal-800 py-2">
                3. Buka Laporan Peringkat Terakhir &rarr;
            </a>
        @endif
    </div>

    <!-- ========================================== -->
    <!-- TAB 1: MATRIKS PENILAIAN SKOR SUPPLIER     -->
    <!-- ========================================== -->
    <div id="panel-matriks" class="{{ $activeTab === 'matriks' ? '' : 'hidden' }} space-y-4">
        <!-- Toolbar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="relative w-full sm:w-72">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="filter-supplier" oninput="filterSupplierRows(this.value)"
                       placeholder="Cari nama atau kode supplier..."
                       class="w-full rounded-md border border-slate-300 bg-white pl-9 pr-3 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/15">
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="document.getElementById('scale-guide').classList.toggle('hidden')"
                        class="px-3 py-1.5 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition cursor-pointer inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-teal-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <span>Panduan Arti Nilai</span>
                </button>

                <button type="button" onclick="openModal('modal-add-supplier')"
                        class="px-3.5 py-1.5 rounded-md border border-teal-700 bg-white hover:bg-teal-50 text-teal-800 text-xs font-semibold transition cursor-pointer">
                    + Tambah Supplier ke Sesi
                </button>
            </div>
        </div>

        <!-- Collapsible Scale Reference Panel (Visible by default if few suppliers, toggleable anytime) -->
        <div id="scale-guide" class="bg-white border border-slate-200 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2.5">
                <div class="text-xs font-bold text-slate-800">Acuan Skala Penilaian Kriteria</div>
                <button type="button" onclick="document.getElementById('scale-guide').classList.add('hidden')" class="text-[11px] text-slate-400 hover:text-slate-600 cursor-pointer">Sembunyikan</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                @foreach ($sesiKeputusan->sesiKriterias as $sk)
                    <div class="rounded-md border border-slate-200/80 bg-slate-50/60 px-3 py-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-900">{{ $sk->kriteria->kode }} &middot; {{ $sk->kriteria->nama }}</span>
                            @if ($sk->tipe === 'cost')
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200/80">Biaya (Kecil = Baik)</span>
                            @else
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-teal-50 text-teal-800 border border-teal-200/80">Keuntungan (Besar = Baik)</span>
                            @endif
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                            {{ $sk->kriteria->deskripsi ?: 'Masukkan nilai numerik sesuai performa supplier.' }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Matrix Form & Spreadsheet Table -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            @if ($canCalculate)
                <form id="form-matriks" action="{{ route('sesi-keputusans.penilaians.update', $sesiKeputusan) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="after_save" id="matriks-after-save" value="stay">

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50/90 text-slate-700">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-500 uppercase tracking-wider text-[11px] w-16">Kode</th>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-500 uppercase tracking-wider text-[11px] min-w-[190px]">Nama Supplier</th>
                                    @foreach ($sesiKeputusan->sesiKriterias as $sk)
                                        @php $proporsi = round(($sk->bobot / $totalBobot) * 100, 0); @endphp
                                        <th class="px-3 py-3 text-center min-w-[120px]" title="{{ $sk->kriteria->deskripsi }}">
                                            <div class="font-semibold text-slate-900 text-xs leading-snug">{{ $sk->kriteria->nama }}</div>
                                            <div class="mt-0.5 flex items-center justify-center gap-1 text-[10.5px] font-normal text-slate-500 tabular-nums">
                                                <span>{{ $sk->kriteria->kode }}</span>
                                                <span>&middot;</span>
                                                <span>{{ $proporsi }}%</span>
                                                <span>&middot;</span>
                                                <span class="{{ $sk->tipe === 'cost' ? 'text-amber-700 font-medium' : 'text-teal-700 font-medium' }}">
                                                    {{ $sk->tipe === 'cost' ? 'Biaya' : 'Benefit' }}
                                                </span>
                                            </div>
                                        </th>
                                    @endforeach
                                    <th class="px-4 py-3 text-right font-semibold text-slate-500 uppercase tracking-wider text-[11px] w-16">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="matriks-tbody" class="divide-y divide-slate-100">
                                @foreach ($sesiKeputusan->sesiAlternatifs as $sa)
                                    <tr class="supplier-row hover:bg-slate-50/70 focus-within:bg-teal-50/30 transition"
                                        data-search="{{ mb_strtolower($sa->alternatif->kode . ' ' . $sa->alternatif->nama) }}">
                                        <td class="px-4 py-2.5 font-semibold text-slate-500 tabular-nums whitespace-nowrap">
                                            {{ $sa->alternatif->kode }}
                                        </td>
                                        <td class="px-4 py-2.5 font-semibold text-slate-900 text-[13px]">
                                            {{ $sa->alternatif->nama }}
                                        </td>
                                        @foreach ($sesiKeputusan->sesiKriterias as $sk)
                                            @php
                                                $key = "{$sa->id}_{$sk->id}";
                                                $val = isset($penilaians[$key]) ? (float) $penilaians[$key]->nilai : 2;
                                                $formattedVal = rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.');
                                            @endphp
                                            <td class="px-2.5 py-2 text-center">
                                                <input type="number" step="0.01" min="0.01"
                                                       name="nilai[{{ $sa->id }}][{{ $sk->id }}]"
                                                       value="{{ $formattedVal }}"
                                                       oninput="markMatriksDirty()"
                                                       required
                                                       class="w-20 text-center rounded-md border border-slate-300 bg-white px-2 py-1.5 text-xs font-semibold text-slate-900 tabular-nums focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/15 transition">
                                            </td>
                                        @endforeach
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                            <button type="submit" form="remove-sa-{{ $sa->id }}"
                                                    onclick="return confirm('Keluarkan {{ addslashes($sa->alternatif->nama) }} dari sesi penilaian ini?')"
                                                    title="Keluarkan dari sesi"
                                                    class="text-slate-400 hover:text-rose-600 p-1 rounded hover:bg-rose-50 transition cursor-pointer">
                                                <svg class="w-4 h-4 inline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div id="empty-filter-msg" class="hidden p-8 text-center text-xs text-slate-500">
                        Tidak ditemukan supplier yang cocok dengan pencarian Anda.
                    </div>

                    <!-- Sticky-style Action Bar -->
                    <div class="px-5 py-3.5 bg-slate-50/90 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div id="matriks-status-hint" class="text-xs text-slate-500">
                            Seluruh perubahan nilai akan langsung disertakan saat Anda menekan <strong class="text-slate-700">Simpan &amp; Hitung Peringkat</strong>.
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                            <button type="submit" onclick="document.getElementById('matriks-after-save').value='stay'"
                                    class="px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer">
                                Simpan Nilai Saja
                            </button>
                            <button type="submit" onclick="document.getElementById('matriks-after-save').value='hitung'"
                                    class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer">
                                Simpan &amp; Hitung Peringkat
                            </button>
                        </div>
                    </div>
                </form>

                @foreach ($sesiKeputusan->sesiAlternatifs as $sa)
                    <form id="remove-sa-{{ $sa->id }}" action="{{ route('sesi-keputusans.alternatifs.remove', [$sesiKeputusan, $sa]) }}" method="POST" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endforeach
            @else
                <div class="p-10 text-center space-y-3">
                    <p class="text-sm font-semibold text-slate-800">Data sesi belum lengkap untuk dinilai</p>
                    <p class="text-xs text-slate-500">Pastikan sesi ini memiliki minimal 1 kriteria dan 1 supplier.</p>
                    <button type="button" onclick="openModal('modal-add-supplier')"
                            class="px-4 py-2 rounded-md bg-teal-700 text-white text-xs font-semibold cursor-pointer">
                        + Tambah Supplier Sekarang
                    </button>
                </div>
            @endif
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 2: PENGATURAN BOBOT & KRITERIA SESI    -->
    <!-- ========================================== -->
    <div id="panel-bobot" class="{{ $activeTab === 'bobot' ? '' : 'hidden' }} space-y-4">
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Bobot Prioritas Kriteria</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Atur tingkat kepentingan tiap kriteria. Persentase dihitung otomatis sehingga totalnya selalu 100%.</p>
                </div>

                @if ($availableKriterias->isNotEmpty())
                    <form action="{{ route('sesi-keputusans.kriterias.add', $sesiKeputusan) }}" method="POST" class="flex items-center gap-2 shrink-0">
                        @csrf
                        <select name="kriterias_id" class="rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-teal-700 focus:outline-none">
                            @foreach ($availableKriterias as $ak)
                                <option value="{{ $ak->id }}">{{ $ak->kode }} &ndash; {{ $ak->nama }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-3 py-1.5 rounded-md border border-teal-700 text-teal-800 hover:bg-teal-50 text-xs font-semibold cursor-pointer">
                            + Tambah Kriteria
                        </button>
                    </form>
                @endif
            </div>

            @if ($sesiKeputusan->sesiKriterias->isNotEmpty())
                <form action="{{ route('sesi-keputusans.kriterias.update', $sesiKeputusan) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                <tr>
                                    <th class="px-5 py-3 text-left w-20">Kode</th>
                                    <th class="px-4 py-3 text-left">Kriteria &amp; Acuan</th>
                                    <th class="px-4 py-3 text-left w-60">Sifat Kriteria</th>
                                    <th class="px-4 py-3 text-right w-32">Angka Bobot</th>
                                    <th class="px-4 py-3 text-left w-48">Porsi Pengaruh</th>
                                    <th class="px-5 py-3 text-right w-16">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($sesiKeputusan->sesiKriterias as $sk)
                                    @php $pct = ($sk->bobot / $totalBobot) * 100; @endphp
                                    <tr class="bobot-row hover:bg-slate-50/60">
                                        <td class="px-5 py-3.5 font-semibold text-slate-600 tabular-nums">{{ $sk->kriteria->kode }}</td>
                                        <td class="px-4 py-3.5">
                                            <div class="font-semibold text-slate-900 text-[13px]">{{ $sk->kriteria->nama }}</div>
                                            @if ($sk->kriteria->deskripsi)
                                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $sk->kriteria->deskripsi }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <select name="kriterias[{{ $sk->id }}][tipe]"
                                                    class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-teal-700 focus:outline-none">
                                                <option value="benefit" {{ $sk->tipe === 'benefit' ? 'selected' : '' }}>Keuntungan (Makin tinggi makin baik)</option>
                                                <option value="cost" {{ $sk->tipe === 'cost' ? 'selected' : '' }}>Biaya (Makin rendah makin baik)</option>
                                            </select>
                                        </td>
                                        <td class="px-4 py-3.5 text-right">
                                            <input type="number" step="0.01" min="0.01"
                                                   name="kriterias[{{ $sk->id }}][bobot]"
                                                   value="{{ rtrim(rtrim(number_format((float) $sk->bobot, 2, '.', ''), '0'), '.') }}"
                                                   oninput="recalcBobotPreview()"
                                                   required
                                                   class="bobot-input w-24 text-right rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-900 tabular-nums focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/15">
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="flex items-center gap-2.5">
                                                <div class="flex-1 bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                                    <div class="bobot-bar bg-teal-700 h-1.5 rounded-full transition-all" style="width: {{ round($pct, 1) }}%"></div>
                                                </div>
                                                <span class="bobot-pct w-12 text-right font-semibold text-slate-700 tabular-nums">{{ number_format($pct, 1) }}%</span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-3.5 text-right">
                                            @if ($sesiKeputusan->sesiKriterias->count() > 1)
                                                <button type="submit" form="remove-sk-{{ $sk->id }}"
                                                        onclick="return confirm('Keluarkan kriteria {{ addslashes($sk->kriteria->nama) }} dari sesi ini?')"
                                                        title="Keluarkan kriteria"
                                                        class="text-slate-400 hover:text-rose-600 p-1 rounded hover:bg-rose-50 transition cursor-pointer">
                                                    <svg class="w-4 h-4 inline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="px-5 py-3.5 bg-slate-50/90 border-t border-slate-200 flex items-center justify-between gap-3">
                        <span class="text-xs text-slate-500">Setelah mengubah bobot, simpan perubahan lalu hitung ulang peringkat.</span>
                        <button type="submit"
                                class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer">
                            Simpan Bobot Kriteria
                        </button>
                    </div>
                </form>

                @foreach ($sesiKeputusan->sesiKriterias as $sk)
                    <form id="remove-sk-{{ $sk->id }}" action="{{ route('sesi-keputusans.kriterias.remove', [$sesiKeputusan, $sk]) }}" method="POST" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endforeach
            @endif
        </div>
    </div>
</div>

<!-- Hidden direct hitung form if needed when not on matrix form -->
<form id="form-direct-hitung" action="{{ route('sesi-keputusans.hitung', $sesiKeputusan) }}" method="POST" class="hidden">
    @csrf
</form>

<!-- ========================================== -->
<!-- MODAL: TAMBAH SUPPLIER KE SESI             -->
<!-- ========================================== -->
<div id="modal-add-supplier" data-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/50"
     onclick="if (event.target === this) closeModal('modal-add-supplier')">
    <div class="bg-white border border-slate-200 rounded-lg shadow-xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
            <div>
                <h2 class="text-base font-bold text-slate-900">Tambah Supplier ke Sesi Ini</h2>
                <p class="text-xs text-slate-500 mt-0.5">Masukkan kandidat baru atau pilih dari data supplier yang sudah terdaftar.</p>
            </div>
            <button type="button" onclick="closeModal('modal-add-supplier')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        @if ($availableAlternatifs->isNotEmpty())
            <div class="px-5 pt-3 border-b border-slate-200 flex gap-5 text-xs font-semibold bg-slate-50/60 shrink-0">
                <button type="button" id="subtab-btn-new" onclick="switchAddSupplierMode('new')"
                        class="pb-2.5 border-b-2 border-teal-700 text-teal-800 cursor-pointer">
                    Buat Supplier Baru
                </button>
                <button type="button" id="subtab-btn-existing" onclick="switchAddSupplierMode('existing')"
                        class="pb-2.5 border-b-2 border-transparent text-slate-500 hover:text-slate-800 cursor-pointer">
                    Pilih dari Daftar Supplier ({{ $availableAlternatifs->count() }})
                </button>
            </div>
        @endif

        <div class="p-5 overflow-y-auto">
            <!-- Mode 1: Buat Supplier Baru + Nilai -->
            <form id="subpanel-new" action="{{ route('sesi-keputusans.alternatifs.add-new', $sesiKeputusan) }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kode <span class="text-rose-600">*</span></label>
                        <input type="text" name="kode" value="{{ old('kode', $suggestedCode) }}" required
                               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold tabular-nums focus:border-teal-700 focus:outline-none">
                    </div>
                    <div class="col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">Nama Toko / Supplier <span class="text-rose-600">*</span></label>
                        <input type="text" name="nama" value="{{ old('nama') }}" placeholder="Contoh: Thrift Jaya Abadi" required
                               class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Lokasi / Catatan (Opsional)</label>
                    <input type="text" name="deskripsi" value="{{ old('deskripsi') }}" placeholder="Contoh: Pasar Senen Blok III"
                           class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                </div>

                @if ($sesiKeputusan->sesiKriterias->isNotEmpty())
                    <div>
                        <label class="block font-semibold text-slate-700 mb-2">Skor Awal Kriteria</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach ($sesiKeputusan->sesiKriterias as $sk)
                                <div class="rounded-md border border-slate-200 p-2.5 bg-slate-50/70 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-800 truncate">{{ $sk->kriteria->nama }}</div>
                                        <div class="text-[10.5px] text-slate-500">{{ $sk->kriteria->kode }} &middot; {{ $sk->tipe === 'cost' ? 'Biaya' : 'Keuntungan' }}</div>
                                    </div>
                                    <input type="number" step="0.01" min="0.01" name="nilai[{{ $sk->id }}]" value="2" required
                                           class="w-16 text-center rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-semibold tabular-nums focus:border-teal-700 focus:outline-none shrink-0">
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" onclick="closeModal('modal-add-supplier')"
                            class="px-4 py-2 rounded-md border border-slate-300 bg-white text-slate-700 font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white font-semibold cursor-pointer">
                        Simpan &amp; Masukkan ke Sesi
                    </button>
                </div>
            </form>

            <!-- Mode 2: Pilih Supplier yang Sudah Ada -->
            @if ($availableAlternatifs->isNotEmpty())
                <form id="subpanel-existing" action="{{ route('sesi-keputusans.alternatifs.add-existing', $sesiKeputusan) }}" method="POST" class="hidden space-y-4 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Pilih Supplier Terdaftar</label>
                        <select name="alternatifs_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                            @foreach ($availableAlternatifs as $aa)
                                <option value="{{ $aa->id }}">{{ $aa->kode }} &ndash; {{ $aa->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($sesiKeputusan->sesiKriterias->isNotEmpty())
                        <div>
                            <label class="block font-semibold text-slate-700 mb-2">Skor Kriteria</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach ($sesiKeputusan->sesiKriterias as $sk)
                                    <div class="rounded-md border border-slate-200 p-2.5 bg-slate-50/70 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-semibold text-slate-800 truncate">{{ $sk->kriteria->nama }}</div>
                                            <div class="text-[10.5px] text-slate-500">{{ $sk->kriteria->kode }} &middot; {{ $sk->tipe === 'cost' ? 'Biaya' : 'Keuntungan' }}</div>
                                        </div>
                                        <input type="number" step="0.01" min="0.01" name="nilai[{{ $sk->id }}]" value="2" required
                                               class="w-16 text-center rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-semibold tabular-nums focus:border-teal-700 focus:outline-none shrink-0">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" onclick="closeModal('modal-add-supplier')"
                                class="px-4 py-2 rounded-md border border-slate-300 bg-white text-slate-700 font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white font-semibold cursor-pointer">
                            Tambahkan ke Sesi
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: EDIT INFO SESI                      -->
<!-- ========================================== -->
<div id="modal-edit-sesi" data-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/50"
     onclick="if (event.target === this) closeModal('modal-edit-sesi')">
    <div class="bg-white border border-slate-200 rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Ubah Informasi Sesi</h2>
            <button type="button" onclick="closeModal('modal-edit-sesi')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <form action="{{ route('sesi-keputusans.update', $sesiKeputusan) }}" method="POST" class="p-5 space-y-4 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Sesi Evaluasi</label>
                <input type="text" name="nama" value="{{ $sesiKeputusan->nama }}" required
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Deskripsi / Catatan</label>
                <textarea name="deskripsi" rows="2"
                          class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">{{ $sesiKeputusan->deskripsi }}</textarea>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Status Sesi</label>
                <select name="status" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                    <option value="draft" {{ $sesiKeputusan->status === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="aktif" {{ $sesiKeputusan->status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="selesai" {{ $sesiKeputusan->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-edit-sesi')"
                        class="px-4 py-2 rounded-md border border-slate-300 bg-white text-slate-700 font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white font-semibold cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function switchWorkspaceTab(tab) {
        const isMatriks = tab === 'matriks';
        document.getElementById('panel-matriks').classList.toggle('hidden', !isMatriks);
        document.getElementById('panel-bobot').classList.toggle('hidden', isMatriks);

        const btnMatriks = document.getElementById('tab-btn-matriks');
        const btnBobot = document.getElementById('tab-btn-bobot');

        btnMatriks.className = 'py-3 border-b-2 font-semibold text-[13.5px] transition cursor-pointer flex items-center gap-2 ' +
            (isMatriks ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500 hover:text-slate-800');
        btnBobot.className = 'py-3 border-b-2 font-semibold text-[13.5px] transition cursor-pointer flex items-center gap-2 ' +
            (!isMatriks ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500 hover:text-slate-800');
    }

    function switchAddSupplierMode(mode) {
        const isNew = mode === 'new';
        const pNew = document.getElementById('subpanel-new');
        const pEx = document.getElementById('subpanel-existing');
        if (!pNew || !pEx) return;

        pNew.classList.toggle('hidden', !isNew);
        pEx.classList.toggle('hidden', isNew);

        document.getElementById('subtab-btn-new').className = 'pb-2.5 border-b-2 cursor-pointer ' +
            (isNew ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500 hover:text-slate-800');
        document.getElementById('subtab-btn-existing').className = 'pb-2.5 border-b-2 cursor-pointer ' +
            (!isNew ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500 hover:text-slate-800');
    }

    function filterSupplierRows(query) {
        const q = query.trim().toLowerCase();
        const rows = document.querySelectorAll('.supplier-row');
        let visibleCount = 0;
        rows.forEach(row => {
            const match = !q || row.dataset.search.includes(q);
            row.classList.toggle('hidden', !match);
            if (match) visibleCount++;
        });
        const emptyMsg = document.getElementById('empty-filter-msg');
        if (emptyMsg) emptyMsg.classList.toggle('hidden', visibleCount > 0);
    }

    function markMatriksDirty() {
        const hint = document.getElementById('matriks-status-hint');
        if (hint) {
            hint.innerHTML = '<span class="inline-flex items-center gap-1.5 text-amber-700 font-medium"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Terdapat perubahan nilai yang belum disimpan. Klik <strong>Simpan &amp; Hitung Peringkat</strong> untuk memperbarui hasil.</span>';
        }
    }

    function submitSaveAndCalculate() {
        const formMatriks = document.getElementById('form-matriks');
        const panelMatriks = document.getElementById('panel-matriks');
        if (formMatriks && panelMatriks && !panelMatriks.classList.contains('hidden')) {
            document.getElementById('matriks-after-save').value = 'hitung';
            formMatriks.requestSubmit();
        } else {
            document.getElementById('form-direct-hitung').submit();
        }
    }

    function recalcBobotPreview() {
        const rows = document.querySelectorAll('.bobot-row');
        let sum = 0;
        rows.forEach(r => {
            const val = parseFloat(r.querySelector('.bobot-input')?.value || '0');
            if (!isNaN(val) && val > 0) sum += val;
        });
        const denom = Math.max(0.0001, sum);
        rows.forEach(r => {
            const val = Math.max(0, parseFloat(r.querySelector('.bobot-input')?.value || '0') || 0);
            const pct = (val / denom) * 100;
            const bar = r.querySelector('.bobot-bar');
            const label = r.querySelector('.bobot-pct');
            if (bar) bar.style.width = pct.toFixed(1) + '%';
            if (label) label.textContent = pct.toFixed(1) + '%';
        });
    }
</script>
@endpush
@endsection
