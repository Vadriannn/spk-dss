<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahan kolom ringan pada struktur 11 tabel utama (tanpa menambah tabel baru)
     * untuk mendukung:
     * - Master kriteria tanpa bobot & pembeda kuantitatif/kualitatif
     * - Pemilihan kriteria & alternatif aktif per perhitungan
     * - Input skor kualitatif dinamis (tidak dipatok di awal)
     * - Input bobot (skala 1-10) setiap kali mau menghitung beserta snapshot riwayatnya
     */
    public function up(): void
    {
        Schema::table('kriterias', function (Blueprint $table) {
            $table->enum('jenis_input', ['kuantitatif', 'kualitatif'])->default('kuantitatif')->after('enum');
            $table->string('satuan', 30)->nullable()->after('jenis_input');
            $table->decimal('bobot_default', 10, 4)->nullable()->default(null)->change();
        });

        Schema::table('sesi_kriterias', function (Blueprint $table) {
            $table->boolean('digunakan')->default(true)->after('tipe');
            $table->enum('jenis_input', ['kuantitatif', 'kualitatif'])->default('kuantitatif')->after('digunakan');
            $table->json('opsi_kualitatif')->nullable()->after('jenis_input');
            $table->decimal('bobot', 10, 4)->nullable()->default(null)->change();
        });

        Schema::table('sesi_alternatifs', function (Blueprint $table) {
            $table->boolean('digunakan')->default(true)->after('alternatifs_id');
        });

        Schema::table('penilaians', function (Blueprint $table) {
            $table->decimal('nilai', 14, 4)->nullable()->default(null)->change();
            $table->string('nilai_teks', 100)->nullable()->after('nilai');
        });

        Schema::table('ideal_perhitungans', function (Blueprint $table) {
            $table->decimal('bobot', 10, 4)->default(1)->after('ideal_negatif');
            $table->decimal('bobot_normalisasi', 10, 6)->default(0)->after('bobot');
            $table->enum('tipe', ['benefit', 'cost'])->default('benefit')->after('bobot_normalisasi');
        });

        Schema::table('detail_perhitungans', function (Blueprint $table) {
            $table->string('nilai_label', 100)->nullable()->after('nilai_awal');
        });
    }

    public function down(): void
    {
        Schema::table('detail_perhitungans', function (Blueprint $table) {
            $table->dropColumn('nilai_label');
        });

        Schema::table('ideal_perhitungans', function (Blueprint $table) {
            $table->dropColumn(['bobot', 'bobot_normalisasi', 'tipe']);
        });

        Schema::table('penilaians', function (Blueprint $table) {
            $table->dropColumn('nilai_teks');
        });

        Schema::table('sesi_alternatifs', function (Blueprint $table) {
            $table->dropColumn('digunakan');
        });

        Schema::table('sesi_kriterias', function (Blueprint $table) {
            $table->dropColumn(['digunakan', 'jenis_input', 'opsi_kualitatif']);
        });

        Schema::table('kriterias', function (Blueprint $table) {
            $table->dropColumn(['jenis_input', 'satuan']);
        });
    }
};
