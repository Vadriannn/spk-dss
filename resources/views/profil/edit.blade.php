@extends('layouts.app')

@section('title', 'Pengaturan Akun — Faency.id')

@section('content')
<div class="w-full space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Pengaturan Akun</h1>
            <p class="text-sm text-slate-500 mt-0.5">Informasi profil pengguna dan pembaruan kata sandi.</p>
        </div>
        <form action="{{ route('logout') }}" method="POST" class="shrink-0">
            @csrf
            <button type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-md border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-xs font-semibold transition cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                <span>Logout / Keluar Akun</span>
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
    <!-- Profil -->
    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200/80">
            <h2 class="text-sm font-semibold text-slate-900">Profil Pengguna</h2>
        </div>
        <dl class="divide-y divide-slate-100 text-sm">
            <div class="px-5 py-3.5 grid grid-cols-1 sm:grid-cols-3 gap-1">
                <dt class="text-xs font-medium text-slate-500 sm:pt-0.5">Nama Lengkap</dt>
                <dd class="sm:col-span-2 font-medium text-slate-900">{{ auth()->user()->nama }}</dd>
            </div>
            <div class="px-5 py-3.5 grid grid-cols-1 sm:grid-cols-3 gap-1">
                <dt class="text-xs font-medium text-slate-500 sm:pt-0.5">Alamat Email</dt>
                <dd class="sm:col-span-2 text-slate-700">{{ auth()->user()->email }}</dd>
            </div>
            <div class="px-5 py-3.5 grid grid-cols-1 sm:grid-cols-3 gap-1">
                <dt class="text-xs font-medium text-slate-500 sm:pt-0.5">Peran Akses</dt>
                <dd class="sm:col-span-2">
                    <span class="inline-flex px-2.5 py-0.5 rounded text-xs font-semibold {{ auth()->user()->isManager() ? 'bg-teal-50 text-teal-800 border border-teal-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                        {{ auth()->user()->roleLabel() }}
                    </span>
                </dd>
            </div>
        </dl>
    </div>

    <!-- Ganti Password -->
    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200/80">
            <h2 class="text-sm font-semibold text-slate-900">Ubah Kata Sandi</h2>
            <p class="text-xs text-slate-500 mt-0.5">Gunakan minimal 8 karakter untuk menjaga keamanan akun.</p>
        </div>

        <form action="{{ route('profil.password') }}" method="POST" class="p-5 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:items-center">
                <label for="password_lama" class="text-xs font-semibold text-slate-700">Kata Sandi Saat Ini</label>
                <div class="sm:col-span-2">
                    <input id="password_lama" type="password" name="password_lama" required autocomplete="current-password"
                           class="w-full max-w-sm rounded-md border @error('password_lama') border-rose-400 @else border-slate-300 @enderror px-3 py-2 text-sm focus:border-teal-700 focus:outline-none focus:ring-3 focus:ring-teal-700/15">
                    @error('password_lama')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:items-center">
                <label for="new_password" class="text-xs font-semibold text-slate-700">Kata Sandi Baru</label>
                <div class="sm:col-span-2">
                    <input id="new_password" type="password" name="password" required autocomplete="new-password"
                           class="w-full max-w-sm rounded-md border @error('password') border-rose-400 @else border-slate-300 @enderror px-3 py-2 text-sm focus:border-teal-700 focus:outline-none focus:ring-3 focus:ring-teal-700/15">
                    @error('password')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:items-center">
                <label for="password_confirmation" class="text-xs font-semibold text-slate-700">Ulangi Kata Sandi Baru</label>
                <div class="sm:col-span-2">
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                           class="w-full max-w-sm rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none focus:ring-3 focus:ring-teal-700/15">
                </div>
            </div>

            <div class="pt-2 flex justify-end border-t border-slate-100">
                <button type="submit"
                        class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition cursor-pointer">
                    Simpan Kata Sandi
                </button>
            </div>
        </form>
    </div>
    </div>
</div>
@endsection
