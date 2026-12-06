@extends('layouts.app')

@section('title', $sesiKeputusan->nama . ' — Penilaian Supplier')

@section('content')
@php
$isManager = auth()->user()?->isManager() ?? false;
$activeTab = (request('tab') === 'kriteria' || $sesiKeputusan->sesiKriterias->isEmpty()) ? 'kriteria' : 'matriks';
$canCalculate = $sesiKeputusan->sesiAlternatifs->isNotEmpty() && $sesiKeputusan->sesiKriterias->isNotEmpty();

// Prepare JSON metadata for JS Calculation Modal (weights & saved qualitative options)
$kriteriaMeta = [];
foreach ($sesiKeputusan->sesiKriterias as $sk) {
$kriteriaMeta[$sk->id] = [
'id' => $sk->id,
'kode' => $sk->kriteria->kode,
'nama' => $sk->kriteria->nama,
'tipe' => $sk->tipe,
'jenis_input' => $sk->jenis_input ?? 'kuantitatif',
'satuan' => $sk->kriteria->satuan,
'bobot_terakhir' => $sk->bobot ? (float) $sk->bobot : 5,
'opsi_map' => $sk->opsiMap(),
];
}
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

        @if ($isManager)
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if ($sesiKeputusan->riwayatPerhitungans->count() >= 2)
            <a href="{{ route('riwayat-perhitungans.compare', ['sesi_id' => $sesiKeputusan->id]) }}"
                class="px-3.5 py-2 rounded-md border border-teal-200 bg-teal-50/70 hover:bg-teal-100/70 text-teal-800 text-xs font-semibold transition">
                Bandingkan {{ $sesiKeputusan->riwayatPerhitungans->count() }} Skenario
            </a>
            @endif
            @if ($latestRiwayat)
            <a href="{{ route('riwayat-perhitungans.show', $latestRiwayat) }}"
                class="px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                Lihat Hasil Terakhir
            </a>
            <form action="{{ route('sesi-keputusans.toggle-status', $sesiKeputusan) }}" method="POST" class="inline">
                @csrf
                @method('PATCH')
                @if ($sesiKeputusan->status === 'selesai')
                <button type="submit"
                    class="px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer">
                    Buka Kembali Evaluasi
                </button>
                @else
                <button type="submit"
                    class="px-3.5 py-2 rounded-md border border-teal-700 bg-white hover:bg-teal-50 text-teal-800 text-xs font-semibold transition cursor-pointer">
                    Tandai Keputusan Selesai
                </button>
                @endif
            </form>
            @endif
            @if ($canCalculate)
            <button type="button" onclick="openHitungConfigModal()"
                class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer">
                Isi Bobot &amp; Hitung Peringkat &rarr;
            </button>
            @endif
        </div>
        @endif
    </div>

    <!-- Step Tabs (Logical Flow: 1. Kriteria -> 2. Skor & Supplier) -->
    <div class="border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-6 -mb-px text-sm">
            <button type="button" id="tab-btn-kriteria" onclick="switchWorkspaceTab('kriteria')"
                class="py-3 border-b-2 font-semibold text-[13.5px] transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'kriteria' ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <span>1. Pengaturan Kriteria Sesi</span>
                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] tabular-nums">{{ $sesiKeputusan->sesiKriterias->count() }}</span>
            </button>

            <button type="button" id="tab-btn-matriks" onclick="switchWorkspaceTab('matriks')"
                class="py-3 border-b-2 font-semibold text-[13.5px] transition cursor-pointer flex items-center gap-2 {{ $activeTab === 'matriks' ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <span>2. Skor &amp; Pilihan Supplier</span>
                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] tabular-nums">{{ $sesiKeputusan->sesiAlternatifs->count() }}</span>
            </button>
        </div>

        @if ($isManager && $latestRiwayat)
        <a href="{{ route('riwayat-perhitungans.show', $latestRiwayat) }}"
            class="text-xs font-semibold text-teal-700 hover:text-teal-800 py-2">
            Laporan Peringkat Terakhir &rarr;
        </a>
        @endif
    </div>

    <!-- ========================================== -->
    <!-- TAB 1: MATRIKS PENILAIAN & PILIH KANDIDAT  -->
    <!-- ========================================== -->
    <div id="panel-matriks" class="{{ $activeTab === 'matriks' ? '' : 'hidden' }} space-y-4">
        <!-- Toolbar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="relative w-full sm:w-72">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="text" id="filter-supplier" oninput="filterSupplierRows(this.value)"
                    placeholder="Cari nama atau kode supplier..."
                    class="w-full rounded-md border border-slate-300 bg-white pl-9 pr-3 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/15">
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="openGuardedModal('modal-add-supplier')"
                    class="px-3.5 py-1.5 rounded-md border border-teal-700 bg-white hover:bg-teal-50 text-teal-800 text-xs font-semibold transition cursor-pointer">
                    + Tambah Supplier ke Sesi
                </button>
            </div>
        </div>

        <!-- Concise Guide Strip -->
        <div class="bg-white border border-slate-200 rounded-lg px-4 py-3 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-2">
            <div>
                @if ($isManager)
                <strong class="text-slate-800">Petunjuk:</strong> Centang minimal <strong>2 supplier</strong> (kiri baris) dan <strong>kriteria</strong> (judul kolom) yang ingin dibandingkan. Kolom <em>Kualitatif</em> bebas diisi teks/kategori apa saja, lalu bobot (1&ndash;10) dan konversi angkanya akan diminta saat klik <strong>Isi Bobot &amp; Hitung Peringkat</strong>.
                @else
                <strong class="text-slate-800">Petunjuk Staff Pembelian:</strong> Lengkapi skor kuantitatif maupun kategori kualitatif untuk setiap kandidat supplier, lalu klik <strong>Simpan Skor Penilaian</strong>. Penentuan bobot dan perhitungan hasil akhir akan diproses oleh Manager.
                @endif
            </div>
            <button type="button" onclick="switchWorkspaceTab('kriteria')"
                class="text-teal-700 hover:text-teal-900 font-semibold whitespace-nowrap cursor-pointer">
                Atur / Tambah Kriteria &rarr;
            </button>
        </div>

        <!-- Matrix Form & Spreadsheet Table -->
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            @if ($canCalculate)
            <form id="form-matriks" action="{{ route('sesi-keputusans.penilaians.update', $sesiKeputusan) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="after_save" id="matriks-after-save" value="stay">

                <!-- Datalists for Qualitative Autocomplete Suggestions (Non-restrictive!) -->
                @foreach ($sesiKeputusan->sesiKriterias as $sk)
                @if (($sk->jenis_input ?? 'kuantitatif') === 'kualitatif')
                @php
                $existingLabels = collect($sk->opsi_kualitatif ?? [])->pluck('label')->filter()->all();
                foreach ($sesiKeputusan->sesiAlternatifs as $saTmp) {
                $pTmp = $penilaians["{$saTmp->id}_{$sk->id}"] ?? null;
                if ($pTmp && $pTmp->nilai_teks) {
                $existingLabels[] = trim($pTmp->nilai_teks);
                }
                }
                $uniqueLabels = array_values(array_unique(array_filter($existingLabels)));
                @endphp
                <datalist id="dl-sk-{{ $sk->id }}">
                    @foreach ($uniqueLabels as $lbl)
                    <option value="{{ $lbl }}"></option>
                    @endforeach
                </datalist>
                @endif
                @endforeach

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50/90 text-slate-700">
                            <tr>
                                <th class="px-3.5 py-3 text-center w-10" title="Pilih/batal semua supplier">
                                    <input type="checkbox" id="chk-all-suppliers"
                                        onchange="toggleAllSuppliers(this.checked)"
                                        {{ $sesiKeputusan->sesiAlternatifs->every(fn($sa) => $sa->digunakan) ? 'checked' : '' }}
                                        class="rounded border-slate-300 text-teal-700 focus:ring-teal-700 cursor-pointer">
                                </th>
                                <th class="px-3 py-3 text-left font-semibold text-slate-500 uppercase tracking-wider text-[11px] w-16">Kode</th>
                                <th class="px-3 py-3 text-left font-semibold text-slate-500 uppercase tracking-wider text-[11px] min-w-[180px]">Nama Supplier</th>
                                @foreach ($sesiKeputusan->sesiKriterias as $sk)
                                @php $isQual = ($sk->jenis_input ?? 'kuantitatif') === 'kualitatif'; @endphp
                                <th class="px-3 py-3 text-center min-w-[145px] krit-col-{{ $sk->id }} {{ $sk->digunakan ? '' : 'opacity-45 bg-slate-100/60' }} transition"
                                    title="{{ $sk->kriteria->deskripsi }}">
                                    <label class="inline-flex items-center justify-center gap-1.5 cursor-pointer select-none">
                                        <input type="checkbox" name="selected_kriterias[]" value="{{ $sk->id }}"
                                            data-sk-id="{{ $sk->id }}"
                                            onchange="onToggleKriteria(this.dataset.skId, this.checked)"
                                            {{ $sk->digunakan ? 'checked' : '' }}
                                            class="chk-krit-col rounded border-slate-300 text-teal-700 focus:ring-teal-700 cursor-pointer">
                                        <span class="font-semibold text-slate-900 text-xs leading-snug">{{ $sk->kriteria->nama }}</span>
                                    </label>
                                    <div class="mt-1 flex flex-wrap items-center justify-center gap-1 text-[10px] font-normal">
                                        <span class="text-slate-400 font-medium">{{ $sk->kriteria->kode }}</span>
                                        <span>&middot;</span>
                                        <span class="px-1.5 py-0.2 rounded {{ $isQual ? 'bg-sky-50 text-sky-800' : 'bg-slate-200/70 text-slate-700' }}">
                                            {{ $isQual ? 'Kualitatif' : ('Angka' . ($sk->kriteria->satuan ? ' (' . $sk->kriteria->satuan . ')' : '')) }}
                                        </span>
                                        <span class="px-1.5 py-0.2 rounded {{ $sk->tipe === 'cost' ? 'bg-amber-50 text-amber-800' : 'bg-teal-50 text-teal-800' }}">
                                            {{ $sk->tipe === 'cost' ? 'Cost' : 'Benefit' }}
                                        </span>
                                    </div>
                                </th>
                                @endforeach
                                <th class="px-3.5 py-3 text-right font-semibold text-slate-500 uppercase tracking-wider text-[11px] w-14">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="matriks-tbody" class="divide-y divide-slate-100">
                            @foreach ($sesiKeputusan->sesiAlternatifs as $sa)
                            <tr class="supplier-row hover:bg-slate-50/70 focus-within:bg-teal-50/30 transition {{ $sa->digunakan ? '' : 'opacity-45 bg-slate-50/50' }}"
                                data-sa-id="{{ $sa->id }}"
                                data-supplier-name="{{ $sa->alternatif->nama }}"
                                data-search="{{ mb_strtolower($sa->alternatif->kode . ' ' . $sa->alternatif->nama) }}">
                                <td class="px-3.5 py-2.5 text-center">
                                    <input type="checkbox" name="selected_alternatifs[]" value="{{ $sa->id }}"
                                        data-sa-id="{{ $sa->id }}"
                                        onchange="onToggleSupplier(this)"
                                        {{ $sa->digunakan ? 'checked' : '' }}
                                        class="chk-alt-row rounded border-slate-300 text-teal-700 focus:ring-teal-700 cursor-pointer">
                                </td>
                                <td class="px-3 py-2.5 font-semibold text-slate-500 tabular-nums whitespace-nowrap">
                                    {{ $sa->alternatif->kode }}
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-semibold text-slate-900 text-[13px]">{{ $sa->alternatif->nama }}</span>
                                        @if (! $sa->alternatif->is_master)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 text-[10px] font-medium">
                                            Khusus Sesi Ini
                                        </span>
                                        @endif
                                    </div>
                                </td>
                                @foreach ($sesiKeputusan->sesiKriterias as $sk)
                                @php
                                $key = "{$sa->id}_{$sk->id}";
                                $p = $penilaians[$key] ?? null;
                                $isQual = ($sk->jenis_input ?? 'kuantitatif') === 'kualitatif';
                                @endphp
                                <td class="px-2.5 py-2 text-center krit-col-{{ $sk->id }} {{ $sk->digunakan ? '' : 'opacity-45 bg-slate-100/40' }} transition">
                                    @if ($isQual)
                                    <input type="text"
                                        list="dl-sk-{{ $sk->id }}"
                                        name="nilai_teks[{{ $sa->id }}][{{ $sk->id }}]"
                                        value="{{ $p?->nilai_teks ?? '' }}"
                                        data-cell-sa="{{ $sa->id }}"
                                        data-cell-sk="{{ $sk->id }}"
                                        data-cell-type="kualitatif"
                                        placeholder="Ketik / pilih..."
                                        oninput="markMatriksDirty()"
                                        class="matrix-input w-28 sm:w-32 text-center rounded-md border border-slate-300 bg-white px-2 py-1.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/15 transition">
                                    @else
                                    @php
                                    $val = ($p && $p->nilai !== null) ? (float) $p->nilai : '';
                                    $formattedVal = $val !== '' ? rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.') : '';
                                    @endphp
                                    <input type="number" step="any" min="0.0001"
                                        name="nilai[{{ $sa->id }}][{{ $sk->id }}]"
                                        value="{{ $formattedVal }}"
                                        data-cell-sa="{{ $sa->id }}"
                                        data-cell-sk="{{ $sk->id }}"
                                        data-cell-type="kuantitatif"
                                        placeholder="Angka..."
                                        oninput="markMatriksDirty()"
                                        class="matrix-input w-24 sm:w-28 text-right rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-900 tabular-nums placeholder:text-slate-400 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/15 transition">
                                    @endif
                                </td>
                                @endforeach
                                <td class="px-3.5 py-2.5 text-right whitespace-nowrap">
                                    <button type="submit" form="remove-sa-{{ $sa->id }}"
                                        data-confirm="Keluarkan {{ $sa->alternatif->nama }} dari sesi penilaian ini?"
                                        onclick="return confirm(this.dataset.confirm)"
                                        title="Keluarkan dari sesi"
                                        class="text-slate-400 hover:text-rose-600 p-1 rounded hover:bg-rose-50 transition cursor-pointer">
                                        <svg class="w-4 h-4 inline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                            <path d="M18 6L6 18M6 6l12 12" />
                                        </svg>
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
                    <div class="space-y-0.5">
                        <div id="selection-counter" class="text-xs font-semibold text-slate-800 tabular-nums"></div>
                        <div id="matriks-status-hint" class="text-[11px] text-slate-500">
                            {{ $isManager ? 'Bobot kriteria (skala 1–10) dan konversi kualitatif akan diatur pada langkah berikutnya.' : 'Klik tombol simpan di kanan setelah seluruh data supplier selesai dimasukkan.' }}
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        @if (session('draft_saved_at'))
                        <span id="inline-draft-notice" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md bg-teal-50 border border-teal-200 text-teal-800 text-xs font-semibold">
                            <svg class="w-3.5 h-3.5 text-teal-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 6L9 17l-5-5" />
                            </svg>
                            <span>Draf tersimpan ({{ session('draft_saved_at') }})</span>
                        </span>
                        @endif
                        @if ($isManager)
                        <button type="submit" onclick="document.getElementById('matriks-after-save').value='stay'"
                            class="px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer">
                            Simpan Draf Skor
                        </button>
                        <button type="button" onclick="openHitungConfigModal()"
                            class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer">
                            Isi Bobot &amp; Hitung Peringkat &rarr;
                        </button>
                        @else
                        <button type="submit" onclick="document.getElementById('matriks-after-save').value='stay'"
                            class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer">
                            Simpan Skor Penilaian
                        </button>
                        @endif
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- MODAL: KONFIGURASI BOBOT (1-10) & KONVERSI KUALITATIF     -->
                <!-- (Berada di dalam #form-matriks agar tersubmit sekaligus!) -->
                <!-- ========================================================= -->
                <div id="modal-hitung-config" data-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/50"
                    onclick="if (event.target === this) closeModal('modal-hitung-config')">
                    <div class="bg-white border border-slate-200 rounded-lg shadow-xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Pengaturan Bobot &amp; Konfirmasi Perhitungan</h2>
                                <p id="modal-hitung-subtitle" class="text-xs text-slate-500 mt-0.5"></p>
                            </div>
                            <button type="button" onclick="closeModal('modal-hitung-config')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M18 6L6 18M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div class="p-5 overflow-y-auto space-y-6 text-xs">
                            <!-- Bagian 1: Bobot Kriteria Terpilih (1 - 10) -->
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <div>
                                        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">1. Masukkan Bobot Kriteria (Skala 1 &ndash; 10)</h3>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Nilai 1 = paling rendah kepentingannya, 10 = paling diprioritaskan. Proporsi dihitung otomatis.</p>
                                    </div>
                                </div>
                                <div id="modal-bobot-list" class="border border-slate-200 rounded-lg divide-y divide-slate-100 overflow-hidden">
                                    <!-- Diisi dinamis oleh JS sesuai kriteria yang dicentang -->
                                </div>
                            </div>

                            <!-- Bagian 2: Konversi Nilai Kualitatif (Muncul otomatis jika ada kriteria kualitatif dipilih) -->
                            <div id="modal-qual-section" class="hidden">
                                <div class="mb-2">
                                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">2. Konversi Angka untuk Skor Kualitatif</h3>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Tentukan bobot angka untuk setiap istilah kualitatif yang Anda masukkan pada tabel penilaian.</p>
                                </div>
                                <div id="modal-qual-list" class="space-y-3">
                                    <!-- Diisi dinamis oleh JS dari teks unik yang diketik user -->
                                </div>
                            </div>
                        </div>

                        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3 shrink-0">
                            <button type="button" onclick="closeModal('modal-hitung-config')"
                                class="px-4 py-2 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer">
                                Kembali ke Tabel
                            </button>
                            <button type="submit" onclick="document.getElementById('matriks-after-save').value='hitung'"
                                class="px-5 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                                Hitung Peringkat TOPSIS Sekarang
                            </button>
                        </div>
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
    <!-- TAB 2: PENGATURAN KRITERIA SESI            -->
    <!-- ========================================== -->
    <div id="panel-kriteria" class="{{ $activeTab === 'kriteria' ? '' : 'hidden' }} space-y-4">
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Daftar Kriteria dalam Sesi Ini</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Atur apakah kriteria dinilai secara Kuantitatif (angka) atau Kualitatif (teks), serta sifat Benefit/Cost-nya.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if ($availableKriterias->isNotEmpty())
                    <form action="{{ route('sesi-keputusans.kriterias.add', $sesiKeputusan) }}" method="POST" class="flex items-center gap-2">
                        @csrf
                        <select name="kriterias_id" class="rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-teal-700 focus:outline-none">
                            @foreach ($availableKriterias as $ak)
                            <option value="{{ $ak->id }}">{{ $ak->kode }} &ndash; {{ $ak->nama }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-3 py-1.5 rounded-md border border-teal-700 text-teal-800 hover:bg-teal-50 text-xs font-semibold cursor-pointer">
                            + Masukkan dari Daftar
                        </button>
                    </form>
                    @endif
                    <button type="button" onclick="openGuardedModal('modal-add-kriteria')"
                        class="px-3.5 py-1.5 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer">
                        + Tambah Kriteria Baru
                    </button>
                </div>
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
                                <th class="px-4 py-3 text-left">Nama Kriteria</th>
                                <th class="px-4 py-3 text-left w-56">Jenis Input di Sesi Ini</th>
                                <th class="px-4 py-3 text-left w-64">Sifat Kriteria</th>
                                <th class="px-5 py-3 text-right w-16">Hapus</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($sesiKeputusan->sesiKriterias as $sk)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5 font-semibold text-slate-600 tabular-nums">{{ $sk->kriteria->kode }}</td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-semibold text-slate-900 text-[13px]">{{ $sk->kriteria->nama }}</span>
                                        @if (! $sk->kriteria->is_master)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 text-[10px] font-medium">
                                            Khusus Sesi Ini
                                        </span>
                                        @endif
                                    </div>
                                    @if ($sk->kriteria->deskripsi)
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ $sk->kriteria->deskripsi }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <select name="kriterias[{{ $sk->id }}][jenis_input]"
                                        class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-teal-700 focus:outline-none">
                                        <option value="kuantitatif" {{ ($sk->jenis_input ?? 'kuantitatif') === 'kuantitatif' ? 'selected' : '' }}>Kuantitatif (Angka Terukur)</option>
                                        <option value="kualitatif" {{ ($sk->jenis_input ?? 'kuantitatif') === 'kualitatif' ? 'selected' : '' }}>Kualitatif (Kategori Teks)</option>
                                    </select>
                                </td>
                                <td class="px-4 py-3.5">
                                    <select name="kriterias[{{ $sk->id }}][tipe]"
                                        class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-teal-700 focus:outline-none">
                                        <option value="benefit" {{ $sk->tipe === 'benefit' ? 'selected' : '' }}>Keuntungan (Makin tinggi makin baik)</option>
                                        <option value="cost" {{ $sk->tipe === 'cost' ? 'selected' : '' }}>Biaya (Makin rendah makin baik)</option>
                                    </select>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @if ($sesiKeputusan->sesiKriterias->count() > 1)
                                    <button type="submit" form="remove-sk-{{ $sk->id }}"
                                        data-confirm="Hapus kriteria {{ $sk->kriteria->nama }} dari sesi ini?"
                                        onclick="return confirm(this.dataset.confirm)"
                                        title="Hapus dari sesi"
                                        class="text-slate-400 hover:text-rose-600 p-1 rounded hover:bg-rose-50 transition cursor-pointer">
                                        <svg class="w-4 h-4 inline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                            <path d="M18 6L6 18M6 6l12 12" />
                                        </svg>
                                    </button>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-5 py-3.5 bg-slate-50/90 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs text-slate-500">Bobot tidak disimpan statis di sini, melainkan dimasukkan setiap kali Anda akan menghitung peringkat.</span>
                    <div class="flex items-center gap-2">
                        <button type="submit" name="after_save" value="kriteria"
                            class="px-4 py-2 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer">
                            Simpan Pengaturan
                        </button>
                        <button type="submit" name="after_save" value="matriks"
                            class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer">
                            Simpan &amp; Lanjut Isi Skor &rarr;
                        </button>
                    </div>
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

<!-- ========================================== -->
<!-- MODAL: TAMBAH SUPPLIER KE SESI             -->
<!-- ========================================== -->
<div id="modal-add-supplier" data-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/50"
    onclick="if (event.target === this) closeModal('modal-add-supplier')">
    <div class="bg-white border border-slate-200 rounded-lg shadow-xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
            <div>
                <h2 class="text-base font-bold text-slate-900">Tambah Supplier ke Sesi Ini</h2>
                <p class="text-xs text-slate-500 mt-0.5">Masukkan kandidat baru atau pilih dari daftar supplier yang sudah terdaftar.</p>
            </div>
            <button type="button" onclick="closeModal('modal-add-supplier')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 6L6 18M6 6l12 12" />
                </svg>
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
            <!-- Mode 1: Buat Supplier Baru -->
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
                    <label class="block font-semibold text-slate-700 mb-2">Nilai Awal Kriteria (Opsional)</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach ($sesiKeputusan->sesiKriterias as $sk)
                        @php $isQual = ($sk->jenis_input ?? 'kuantitatif') === 'kualitatif'; @endphp
                        <div class="rounded-md border border-slate-200 p-2.5 bg-slate-50/70 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-800 truncate">{{ $sk->kriteria->nama }}</div>
                                <div class="text-[10.5px] text-slate-500">{{ $sk->kriteria->kode }} &middot; {{ $isQual ? 'Kualitatif' : 'Angka' }}</div>
                            </div>
                            @if ($isQual)
                            <input type="text" list="dl-sk-{{ $sk->id }}" name="nilai_teks[{{ $sk->id }}]" placeholder="Kategori..."
                                class="w-24 text-center rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-medium focus:border-teal-700 focus:outline-none shrink-0">
                            @else
                            <input type="number" step="any" min="0.0001" name="nilai[{{ $sk->id }}]" placeholder="Angka..."
                                class="w-24 text-right rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-semibold tabular-nums focus:border-teal-700 focus:outline-none shrink-0">
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="space-y-2">
                    <label class="block font-semibold text-slate-700">Simpan ke Daftar Supplier di Luar Sesi?</label>
                    <label class="flex items-start gap-2.5 p-2.5 rounded-md border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <input type="radio" name="simpan_ke_master" value="0" checked
                            class="mt-0.5 text-teal-700 focus:ring-teal-700 cursor-pointer">
                        <div>
                            <div class="font-semibold text-slate-800">Hanya untuk sesi ini</div>
                            <div class="text-[11px] text-slate-500">Cocok untuk simulasi kandidat sementara tanpa masuk daftar Master Supplier.</div>
                        </div>
                    </label>
                    <label class="flex items-start gap-2.5 p-2.5 rounded-md border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <input type="radio" name="simpan_ke_master" value="1"
                            class="mt-0.5 text-teal-700 focus:ring-teal-700 cursor-pointer">
                        <div>
                            <div class="font-semibold text-slate-800">Masukkan juga ke Daftar Supplier (Master)</div>
                            <div class="text-[11px] text-slate-500">Tampil di menu Supplier luar sesi dan bisa dipakai di sesi evaluasi lain.</div>
                        </div>
                    </label>
                </div>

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
                    <label class="block font-semibold text-slate-700 mb-2">Nilai Awal Kriteria</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach ($sesiKeputusan->sesiKriterias as $sk)
                        @php $isQual = ($sk->jenis_input ?? 'kuantitatif') === 'kualitatif'; @endphp
                        <div class="rounded-md border border-slate-200 p-2.5 bg-slate-50/70 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-800 truncate">{{ $sk->kriteria->nama }}</div>
                                <div class="text-[10.5px] text-slate-500">{{ $sk->kriteria->kode }} &middot; {{ $isQual ? 'Kualitatif' : 'Angka' }}</div>
                            </div>
                            @if ($isQual)
                            <input type="text" list="dl-sk-{{ $sk->id }}" name="nilai_teks[{{ $sk->id }}]" placeholder="Kategori..."
                                class="w-24 text-center rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-medium focus:border-teal-700 focus:outline-none shrink-0">
                            @else
                            <input type="number" step="any" min="0.0001" name="nilai[{{ $sk->id }}]" placeholder="Angka..."
                                class="w-24 text-right rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-semibold tabular-nums focus:border-teal-700 focus:outline-none shrink-0">
                            @endif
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
<!-- MODAL: TAMBAH KRITERIA BARU KE SESI        -->
<!-- ========================================== -->
<div id="modal-add-kriteria" data-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/50"
    onclick="if (event.target === this) closeModal('modal-add-kriteria')">
    <div class="bg-white border border-slate-200 rounded-lg shadow-xl w-full max-w-md max-h-[90vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
            <div>
                <h2 class="text-base font-bold text-slate-900">Tambah Kriteria Baru</h2>
                <p class="text-xs text-slate-500 mt-0.5">Kriteria akan langsung masuk ke sesi penilaian ini.</p>
            </div>
            <button type="button" onclick="closeModal('modal-add-kriteria')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 6L6 18M6 6l12 12" />
                </svg>
            </button>
        </div>
        <form action="{{ route('sesi-keputusans.kriterias.add-new', $sesiKeputusan) }}" method="POST" class="p-5 overflow-y-auto space-y-4 text-xs">
            @csrf
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label id="sesi-krit-kode-label" class="block font-semibold text-slate-700 mb-1">Kode <span class="text-rose-600">*</span></label>
                    <input type="text" id="sesi-krit-kode" name="kode" value="{{ old('kode', $suggestedKriteriaCode) }}"
                        data-auto-code="{{ $suggestedKriteriaCode }}" required
                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-900 tabular-nums focus:border-teal-700 focus:outline-none">
                </div>
                <div class="col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Nama Kriteria <span class="text-rose-600">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama') }}" placeholder="Contoh: Kecepatan Pengiriman" required
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Jenis Input Skor <span class="text-rose-600">*</span></label>
                    <select id="sesi-krit-jenis" name="jenis_input" onchange="toggleNewKriteriaSatuan()"
                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                        <option value="kuantitatif">Kuantitatif (Angka)</option>
                        <option value="kualitatif">Kualitatif (Kategori)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Sifat Kriteria <span class="text-rose-600">*</span></label>
                    <select name="enum" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                        <option value="benefit">Keuntungan (Benefit)</option>
                        <option value="cost">Biaya (Cost)</option>
                    </select>
                </div>
            </div>

            <div id="sesi-krit-satuan-wrap">
                <label class="block font-semibold text-slate-700 mb-1">Satuan Angka (Opsional)</label>
                <input type="text" name="satuan" value="{{ old('satuan') }}" placeholder="Contoh: Rp, pcs/bln, hari"
                    class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Deskripsi Kriteria (Opsional)</label>
                <textarea name="deskripsi" rows="2" placeholder="Penjelasan singkat apa yang dinilai dari kriteria ini"
                    class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">{{ old('deskripsi') }}</textarea>
            </div>

            <div class="space-y-2">
                <label class="block font-semibold text-slate-700">Simpan ke Daftar Kriteria di Luar Sesi?</label>
                <label class="flex items-start gap-2.5 p-2.5 rounded-md border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <input type="radio" name="simpan_ke_master" value="0" checked onchange="toggleNewKriteriaMasterMode()"
                        class="mt-0.5 text-teal-700 focus:ring-teal-700 cursor-pointer">
                    <div>
                        <div class="font-semibold text-slate-800">Hanya untuk sesi ini</div>
                        <div class="text-[11px] text-slate-500">Tidak ditambahkan ke menu Daftar Kriteria di luar sesi (kode bebas disesuaikan).</div>
                    </div>
                </label>
                <label class="flex items-start gap-2.5 p-2.5 rounded-md border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <input type="radio" name="simpan_ke_master" value="1" onchange="toggleNewKriteriaMasterMode()"
                        class="mt-0.5 text-teal-700 focus:ring-teal-700 cursor-pointer">
                    <div>
                        <div class="font-semibold text-slate-800">Masukkan juga ke Daftar Kriteria (Master)</div>
                        <div class="text-[11px] text-slate-500">Kode dibuat otomatis ({{ $suggestedKriteriaCode }}) &amp; tampil di menu Kriteria luar sesi.</div>
                    </div>
                </label>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-add-kriteria')"
                    class="px-4 py-2 rounded-md border border-slate-300 bg-white text-slate-700 font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white font-semibold cursor-pointer">
                    Simpan &amp; Masukkan ke Sesi
                </button>
            </div>
        </form>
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
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 6L6 18M6 6l12 12" />
                </svg>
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
<script id="kriteria-meta-data" type="application/json">@json($kriteriaMeta)</script>
<script>
    const KRITERIA_META = JSON.parse(document.getElementById('kriteria-meta-data')?.textContent || '{}');

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function switchWorkspaceTab(tab) {
        const isMatriks = tab === 'matriks';
        document.getElementById('panel-matriks').classList.toggle('hidden', !isMatriks);
        document.getElementById('panel-kriteria').classList.toggle('hidden', isMatriks);

        document.getElementById('tab-btn-matriks').className = 'py-3 border-b-2 font-semibold text-[13.5px] transition cursor-pointer flex items-center gap-2 ' +
            (isMatriks ? 'border-teal-700 text-teal-800' : 'border-transparent text-slate-500 hover:text-slate-800');
        document.getElementById('tab-btn-kriteria').className = 'py-3 border-b-2 font-semibold text-[13.5px] transition cursor-pointer flex items-center gap-2 ' +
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

    let isMatriksDirty = false;

    function onToggleKriteria(skId, checked) {
        document.querySelectorAll('.krit-col-' + skId).forEach(cell => {
            cell.classList.toggle('opacity-45', !checked);
            cell.classList.toggle('bg-slate-100/40', !checked && cell.tagName === 'TD');
            cell.classList.toggle('bg-slate-100/60', !checked && cell.tagName === 'TH');
        });
        markMatriksDirty();
        updateSelectionCounter();
    }

    function onToggleSupplier(checkbox) {
        const row = checkbox.closest('tr');
        if (row) {
            row.classList.toggle('opacity-45', !checkbox.checked);
            row.classList.toggle('bg-slate-50/50', !checkbox.checked);
        }
        const allBoxes = Array.from(document.querySelectorAll('.chk-alt-row'));
        const master = document.getElementById('chk-all-suppliers');
        if (master) master.checked = allBoxes.length > 0 && allBoxes.every(b => b.checked);
        markMatriksDirty();
        updateSelectionCounter();
    }

    function toggleAllSuppliers(checked) {
        document.querySelectorAll('.chk-alt-row').forEach(b => {
            b.checked = checked;
            const row = b.closest('tr');
            if (row) {
                row.classList.toggle('opacity-45', !checked);
                row.classList.toggle('bg-slate-50/50', !checked);
            }
        });
        markMatriksDirty();
        updateSelectionCounter();
    }

    function updateSelectionCounter() {
        const el = document.getElementById('selection-counter');
        if (!el) return;
        const totalK = document.querySelectorAll('.chk-krit-col').length;
        const activeK = document.querySelectorAll('.chk-krit-col:checked').length;
        const totalA = document.querySelectorAll('.chk-alt-row').length;
        const activeA = document.querySelectorAll('.chk-alt-row:checked').length;
        el.textContent = activeK + ' dari ' + totalK + ' kriteria dipilih · ' + activeA + ' dari ' + totalA + ' supplier diikutkan';
    }

    function markMatriksDirty() {
        isMatriksDirty = true;
        const hint = document.getElementById('matriks-status-hint');
        if (hint) {
            hint.innerHTML = '<span class="text-amber-700 font-medium">Ada perubahan skor yang belum disimpan. Klik <strong>Simpan Draf Skor</strong> atau lanjut <strong>Isi Bobot &amp; Hitung Peringkat</strong>.</span>';
        }
    }

    function confirmDiscardIfDirty() {
        if (!isMatriksDirty) return true;
        return confirm('Ada perubahan skor di tabel matriks yang belum disimpan. Jika melanjutkan aksi ini, perubahan skor yang belum disimpan akan direset. Lanjutkan?');
    }

    function openGuardedModal(modalId) {
        if (!confirmDiscardIfDirty()) return;
        openModal(modalId);
    }

    function openHitungConfigModal() {
        // Ensure we are looking at matrix panel
        switchWorkspaceTab('matriks');

        const selectedKritIds = Array.from(document.querySelectorAll('.chk-krit-col:checked')).map(cb => parseInt(cb.value, 10));
        const selectedAltIds = Array.from(document.querySelectorAll('.chk-alt-row:checked')).map(cb => parseInt(cb.value, 10));

        if (selectedKritIds.length === 0) {
            alert('Pilih (centang) minimal 1 kriteria pada judul kolom tabel terlebih dahulu.');
            return;
        }
        if (selectedAltIds.length < 2) {
            alert('Pilih (centang) minimal 2 supplier pada tabel untuk dibandingkan.');
            return;
        }

        // Validate that every active cell (selected supplier x selected criterion) is filled
        for (const saId of selectedAltIds) {
            const row = document.querySelector('.supplier-row[data-sa-id="' + saId + '"]');
            const supName = row ? row.dataset.supplierName : ('#' + saId);

            for (const skId of selectedKritIds) {
                const input = document.querySelector('.matrix-input[data-cell-sa="' + saId + '"][data-cell-sk="' + skId + '"]');
                if (!input) continue;
                const val = input.value.trim();
                const meta = KRITERIA_META[skId];
                if (!val || (meta.jenis_input === 'kuantitatif' && (isNaN(parseFloat(val)) || parseFloat(val) <= 0))) {
                    input.focus();
                    input.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/20');
                    setTimeout(() => input.classList.remove('border-rose-500', 'ring-2', 'ring-rose-500/20'), 2500);
                    alert('Mohon lengkapi nilai kriteria "' + meta.nama + '" untuk supplier "' + supName + '" terlebih dahulu.');
                    return;
                }
            }
        }

        document.getElementById('modal-hitung-subtitle').textContent =
            'Menghitung ' + selectedAltIds.length + ' supplier menggunakan ' + selectedKritIds.length + ' kriteria yang dipilih.';

        // 1. Build Bobot Inputs (1..10) for selected criteria
        const bobotList = document.getElementById('modal-bobot-list');
        bobotList.innerHTML = '';

        selectedKritIds.forEach(skId => {
            const meta = KRITERIA_META[skId];
            if (!meta) return;
            const initialBobot = Math.min(10, Math.max(1, meta.bobot_terakhir || 5));
            const sifatBadge = meta.tipe === 'cost' ?
                '<span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 text-[10.5px] font-semibold">Biaya (Cost)</span>' :
                '<span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-800 text-[10.5px] font-semibold">Keuntungan (Benefit)</span>';

            const item = document.createElement('div');
            item.className = 'modal-bobot-row px-4 py-3 bg-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3';
            item.innerHTML = `
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-slate-900 text-[13px]">${escapeHtml(meta.kode)} &ndash; ${escapeHtml(meta.nama)}</span>
                        ${sifatBadge}
                    </div>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <div class="w-24 hidden sm:block bg-slate-100 rounded-full h-1.5 overflow-hidden">
                        <div class="modal-bobot-bar bg-teal-700 h-1.5 rounded-full transition-all" style="width: 0%"></div>
                    </div>
                    <span class="modal-bobot-pct w-12 text-right text-slate-500 font-semibold tabular-nums">0%</span>
                    <input type="number" step="0.5" min="1" max="10" required
                           name="bobot_hitung[${skId}]"
                           value="${initialBobot}"
                           oninput="recalcModalBobot()"
                           class="modal-bobot-input w-20 text-center rounded-md border border-slate-300 bg-white px-2 py-1.5 text-xs font-bold text-slate-900 tabular-nums focus:border-teal-700 focus:outline-none">
                </div>
            `;
            bobotList.appendChild(item);
        });

        recalcModalBobot();

        // 2. Build Dynamic Qualitative Conversion Section for active qualitative criteria
        const qualSection = document.getElementById('modal-qual-section');
        const qualList = document.getElementById('modal-qual-list');
        qualList.innerHTML = '';

        let hasQualitative = false;
        selectedKritIds.forEach(skId => {
            const meta = KRITERIA_META[skId];
            if (!meta || meta.jenis_input !== 'kualitatif') return;

            // Gather unique NON-NUMERIC qualitative labels currently entered across active suppliers
            const labelMap = new Map(); // lower -> display label
            selectedAltIds.forEach(saId => {
                const inp = document.querySelector('.matrix-input[data-cell-sa="' + saId + '"][data-cell-sk="' + skId + '"]');
                if (!inp) return;
                const raw = inp.value.trim();
                if (!raw) return;
                // If user already typed a pure positive number (e.g. 85, 7, 4.5), use it directly as numeric score!
                if (/^[+-]?(\d+(\.\d*)?|\.\d+)$/.test(raw) && parseFloat(raw) > 0) {
                    return;
                }
                const lower = raw.toLowerCase();
                if (!labelMap.has(lower)) labelMap.set(lower, raw);
            });

            if (labelMap.size === 0) return;
            hasQualitative = true;

            const card = document.createElement('div');
            card.className = 'border border-slate-200 rounded-lg overflow-hidden bg-slate-50/50';

            const hintText = meta.tipe === 'cost' ?
                'Sifat Biaya: beri angka lebih kecil untuk kondisi yang lebih murah/menguntungkan.' :
                'Sifat Keuntungan: beri angka lebih besar untuk kondisi yang lebih bagus.';

            let rowsHtml = '';
            let idx = 0;
            labelMap.forEach((displayLabel, lowerKey) => {
                const savedVal = (meta.opsi_map && meta.opsi_map[lowerKey] !== undefined) ?
                    meta.opsi_map[lowerKey] :
                    '';
                rowsHtml += `
                    <div class="flex items-center justify-between gap-3 px-3.5 py-2 bg-white">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="px-2 py-0.5 rounded bg-sky-50 border border-sky-200/80 text-sky-900 font-semibold truncate">${escapeHtml(displayLabel)}</span>
                            <input type="hidden" name="konversi_kualitatif[${skId}][${idx}][label]" value="${escapeHtml(displayLabel)}">
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-slate-400">Nilai angka =</span>
                            <input type="number" step="0.01" min="0.01" required
                                   name="konversi_kualitatif[${skId}][${idx}][nilai]"
                                   value="${savedVal}"
                                   placeholder="Misal: 3"
                                   class="w-24 text-center rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-semibold text-slate-900 tabular-nums focus:border-teal-700 focus:outline-none">
                        </div>
                    </div>
                `;
                idx++;
            });

            card.innerHTML = `
                <div class="px-3.5 py-2.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-1">
                    <span class="font-semibold text-slate-900">${escapeHtml(meta.kode)} &ndash; ${escapeHtml(meta.nama)}</span>
                    <span class="text-[11px] text-slate-500">${hintText}</span>
                </div>
                <div class="divide-y divide-slate-100">${rowsHtml}</div>
            `;
            qualList.appendChild(card);
        });

        qualSection.classList.toggle('hidden', !hasQualitative);
        openModal('modal-hitung-config');
    }

    function recalcModalBobot() {
        const rows = document.querySelectorAll('.modal-bobot-row');
        let sum = 0;
        rows.forEach(r => {
            const val = parseFloat(r.querySelector('.modal-bobot-input')?.value || '0');
            if (!isNaN(val) && val > 0) sum += val;
        });
        const denom = Math.max(0.0001, sum);
        rows.forEach(r => {
            const inp = r.querySelector('.modal-bobot-input');
            const val = Math.max(0, parseFloat(inp?.value || '0') || 0);
            const pct = (val / denom) * 100;
            const bar = r.querySelector('.modal-bobot-bar');
            const lbl = r.querySelector('.modal-bobot-pct');
            if (bar) bar.style.width = pct.toFixed(1) + '%';
            if (lbl) lbl.textContent = pct.toFixed(1) + '%';
        });
    }

    function toggleNewKriteriaSatuan() {
        const sel = document.getElementById('sesi-krit-jenis');
        const wrap = document.getElementById('sesi-krit-satuan-wrap');
        if (sel && wrap) {
            wrap.classList.toggle('hidden', sel.value === 'kualitatif');
        }
    }

    function toggleNewKriteriaMasterMode() {
        const selected = document.querySelector('input[name="simpan_ke_master"]:checked');
        const kodeInput = document.getElementById('sesi-krit-kode');
        const kodeLabel = document.getElementById('sesi-krit-kode-label');
        if (!selected || !kodeInput || !kodeLabel) return;

        const isMaster = selected.value === '1';
        if (isMaster) {
            kodeInput.value = kodeInput.dataset.autoCode || kodeInput.value;
            kodeInput.readOnly = true;
            kodeInput.required = false;
            kodeInput.classList.remove('bg-white', 'text-slate-900', 'border-slate-300');
            kodeInput.classList.add('bg-slate-100', 'text-slate-600', 'border-slate-200', 'cursor-not-allowed');
            kodeLabel.innerHTML = 'Kode (Otomatis)';
        } else {
            kodeInput.readOnly = false;
            kodeInput.required = true;
            kodeInput.classList.remove('bg-slate-100', 'text-slate-600', 'border-slate-200', 'cursor-not-allowed');
            kodeInput.classList.add('bg-white', 'text-slate-900', 'border-slate-300');
            kodeLabel.innerHTML = 'Kode <span class="text-rose-600">*</span>';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateSelectionCounter();
        toggleNewKriteriaSatuan();
        toggleNewKriteriaMasterMode();

        const formMatriks = document.getElementById('form-matriks');
        if (formMatriks) {
            formMatriks.addEventListener('submit', () => {
                isMatriksDirty = false;
            });
        }

        document.querySelectorAll('form').forEach(form => {
            if (form.id === 'form-matriks') return;
            form.addEventListener('submit', e => {
                if (isMatriksDirty && !confirmDiscardIfDirty()) {
                    e.preventDefault();
                } else {
                    isMatriksDirty = false;
                }
            });
        });

        window.addEventListener('beforeunload', e => {
            if (isMatriksDirty) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    });
</script>
@endpush
@endsection