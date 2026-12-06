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

class SimulasiVerifikasiTopsisSeeder extends Seeder
{
    /**
     * Seeder sesi perhitungan baru (8 kandidat supplier x 5 kriteria aktif dari 6 kriteria)
     * untuk menguji keakuratan perhitungan TOPSIS aplikasi terhadap perhitungan manual / Excel.
     */
    public function run(): void
    {
        $admin = User::where('email', 'manager@faency.id')->first() ?? User::firstOrFail();

        // Pastikan 2 supplier tambahan untuk skenario seleksi kuartal baru tersedia
        $extraSuppliers = [
            [
                'kode' => 'A22',
                'nama' => 'Vintage Muda Jaya',
                'deskripsi' => 'Pemasok bal jaket & flanel pilihan area Bandung',
            ],
            [
                'kode' => 'A23',
                'nama' => 'Gudang Second Nusantara',
                'deskripsi' => 'Distributor pakaian thrift grosir partai sedang',
            ],
        ];

        foreach ($extraSuppliers as $sup) {
            Alternatif::updateOrCreate(['kode' => $sup['kode']], $sup);
        }

        // Hapus sesi uji sebelumnya jika pernah dijalankan ulang agar tidak duplikat
        SesiKeputusan::where('nama', 'Uji Verifikasi TOPSIS — Seleksi Kuartal Baru (8 Supplier)')->delete();

        $sesi = SesiKeputusan::create([
            'nama' => 'Uji Verifikasi TOPSIS — Seleksi Kuartal Baru (8 Supplier)',
            'deskripsi' => 'Sesi pengujian akurasi perhitungan TOPSIS (memilih 5 dari 6 kriteria, skala bobot 1-10, gabungan data kuantitatif & kualitatif dinamis) untuk dicocokkan dengan file Excel.',
            'status' => 'aktif',
            'users_id' => $admin->id,
        ]);

        $kriterias = Kriteria::orderBy('id')->get()->keyBy('kode');

        // Konversi kategori kualitatif khusus sesi ini (membuktikan skala kualitatif fleksibel/tidak dipatok di awal)
        $qualOptions = [
            'C2' => [
                ['label' => 'Grade A+', 'nilai' => 4],
                ['label' => 'Grade A',  'nilai' => 3],
                ['label' => 'Grade B',  'nilai' => 2],
                ['label' => 'Grade C',  'nilai' => 1],
            ],
            'C4' => [
                ['label' => 'Melimpah', 'nilai' => 3],
                ['label' => 'Cukup',    'nilai' => 2],
                ['label' => 'Terbatas', 'nilai' => 1],
            ],
            'C5' => [
                ['label' => 'Responsif', 'nilai' => 3],
                ['label' => 'Standar',   'nilai' => 2],
                ['label' => 'Lambat',    'nilai' => 1],
            ],
            'C6' => [
                ['label' => 'Terpercaya', 'nilai' => 3],
                ['label' => 'Standar',    'nilai' => 2],
                ['label' => 'Kurang',     'nilai' => 1],
            ],
        ];

        // Pada skenario ini Decision Maker memilih 5 kriteria aktif (C1, C2, C3, C4, C6) dan menonaktifkan C5
        $activeWeightsByCode = [
            'C1' => 8,  // Harga Rata-rata (Cost, Kuantitatif Rp)
            'C2' => 10, // Kualitas Produk (Benefit, Kualitatif)
            'C3' => 5,  // Jumlah Barang Terjual (Benefit, Kuantitatif pcs/bln)
            'C4' => 7,  // Ketersediaan Stok (Benefit, Kualitatif)
            'C6' => 6,  // Reputasi Toko (Benefit, Kualitatif)
        ];

        $sesiKriterias = [];
        $weightsForCalc = [];

        foreach (['C1', 'C2', 'C3', 'C4', 'C5', 'C6'] as $kode) {
            if (! isset($kriterias[$kode])) {
                continue;
            }
            $krit = $kriterias[$kode];
            $isUsed = isset($activeWeightsByCode[$kode]);

            $sk = SesiKriteria::create([
                'bobot' => $activeWeightsByCode[$kode] ?? 5,
                'tipe' => $krit->enum,
                'digunakan' => $isUsed,
                'jenis_input' => $krit->jenis_input,
                'opsi_kualitatif' => $qualOptions[$kode] ?? null,
                'sesi_keputusans_id' => $sesi->id,
                'kriterias_id' => $krit->id,
            ]);

            $sesiKriterias[$kode] = $sk;
            if ($isUsed) {
                $weightsForCalc[$sk->id] = $activeWeightsByCode[$kode];
            }
        }

        // 8 kandidat supplier yang dibandingkan pada sesi ini
        $candidateRows = [
            ['kode' => 'A22', 'c1' => 52000, 'c2' => 'Grade A+', 'c3' => 280, 'c4' => 'Melimpah', 'c5' => 'Responsif', 'c6' => 'Terpercaya'],
            ['kode' => 'A1',  'c1' => 55000, 'c2' => 'Grade A',  'c3' => 260, 'c4' => 'Melimpah', 'c5' => 'Responsif', 'c6' => 'Terpercaya'],
            ['kode' => 'A2',  'c1' => 58000, 'c2' => 'Grade A',  'c3' => 240, 'c4' => 'Cukup',    'c5' => 'Standar',   'c6' => 'Terpercaya'],
            ['kode' => 'A3',  'c1' => 48000, 'c2' => 'Grade B',  'c3' => 250, 'c4' => 'Melimpah', 'c5' => 'Standar',   'c6' => 'Standar'],
            ['kode' => 'A23', 'c1' => 45000, 'c2' => 'Grade A',  'c3' => 190, 'c4' => 'Cukup',    'c5' => 'Standar',   'c6' => 'Terpercaya'],
            ['kode' => 'A4',  'c1' => 39000, 'c2' => 'Grade B',  'c3' => 210, 'c4' => 'Cukup',    'c5' => 'Standar',   'c6' => 'Kurang'],
            ['kode' => 'A5',  'c1' => 64000, 'c2' => 'Grade A',  'c3' => 170, 'c4' => 'Melimpah', 'c5' => 'Responsif', 'c6' => 'Kurang'],
            ['kode' => 'A15', 'c1' => 86000, 'c2' => 'Grade C',  'c3' => 140, 'c4' => 'Terbatas', 'c5' => 'Lambat',    'c6' => 'Standar'],
        ];

        $selectedAltIds = [];

        foreach ($candidateRows as $row) {
            $alt = Alternatif::where('kode', $row['kode'])->firstOrFail();

            $sa = SesiAlternatif::create([
                'sesi_keputusans_id' => $sesi->id,
                'alternatifs_id' => $alt->id,
                'digunakan' => true,
            ]);
            $selectedAltIds[] = $sa->id;

            // Kuantitatif: C1 & C3
            Penilaian::create([
                'nilai' => $row['c1'],
                'nilai_teks' => null,
                'sesi_kriterias_id' => $sesiKriterias['C1']->id,
                'sesi_alternatif_id' => $sa->id,
            ]);
            Penilaian::create([
                'nilai' => $row['c3'],
                'nilai_teks' => null,
                'sesi_kriterias_id' => $sesiKriterias['C3']->id,
                'sesi_alternatif_id' => $sa->id,
            ]);

            // Kualitatif: C2, C4, C5, C6
            foreach (['C2' => 'c2', 'C4' => 'c4', 'C5' => 'c5', 'C6' => 'c6'] as $cCode => $field) {
                $sk = $sesiKriterias[$cCode];
                $label = $row[$field];
                $opsiMap = $sk->opsiMap();
                Penilaian::create([
                    'nilai' => $opsiMap[mb_strtolower($label)] ?? null,
                    'nilai_teks' => $label,
                    'sesi_kriterias_id' => $sk->id,
                    'sesi_alternatif_id' => $sa->id,
                ]);
            }
        }

        app(TopsisService::class)->calculate($sesi, $admin->id, $weightsForCalc, $selectedAltIds);
    }
}
