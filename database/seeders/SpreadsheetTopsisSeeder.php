<?php

namespace Database\Seeders;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\Penilaian;
use App\Models\SesiAlternatif;
use App\Models\SesiKeputusan;
use App\Models\SesiKriteria;
use App\Models\User;
use App\Services\TopsisService;
use Illuminate\Database\Seeder;

class SpreadsheetTopsisSeeder extends Seeder
{
    /**
     * Seeder awal untuk skenario verifikasi spreadsheet/Excel:
     * 3 Supplier (A1, A2, A3) x 4 Kriteria (C1, C2, C7, C8)
     * dengan bobot ternormalisasi 0.30, 0.35, 0.20, 0.15 (input skala 1-10: 6, 7, 4, 3).
     */
    public function run(): void
    {
        $manager = User::where('email', 'manager@faency.id')->first() ?? User::firstOrFail();

        $sesiNama = 'Verifikasi Perhitungan Spreadsheet TOPSIS (3 Pemasok)';
        SesiKeputusan::where('nama', $sesiNama)->delete();

        $sesi = SesiKeputusan::create([
            'nama' => $sesiNama,
            'deskripsi' => 'Data awal sesuai spreadsheet verifikasi manual (Bobot: Harga 30%, Kualitas 35%, Waktu Pengiriman 20%, Dukungan Teknis 15%).',
            'status' => 'aktif',
            'users_id' => $manager->id,
        ]);

        // Gunakan C1 & C2 dari master kriteria, plus C7 & C8 khusus sesi ini
        $c1 = Kriteria::where('kode', 'C1')->firstOrFail();
        $c2 = Kriteria::where('kode', 'C2')->firstOrFail();

        $c7 = Kriteria::updateOrCreate(
            ['kode' => 'C7'],
            [
                'nama' => 'Waktu Pengiriman',
                'deskripsi' => 'Lama waktu pengiriman barang (Cost — semakin cepat/rendah semakin baik)',
                'enum' => 'cost',
                'jenis_input' => 'kuantitatif',
                'satuan' => 'hari',
                'bobot_default' => null,
                'is_master' => false,
            ]
        );

        $c8 = Kriteria::updateOrCreate(
            ['kode' => 'C8'],
            [
                'nama' => 'Dukungan Teknis',
                'deskripsi' => 'Skor dukungan teknis & layanan pemasok (Benefit — semakin tinggi semakin baik)',
                'enum' => 'benefit',
                'jenis_input' => 'kuantitatif',
                'satuan' => null,
                'bobot_default' => null,
                'is_master' => false,
            ]
        );

        // Bobot skala 1..10: 6 + 7 + 4 + 3 = 20 -> proporsi 0.30, 0.35, 0.20, 0.15
        $kriteriaConfigs = [
            ['kode' => 'C1', 'kriteria' => $c1, 'tipe' => 'cost',    'bobot' => 6],
            ['kode' => 'C2', 'kriteria' => $c2, 'tipe' => 'benefit', 'bobot' => 7],
            ['kode' => 'C7', 'kriteria' => $c7, 'tipe' => 'cost',    'bobot' => 4],
            ['kode' => 'C8', 'kriteria' => $c8, 'tipe' => 'benefit', 'bobot' => 3],
        ];

        $sesiKriterias = [];
        $weightsForCalc = [];

        foreach ($kriteriaConfigs as $cfg) {
            $sk = SesiKriteria::create([
                'bobot' => $cfg['bobot'],
                'tipe' => $cfg['tipe'],
                'digunakan' => true,
                'jenis_input' => 'kuantitatif',
                'opsi_kualitatif' => null,
                'sesi_keputusans_id' => $sesi->id,
                'kriterias_id' => $cfg['kriteria']->id,
            ]);

            $sesiKriterias[$cfg['kode']] = $sk;
            $weightsForCalc[$sk->id] = $cfg['bobot'];
        }

        $supplierRows = [
            ['kode' => 'A1', 'C1' => 500, 'C2' => 85, 'C7' => 7, 'C8' => 4],
            ['kode' => 'A2', 'C1' => 450, 'C2' => 90, 'C7' => 5, 'C8' => 5],
            ['kode' => 'A3', 'C1' => 550, 'C2' => 80, 'C7' => 6, 'C8' => 3],
        ];

        $selectedAltIds = [];
        $now = now();
        $penilaianRows = [];

        foreach ($supplierRows as $row) {
            $alternatif = Alternatif::where('kode', $row['kode'])->firstOrFail();

            $sa = SesiAlternatif::create([
                'sesi_keputusans_id' => $sesi->id,
                'alternatifs_id' => $alternatif->id,
                'digunakan' => true,
            ]);
            $selectedAltIds[] = $sa->id;

            foreach (['C1', 'C2', 'C7', 'C8'] as $kCode) {
                $penilaianRows[] = [
                    'nilai' => $row[$kCode],
                    'nilai_teks' => null,
                    'sesi_kriterias_id' => $sesiKriterias[$kCode]->id,
                    'sesi_alternatif_id' => $sa->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        Penilaian::insert($penilaianRows);

        app(TopsisService::class)->calculate($sesi, $manager->id, $weightsForCalc, $selectedAltIds);
    }
}
