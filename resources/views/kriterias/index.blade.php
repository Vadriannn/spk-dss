@extends('layouts.app')

@section('title', 'Kriteria Penilaian — Faency.id')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Kriteria Penilaian</h1>
            <p class="text-sm text-slate-500 mt-0.5">Daftar parameter evaluasi pemasok. Bobot prioritas (1&ndash;10) dan konversi kualitatif ditentukan secara dinamis saat perhitungan.</p>
        </div>
        <button type="button" onclick="openModal('modal-create-kriteria')"
                class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer shrink-0">
            + Tambah Kriteria
        </button>
    </div>

    <!-- Explanation Banner -->
    <div class="bg-white border border-slate-200 rounded-lg p-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        <div class="flex items-start gap-2.5">
            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 border border-slate-200 font-semibold shrink-0">Kuantitatif</span>
            <p class="text-slate-600 leading-relaxed">Dinilai menggunakan <strong>angka terukur asli</strong> (misalnya harga dalam Rupiah atau jumlah barang terjual dalam pcs).</p>
        </div>
        <div class="flex items-start gap-2.5">
            <span class="px-2 py-0.5 rounded bg-teal-50 text-teal-800 border border-teal-200/80 font-semibold shrink-0">Kualitatif</span>
            <p class="text-slate-600 leading-relaxed">Dinilai menggunakan <strong>deskripsi / kategori kata</strong> (seperti <em>Grade A, Tinggi, Baik</em>) yang skalanya fleksibel dan tidak dipatok mati di awal.</p>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        @if ($kriterias->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3 text-left w-20">Kode</th>
                            <th class="px-4 py-3 text-left">Nama Kriteria</th>
                            <th class="px-4 py-3 text-left w-44">Jenis Input</th>
                            <th class="px-4 py-3 text-left w-44">Sifat Atribut</th>
                            <th class="px-4 py-3 text-left">Keterangan</th>
                            <th class="px-5 py-3 text-right w-36">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($kriterias as $kriteria)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5 text-xs font-semibold text-slate-600 tabular-nums whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200/80 text-slate-700">{{ $kriteria->kode }}</span>
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-900 text-[13.5px]">
                                    {{ $kriteria->nama }}
                                    @if ($kriteria->jenis_input === 'kuantitatif' && $kriteria->satuan)
                                        <span class="ml-1 text-xs font-normal text-slate-400">({{ $kriteria->satuan }})</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                    @if ($kriteria->jenis_input === 'kualitatif')
                                        <span class="px-2 py-0.5 rounded bg-sky-50 text-sky-800 border border-sky-200/80 font-semibold text-[11px]">Kualitatif (Teks/Kategori)</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 font-semibold text-[11px]">Kuantitatif (Angka)</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                    @if ($kriteria->enum === 'cost')
                                        <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200/80 font-semibold text-[11px]">Biaya (Rendah = Baik)</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-teal-50 text-teal-800 border border-teal-200/80 font-semibold text-[11px]">Keuntungan (Tinggi = Baik)</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-500 max-w-md leading-relaxed">
                                    {{ $kriteria->deskripsi ?: '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                                data-action="{{ route('kriterias.update', $kriteria) }}"
                                                data-kode="{{ $kriteria->kode }}"
                                                data-nama="{{ $kriteria->nama }}"
                                                data-enum="{{ $kriteria->enum }}"
                                                data-jenis="{{ $kriteria->jenis_input ?? 'kuantitatif' }}"
                                                data-satuan="{{ $kriteria->satuan }}"
                                                data-deskripsi="{{ $kriteria->deskripsi }}"
                                                onclick="openEditKriteriaModal(this)"
                                                class="px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium cursor-pointer">
                                            Edit
                                        </button>
                                        <form action="{{ route('kriterias.destroy', $kriteria) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Hapus kriteria {{ addslashes($kriteria->nama) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-2.5 py-1 rounded border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-xs font-medium cursor-pointer">
                                                Hapus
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
            <div class="p-12 text-center text-sm text-slate-500">
                Belum ada kriteria penilaian terdaftar.
            </div>
        @endif
    </div>
</div>

<!-- Modal: Tambah Kriteria (Tanpa Bobot!) -->
<div id="modal-create-kriteria" data-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/50"
     onclick="if (event.target === this) closeModal('modal-create-kriteria')">
    <div class="bg-white border border-slate-200 rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">Tambah Kriteria Baru</h2>
                <p class="text-xs text-slate-500 mt-0.5">Bobot tidak diisi di sini, melainkan saat akan melakukan perhitungan.</p>
            </div>
            <button type="button" onclick="closeModal('modal-create-kriteria')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <form action="{{ route('kriterias.store') }}" method="POST" class="p-5 space-y-4 text-xs">
            @csrf
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode <span class="text-rose-600">*</span></label>
                    <input type="text" name="kode" value="{{ old('kode', 'C' . ($kriterias->count() + 1)) }}" required
                           class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold tabular-nums focus:border-teal-700 focus:outline-none">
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
                    <select id="create-krit-jenis" name="jenis_input" onchange="toggleSatuanField('create')"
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

            <div id="create-satuan-wrap">
                <label class="block font-semibold text-slate-700 mb-1">Satuan Angka (Opsional)</label>
                <input type="text" name="satuan" value="{{ old('satuan') }}" placeholder="Contoh: Rp, pcs/bln, hari"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Deskripsi Kriteria (Opsional)</label>
                <textarea name="deskripsi" rows="2" placeholder="Penjelasan singkat apa yang dinilai dari kriteria ini"
                          class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">{{ old('deskripsi') }}</textarea>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-create-kriteria')"
                        class="px-4 py-2 rounded-md border border-slate-300 bg-white text-slate-700 font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white font-semibold cursor-pointer">
                    Simpan Kriteria
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Kriteria (Tanpa Bobot!) -->
<div id="modal-edit-kriteria" data-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/50"
     onclick="if (event.target === this) closeModal('modal-edit-kriteria')">
    <div class="bg-white border border-slate-200 rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Edit Kriteria Penilaian</h2>
            <button type="button" onclick="closeModal('modal-edit-kriteria')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="form-edit-kriteria" method="POST" class="p-5 space-y-4 text-xs">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode <span class="text-rose-600">*</span></label>
                    <input type="text" id="edit-krit-kode" name="kode" required
                           class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold tabular-nums focus:border-teal-700 focus:outline-none">
                </div>
                <div class="col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Nama Kriteria <span class="text-rose-600">*</span></label>
                    <input type="text" id="edit-krit-nama" name="nama" required
                           class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Jenis Input Skor <span class="text-rose-600">*</span></label>
                    <select id="edit-krit-jenis" name="jenis_input" onchange="toggleSatuanField('edit')"
                            class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                        <option value="kuantitatif">Kuantitatif (Angka)</option>
                        <option value="kualitatif">Kualitatif (Kategori)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Sifat Kriteria <span class="text-rose-600">*</span></label>
                    <select id="edit-krit-enum" name="enum" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                        <option value="benefit">Keuntungan (Benefit)</option>
                        <option value="cost">Biaya (Cost)</option>
                    </select>
                </div>
            </div>

            <div id="edit-satuan-wrap">
                <label class="block font-semibold text-slate-700 mb-1">Satuan Angka (Opsional)</label>
                <input type="text" id="edit-krit-satuan" name="satuan" placeholder="Contoh: Rp, pcs/bln"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Deskripsi Kriteria (Opsional)</label>
                <textarea id="edit-krit-deskripsi" name="deskripsi" rows="2"
                          class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none"></textarea>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-edit-kriteria')"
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
    function toggleSatuanField(mode) {
        const sel = document.getElementById(mode + '-krit-jenis');
        const wrap = document.getElementById(mode + '-satuan-wrap');
        if (sel && wrap) {
            wrap.classList.toggle('hidden', sel.value !== 'kuantitatif');
        }
    }

    function openEditKriteriaModal(btn) {
        document.getElementById('form-edit-kriteria').action = btn.dataset.action;
        document.getElementById('edit-krit-kode').value = btn.dataset.kode || '';
        document.getElementById('edit-krit-nama').value = btn.dataset.nama || '';
        document.getElementById('edit-krit-enum').value = btn.dataset.enum || 'benefit';
        document.getElementById('edit-krit-jenis').value = btn.dataset.jenis || 'kuantitatif';
        document.getElementById('edit-krit-satuan').value = btn.dataset.satuan || '';
        document.getElementById('edit-krit-deskripsi').value = btn.dataset.deskripsi || '';
        toggleSatuanField('edit');
        openModal('modal-edit-kriteria');
    }
</script>
@endpush
@endsection
