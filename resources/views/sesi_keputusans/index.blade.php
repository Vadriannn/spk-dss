@extends('layouts.app')

@section('title', 'Penilaian Supplier — Faency.id')

@section('content')
@php $isManager = auth()->user()?->isManager() ?? false; @endphp
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Penilaian Supplier</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                {{ $isManager ? 'Pilih sesi evaluasi untuk mengisi skor (kuantitatif/kualitatif), memilih kriteria aktif, dan menghitung rekomendasi.' : 'Buat sesi evaluasi baru atau buka sesi yang ada untuk menginput nilai kriteria supplier.' }}
            </p>
        </div>
        <button type="button" onclick="openModal('modal-create-sesi')"
                class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer shrink-0">
            + Buat Sesi Penilaian Baru
        </button>
    </div>

    <!-- Sessions Table -->
    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        @if ($sesis->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Nama Sesi Evaluasi</th>
                            <th class="px-4 py-3.5 text-left">Cakupan Data</th>
                            @if ($isManager)
                                <th class="px-4 py-3.5 text-left">Rekomendasi Terakhir</th>
                            @endif
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                         @foreach ($sesis as $sesi)
                            @php
                                $top = ($isManager && $sesi->latestRiwayat && $sesi->latestRiwayat->hasilPerhitungans->isNotEmpty())
                                    ? $sesi->latestRiwayat->hasilPerhitungans->first()
                                    : null;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-4 max-w-md">
                                    <a href="{{ route('sesi-keputusans.show', $sesi) }}" class="font-semibold text-slate-900 hover:text-teal-700 text-[14px] block">
                                        {{ $sesi->nama }}
                                    </a>
                                    @if ($sesi->deskripsi)
                                        <p class="text-xs text-slate-500 mt-0.5 line-clamp-1">{{ $sesi->deskripsi }}</p>
                                    @endif
                                    <div class="text-[11px] text-slate-400 mt-1">Dibuat oleh {{ $sesi->user?->nama ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-xs text-slate-600 tabular-nums">
                                    <div><strong class="text-slate-800">{{ $sesi->sesi_alternatifs_count }}</strong> supplier</div>
                                    <div class="text-slate-400 mt-0.5">{{ $sesi->sesi_kriterias_count }} kriteria</div>
                                </td>
                                @if ($isManager)
                                    <td class="px-4 py-4 whitespace-nowrap text-xs">
                                        @if ($top)
                                            <div class="font-semibold text-slate-900">{{ $top->sesiAlternatif->alternatif->nama }}</div>
                                            <div class="text-teal-700 font-medium tabular-nums mt-0.5">Peringkat #1 &middot; Skor {{ number_format($top->nilai_preferensi, 4) }}</div>
                                        @else
                                            <span class="text-slate-400">Belum dihitung</span>
                                        @endif
                                    </td>
                                @endif
                                <td class="px-4 py-4 whitespace-nowrap text-center">
                                    <span class="inline-flex px-2.5 py-0.5 rounded text-[11px] font-semibold {{ $sesi->status === 'selesai' ? 'bg-teal-50 text-teal-800 border border-teal-200' : 'bg-slate-100 text-slate-700' }}">
                                        {{ ucfirst($sesi->status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('sesi-keputusans.show', $sesi) }}"
                                           class="px-3 py-1.5 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition">
                                            {{ $isManager ? 'Buka Penilaian' : 'Input Nilai' }}
                                        </a>
                                        @if ($isManager && $sesi->latestRiwayat)
                                            <a href="{{ route('riwayat-perhitungans.show', $sesi->latestRiwayat) }}"
                                               class="px-3 py-1.5 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition">
                                                Hasil
                                            </a>
                                        @endif
                                        <form action="{{ route('sesi-keputusans.destroy', $sesi) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Hapus sesi penilaian \'{{ addslashes($sesi->nama) }}\' beserta riwayatnya?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus sesi"
                                                    class="p-1.5 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-12 text-center">
                <p class="text-sm font-semibold text-slate-800">Belum ada sesi penilaian supplier</p>
                <p class="text-xs text-slate-500 mt-1 mb-4">Buat sesi penilaian baru untuk mulai membandingkan kandidat pemasok.</p>
                <button type="button" onclick="openModal('modal-create-sesi')"
                        class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                    + Buat Sesi Penilaian Pertama
                </button>
            </div>
        @endif
    </div>
</div>

<!-- Modal: Buat Sesi Penilaian Baru -->
<div id="modal-create-sesi" data-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/50"
     onclick="if (event.target === this) closeModal('modal-create-sesi')">
    <div class="bg-white border border-slate-200 rounded-lg shadow-xl w-full max-w-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">Buat Sesi Penilaian Baru</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pilih kriteria dan daftar supplier awal. Bobot baru akan diminta saat Anda menjalankan perhitungan.</p>
            </div>
            <button type="button" onclick="closeModal('modal-create-sesi')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('sesi-keputusans.store') }}" method="POST" class="p-5 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Sesi Evaluasi <span class="text-rose-600">*</span></label>
                <input type="text" name="nama" required placeholder="Contoh: Evaluasi Pemasok Kuartal IV 2026"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none focus:ring-3 focus:ring-teal-700/15">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan / Tujuan (Opsional)</label>
                    <input type="text" name="deskripsi" placeholder="Catatan singkat sesi"
                           class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Salin Skor Awal Dari</label>
                    <select name="copy_from_sesi_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                        <option value="">Kosong (Isi Baru dari Awal)</option>
                        @foreach ($sesis as $s)
                            <option value="{{ $s->id }}">{{ $s->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-semibold text-slate-700">Kriteria ({{ $kriterias->count() }})</label>
                        <button type="button" onclick="toggleCheckboxes('chk-kriteria')" class="text-[11px] font-medium text-teal-700 hover:underline cursor-pointer">Pilih/Batal Semua</button>
                    </div>
                    <div class="max-h-40 overflow-y-auto border border-slate-200 rounded-md p-2.5 space-y-1.5 bg-slate-50/50 text-xs">
                        @foreach ($kriterias as $k)
                            <label class="flex items-center gap-2 cursor-pointer py-0.5">
                                <input type="checkbox" name="kriteria_ids[]" value="{{ $k->id }}" checked class="chk-kriteria rounded border-slate-300 text-teal-700 focus:ring-teal-700">
                                <span class="text-slate-700"><strong class="text-slate-900">{{ $k->kode }}</strong> &ndash; {{ $k->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-semibold text-slate-700">Supplier Awal ({{ $alternatifs->count() }})</label>
                        <button type="button" onclick="toggleCheckboxes('chk-alternatif')" class="text-[11px] font-medium text-teal-700 hover:underline cursor-pointer">Pilih/Batal Semua</button>
                    </div>
                    <div class="max-h-40 overflow-y-auto border border-slate-200 rounded-md p-2.5 space-y-1.5 bg-slate-50/50 text-xs">
                        @foreach ($alternatifs as $a)
                            <label class="flex items-center gap-2 cursor-pointer py-0.5">
                                <input type="checkbox" name="alternatif_ids[]" value="{{ $a->id }}" checked class="chk-alternatif rounded border-slate-300 text-teal-700 focus:ring-teal-700">
                                <span class="text-slate-700 truncate"><strong class="text-slate-900">{{ $a->kode }}</strong> &ndash; {{ $a->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeModal('modal-create-sesi')"
                        class="px-4 py-2 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                    Buat Sesi &amp; Lanjut Isi Nilai
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function toggleCheckboxes(cls) {
        const boxes = Array.from(document.querySelectorAll('.' + cls));
        const allChecked = boxes.every(b => b.checked);
        boxes.forEach(b => b.checked = !allChecked);
    }

    @if (request()->boolean('buat'))
        document.addEventListener('DOMContentLoaded', () => openModal('modal-create-sesi'));
    @endif
</script>
@endpush
@endsection
