@extends('layouts.app')

@section('title', 'Daftar Supplier — Faency.id')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Daftar Supplier</h1>
            <p class="text-sm text-slate-500 mt-0.5">Data induk toko dan pemasok pakaian thrift ({{ $alternatifs->total() }} terdaftar).</p>
        </div>
        <button type="button" onclick="openModal('modal-create-alt')"
                class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer shrink-0">
            + Tambah Supplier
        </button>
    </div>

    <!-- Table Card -->
    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="relative w-full sm:w-72">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" oninput="filterAltTable(this.value)" placeholder="Cari kode atau nama supplier..."
                       class="w-full rounded-md border border-slate-300 bg-white pl-9 pr-3 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-teal-700 focus:outline-none">
            </div>
            <a href="{{ route('sesi-keputusans.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">
                Nilai Supplier di Sesi Evaluasi &rarr;
            </a>
        </div>

        @if ($alternatifs->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3 text-left w-24">Kode</th>
                            <th class="px-4 py-3 text-left">Nama Toko / Supplier</th>
                            <th class="px-4 py-3 text-left">Keterangan / Lokasi</th>
                            <th class="px-5 py-3 text-right w-36">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($alternatifs as $alt)
                            <tr class="alt-row hover:bg-slate-50/70 transition"
                                data-search="{{ mb_strtolower($alt->kode . ' ' . $alt->nama . ' ' . $alt->deskripsi) }}">
                                <td class="px-5 py-3.5 text-xs font-semibold text-slate-600 tabular-nums whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200/80 text-slate-700">{{ $alt->kode }}</span>
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-900 text-[13.5px]">
                                    {{ $alt->nama }}
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-500">
                                    {{ $alt->deskripsi ?: '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                                data-action="{{ route('alternatifs.update', $alt) }}"
                                                data-kode="{{ $alt->kode }}"
                                                data-nama="{{ $alt->nama }}"
                                                data-deskripsi="{{ $alt->deskripsi }}"
                                                onclick="openEditAltModal(this)"
                                                class="px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium cursor-pointer">
                                            Edit
                                        </button>
                                        <form action="{{ route('alternatifs.destroy', $alt) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Hapus supplier {{ addslashes($alt->nama) }} dari basis data?')">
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

            @if ($alternatifs->hasPages())
                <div class="px-5 py-3 border-t border-slate-200 text-xs text-slate-500">
                    {{ $alternatifs->links() }}
                </div>
            @endif
        @else
            <div class="p-12 text-center text-sm text-slate-500">
                Belum ada data supplier terdaftar.
            </div>
        @endif
    </div>
</div>

<!-- Modal: Tambah Supplier -->
<div id="modal-create-alt" data-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/50"
     onclick="if (event.target === this) closeModal('modal-create-alt')">
    <div class="bg-white border border-slate-200 rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Tambah Supplier Baru</h2>
            <button type="button" onclick="closeModal('modal-create-alt')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <form action="{{ route('alternatifs.store') }}" method="POST" class="p-5 space-y-4 text-xs">
            @csrf
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode <span class="text-rose-600">*</span></label>
                    <input type="text" name="kode" value="{{ old('kode', $suggestedCode) }}" required
                           class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold tabular-nums focus:border-teal-700 focus:outline-none">
                </div>
                <div class="col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Nama Toko / Supplier <span class="text-rose-600">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama') }}" placeholder="Contoh: Thrift Nusantara" required
                           class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Keterangan / Lokasi</label>
                <textarea name="deskripsi" rows="3" placeholder="Alamat pasar, kontak, atau spesialisasi barang"
                          class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">{{ old('deskripsi') }}</textarea>
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-create-alt')"
                        class="px-4 py-2 rounded-md border border-slate-300 bg-white text-slate-700 font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white font-semibold cursor-pointer">
                    Simpan Supplier
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Supplier -->
<div id="modal-edit-alt" data-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/50"
     onclick="if (event.target === this) closeModal('modal-edit-alt')">
    <div class="bg-white border border-slate-200 rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Edit Data Supplier</h2>
            <button type="button" onclick="closeModal('modal-edit-alt')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="form-edit-alt" method="POST" class="p-5 space-y-4 text-xs">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode <span class="text-rose-600">*</span></label>
                    <input type="text" id="edit-alt-kode" name="kode" required
                           class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold tabular-nums focus:border-teal-700 focus:outline-none">
                </div>
                <div class="col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Nama Toko / Supplier <span class="text-rose-600">*</span></label>
                    <input type="text" id="edit-alt-nama" name="nama" required
                           class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Keterangan / Lokasi</label>
                <textarea id="edit-alt-deskripsi" name="deskripsi" rows="3"
                          class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none"></textarea>
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-edit-alt')"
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
    function openEditAltModal(btn) {
        document.getElementById('form-edit-alt').action = btn.dataset.action;
        document.getElementById('edit-alt-kode').value = btn.dataset.kode || '';
        document.getElementById('edit-alt-nama').value = btn.dataset.nama || '';
        document.getElementById('edit-alt-deskripsi').value = btn.dataset.deskripsi || '';
        openModal('modal-edit-alt');
    }

    function filterAltTable(query) {
        const q = query.trim().toLowerCase();
        document.querySelectorAll('.alt-row').forEach(row => {
            row.classList.toggle('hidden', q && !row.dataset.search.includes(q));
        });
    }
</script>
@endpush
@endsection
