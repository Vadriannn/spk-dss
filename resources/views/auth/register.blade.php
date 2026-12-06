@extends('layouts.app')

@section('title', 'Daftar Akun — Faency.id')

@section('content')
<div class="w-full max-w-[400px] mx-auto">
    <div class="bg-white border border-slate-200/90 rounded-lg p-6 sm:p-7 shadow-[0_1px_3px_rgba(15,23,42,0.04)]">
        <h1 class="text-lg font-bold text-slate-900 mb-1">Buat Akun Baru</h1>
        <p class="text-xs text-slate-500 mb-5">Daftarkan akun operasional untuk mengakses evaluasi pemasok.</p>

        <form action="{{ url('/register') }}" method="POST" class="space-y-4 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap</label>
                <input type="text" name="nama" value="{{ old('nama') }}" required
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                <input type="password" name="password" required
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Ulangi Kata Sandi</label>
                <input type="password" name="password_confirmation" required
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-md bg-teal-700 hover:bg-teal-800 text-white py-2.5 font-semibold cursor-pointer">
                Daftar
            </button>
        </form>

        <p class="mt-4 text-center text-xs text-slate-500">
            Sudah memiliki akun? <a href="{{ route('login') }}" class="text-teal-700 font-semibold hover:underline">Masuk</a>
        </p>
    </div>
</div>
@endsection
