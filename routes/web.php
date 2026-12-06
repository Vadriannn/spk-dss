<?php

use App\Http\Controllers\AlternatifController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KriteriaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RiwayatPerhitunganController;
use App\Http\Controllers\SesiKeputusanController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Authentication (guest only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Protected routes (must be logged in)
Route::middleware('auth')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Profil & Ganti Password
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password');

    // Master Kriteria
    Route::get('/kriterias', [KriteriaController::class, 'index'])->name('kriterias.index');
    Route::post('/kriterias', [KriteriaController::class, 'store'])->name('kriterias.store');
    Route::put('/kriterias/{kriteria}', [KriteriaController::class, 'update'])->name('kriterias.update');
    Route::delete('/kriterias/{kriteria}', [KriteriaController::class, 'destroy'])->name('kriterias.destroy');

    // Master Alternatif
    Route::get('/alternatifs', [AlternatifController::class, 'index'])->name('alternatifs.index');
    Route::post('/alternatifs', [AlternatifController::class, 'store'])->name('alternatifs.store');
    Route::put('/alternatifs/{alternatif}', [AlternatifController::class, 'update'])->name('alternatifs.update');
    Route::delete('/alternatifs/{alternatif}', [AlternatifController::class, 'destroy'])->name('alternatifs.destroy');

    // Sesi Keputusan & Matriks Penilaian & Hitung TOPSIS
    Route::get('/sesi-keputusans', [SesiKeputusanController::class, 'index'])->name('sesi-keputusans.index');
    Route::post('/sesi-keputusans', [SesiKeputusanController::class, 'store'])->name('sesi-keputusans.store');
    Route::get('/sesi-keputusans/{sesiKeputusan}', [SesiKeputusanController::class, 'show'])->name('sesi-keputusans.show');
    Route::put('/sesi-keputusans/{sesiKeputusan}', [SesiKeputusanController::class, 'update'])->name('sesi-keputusans.update');
    Route::delete('/sesi-keputusans/{sesiKeputusan}', [SesiKeputusanController::class, 'destroy'])->name('sesi-keputusans.destroy');

    Route::put('/sesi-keputusans/{sesiKeputusan}/kriterias', [SesiKeputusanController::class, 'updateKriterias'])->name('sesi-keputusans.kriterias.update');
    Route::post('/sesi-keputusans/{sesiKeputusan}/kriterias', [SesiKeputusanController::class, 'addKriteria'])->name('sesi-keputusans.kriterias.add');
    Route::post('/sesi-keputusans/{sesiKeputusan}/kriterias/new', [SesiKeputusanController::class, 'addNewKriteria'])->name('sesi-keputusans.kriterias.add-new');
    Route::delete('/sesi-keputusans/{sesiKeputusan}/kriterias/{sesiKriteria}', [SesiKeputusanController::class, 'removeKriteria'])->name('sesi-keputusans.kriterias.remove');

    Route::post('/sesi-keputusans/{sesiKeputusan}/alternatifs/existing', [SesiKeputusanController::class, 'addExistingAlternatif'])->name('sesi-keputusans.alternatifs.add-existing');
    Route::post('/sesi-keputusans/{sesiKeputusan}/alternatifs/new', [SesiKeputusanController::class, 'addNewAlternatif'])->name('sesi-keputusans.alternatifs.add-new');
    Route::delete('/sesi-keputusans/{sesiKeputusan}/alternatifs/{sesiAlternatif}', [SesiKeputusanController::class, 'removeAlternatif'])->name('sesi-keputusans.alternatifs.remove');

    Route::put('/sesi-keputusans/{sesiKeputusan}/penilaians', [SesiKeputusanController::class, 'updatePenilaian'])->name('sesi-keputusans.penilaians.update');

    // Khusus Manager: Hitung TOPSIS, Lihat Hasil Akhir & Riwayat, Tetapkan Status Selesai, Kelola Pengguna
    Route::middleware('manager')->group(function () {
        Route::patch('/sesi-keputusans/{sesiKeputusan}/status', [SesiKeputusanController::class, 'toggleStatus'])->name('sesi-keputusans.toggle-status');
        Route::post('/sesi-keputusans/{sesiKeputusan}/hitung', [SesiKeputusanController::class, 'hitung'])->name('sesi-keputusans.hitung');

        Route::get('/riwayat-perhitungans', [RiwayatPerhitunganController::class, 'index'])->name('riwayat-perhitungans.index');
        Route::get('/riwayat-perhitungans/bandingkan', [RiwayatPerhitunganController::class, 'compare'])->name('riwayat-perhitungans.compare');
        Route::get('/riwayat-perhitungans/{riwayatPerhitungan}', [RiwayatPerhitunganController::class, 'show'])->name('riwayat-perhitungans.show');
        Route::delete('/riwayat-perhitungans/{riwayatPerhitungan}', [RiwayatPerhitunganController::class, 'destroy'])->name('riwayat-perhitungans.destroy');

        Route::get('/penggunas', [UserController::class, 'index'])->name('users.index');
        Route::post('/penggunas', [UserController::class, 'store'])->name('users.store');
        Route::put('/penggunas/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/penggunas/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});

