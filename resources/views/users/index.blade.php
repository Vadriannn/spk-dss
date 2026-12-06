@extends('layouts.app')

@section('title', 'Kelola Pengguna & Role — Faency.id')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Kelola Pengguna &amp; Hak Akses</h1>
            <p class="text-sm text-slate-500 mt-0.5">Setiap pengguna memiliki 1 role (<strong>Manager</strong> atau <strong>Staff Pembelian</strong>).</p>
        </div>
        <button type="button" onclick="openModal('modal-create-user')"
                class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer shrink-0">
            + Tambah Akun Pengguna
        </button>
    </div>

    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 text-left">Nama Pengguna</th>
                        <th class="px-4 py-3.5 text-left">Email Login</th>
                        <th class="px-4 py-3.5 text-left">Role / Hak Akses</th>
                        <th class="px-5 py-3.5 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $u)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">
                                {{ $u->nama }}
                                @if ($u->id === auth()->id())
                                    <span class="ml-1.5 text-[11px] font-normal text-slate-400">(Anda)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600">{{ $u->email }}</td>
                            <td class="px-4 py-3.5">
                                @if ($u->isManager())
                                    <span class="inline-flex px-2.5 py-0.5 rounded text-xs font-semibold bg-teal-50 text-teal-800 border border-teal-200">
                                        {{ $u->roleLabel() }} (Akses Penuh)
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $u->roleLabel() }} (Input Sesi &amp; Nilai)
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            data-action="{{ route('users.update', $u) }}"
                                            data-nama="{{ $u->nama }}"
                                            data-email="{{ $u->email }}"
                                            data-roles-id="{{ $u->roles_id }}"
                                            onclick="openEditUserModal(this)"
                                            class="px-3 py-1.5 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium cursor-pointer">
                                        Ubah
                                    </button>
                                    @if ($u->id !== auth()->id())
                                        <form action="{{ route('users.destroy', $u) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Hapus akun {{ addslashes($u->nama) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus akun"
                                                    class="p-1.5 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Tambah Akun -->
<div id="modal-create-user" data-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/50"
     onclick="if (event.target === this) closeModal('modal-create-user')">
    <div class="bg-white border border-slate-200 rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Tambah Akun Pengguna</h2>
            <button type="button" onclick="closeModal('modal-create-user')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <form action="{{ route('users.store') }}" method="POST" class="p-5 space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-600">*</span></label>
                <input type="text" name="nama" required placeholder="Contoh: Budi — Staff Pembelian"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Email Login <span class="text-rose-600">*</span></label>
                <input type="email" name="email" required placeholder="staff2@faency.id"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Role / Hak Akses <span class="text-rose-600">*</span></label>
                <select name="roles_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                    @foreach ($roles as $r)
                        <option value="{{ $r->id }}" {{ $r->kode === 'staff' ? 'selected' : '' }}>
                            {{ $r->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kata Sandi Awal <span class="text-rose-600">*</span></label>
                <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-create-user')"
                        class="px-4 py-2 rounded-md border border-slate-300 bg-white text-slate-700 font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white font-semibold cursor-pointer">
                    Simpan Akun
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Akun -->
<div id="modal-edit-user" data-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-slate-900/50"
     onclick="if (event.target === this) closeModal('modal-edit-user')">
    <div class="bg-white border border-slate-200 rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Ubah Akun Pengguna</h2>
            <button type="button" onclick="closeModal('modal-edit-user')" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="form-edit-user" method="POST" class="p-5 space-y-4 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-600">*</span></label>
                <input type="text" id="edit-user-nama" name="nama" required
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Email Login <span class="text-rose-600">*</span></label>
                <input type="email" id="edit-user-email" name="email" required
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Role / Hak Akses <span class="text-rose-600">*</span></label>
                <select id="edit-user-roles-id" name="roles_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
                    @foreach ($roles as $r)
                        <option value="{{ $r->id }}">{{ $r->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kata Sandi Baru (Kosongkan jika tidak diganti)</label>
                <input type="password" name="password" minlength="8" placeholder="Minimal 8 karakter"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-edit-user')"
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
    function openEditUserModal(btn) {
        document.getElementById('form-edit-user').action = btn.dataset.action;
        document.getElementById('edit-user-nama').value = btn.dataset.nama || '';
        document.getElementById('edit-user-email').value = btn.dataset.email || '';
        document.getElementById('edit-user-roles-id').value = btn.dataset.rolesId || '';
        openModal('modal-edit-user');
    }
</script>
@endpush
@endsection
