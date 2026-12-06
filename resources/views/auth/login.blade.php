@extends('layouts.app')

@section('title', 'Masuk — Evaluasi Supplier Faency.id')

@section('content')
<div class="w-full max-w-[400px] mx-auto">
    <div class="flex items-center gap-3 mb-7">
        <div class="w-9 h-9 rounded-md bg-teal-700 flex items-center justify-center text-white shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                <line x1="7" y1="7" x2="7.01" y2="7"/>
            </svg>
        </div>
        <div>
            <div class="text-base font-bold text-slate-900 leading-tight">Faency.id</div>
            <div class="text-xs text-slate-500">Sistem Evaluasi &amp; Seleksi Pemasok</div>
        </div>
    </div>

    <div class="bg-white border border-slate-200/90 rounded-lg p-6 sm:p-7 shadow-[0_1px_3px_rgba(15,23,42,0.04)]">
        <div class="mb-5">
            <h1 class="text-lg font-bold text-slate-900">Masuk ke Akun Anda</h1>
            <p class="text-xs text-slate-500 mt-1">Gunakan nama pengguna atau email terdaftar untuk melanjutkan.</p>
        </div>

        <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="login" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Pengguna atau Email</label>
                <input id="login" type="text" name="login" value="{{ old('login', old('email')) }}" required autofocus autocomplete="username"
                       placeholder="Contoh: Staff atau manager@faency.id"
                       class="w-full rounded-md border @error('login') border-rose-400 focus:border-rose-500 focus:ring-rose-500/20 @else border-slate-300 focus:border-teal-700 focus:ring-teal-700/15 @enderror bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-3 transition">
                @error('login')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                <div class="relative">
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           placeholder="Masukkan kata sandi"
                           class="w-full rounded-md border border-slate-300 bg-white pl-3 pr-10 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-700 focus:outline-none focus:ring-3 focus:ring-teal-700/15 transition">
                    <button type="button" onclick="const p = document.getElementById('password'); p.type = p.type === 'password' ? 'text' : 'password';"
                            class="absolute inset-y-0 right-0 px-3 text-slate-400 hover:text-slate-600 text-xs font-medium cursor-pointer">
                        Lihat
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between pt-0.5">
                <label for="remember" class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="remember" id="remember" class="rounded border-slate-300 text-teal-700 focus:ring-teal-700">
                    <span class="text-xs text-slate-600">Tetap masuk di perangkat ini</span>
                </label>
            </div>

            <button type="submit"
                    class="w-full rounded-md bg-teal-700 hover:bg-teal-800 text-white py-2.5 px-4 text-sm font-semibold transition cursor-pointer">
                Masuk
            </button>
        </form>
    </div>

    <p class="mt-5 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} Faency.id &middot; Internal Procurement Tool
    </p>
</div>
@endsection
