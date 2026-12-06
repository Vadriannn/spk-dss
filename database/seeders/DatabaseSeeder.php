<?php

namespace Database\Seeders;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\Penilaian;
use App\Models\Role;
use App\Models\SesiAlternatif;
use App\Models\SesiKeputusan;
use App\Models\SesiKriteria;
use App\Models\User;
use App\Services\TopsisService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $managerRole = Role::managerRole();
        $staffRole = Role::staffRole();

        $admin = User::updateOrCreate(
            ['email' => 'manager@faency.id'],
            [
                'nama' => 'Manager Faency.id',
                'roles_id' => $managerRole->id,
                'password' => Hash::make('password'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@faency.id'],
            [
                'nama' => 'Staff',
                'roles_id' => $staffRole->id,
                'password' => Hash::make('password'),
            ]
        );

        // Master Kriteria TANPA bobot_default & TANPA patokan skala kualitatif mati
        $kriteriaData = [
            [
                'kode' => 'C1',
                'nama' => 'Harga Rata-rata',
                'deskripsi' => 'Rata-rata harga beli pakaian per pcs dari pemasok',
                'enum' => 'cost',
                'jenis_input' => 'kuantitatif',
                'satuan' => 'Rp',
                'bobot_default' => null,
            ],
            [
                'kode' => 'C2',
                'nama' => 'Kualitas Produk',
                'deskripsi' => 'Kondisi fisik, kerapian, dan kualitas bahan pakaian',
                'enum' => 'benefit',
                'jenis_input' => 'kualitatif',
                'satuan' => null,
                'bobot_default' => null,
            ],
            [
                'kode' => 'C3',
                'nama' => 'Jumlah Barang Terjual',
                'deskripsi' => 'Rata-rata volume penjualan produk pemasok per bulan',
                'enum' => 'benefit',
                'jenis_input' => 'kuantitatif',
                'satuan' => 'pcs/bln',
                'bobot_default' => null,
            ],
            [
                'kode' => 'C4',
                'nama' => 'Ketersediaan Stok',
                'deskripsi' => 'Kestabilan dan kapasitas ketersediaan stok barang di gudang',
                'enum' => 'benefit',
                'jenis_input' => 'kualitatif',
                'satuan' => null,
                'bobot_default' => null,
            ],
            [
                'kode' => 'C5',
                'nama' => 'Layanan Pemasok',
                'deskripsi' => 'Kecepatan respons komunikasi, pengiriman, dan penanganan komplain',
                'enum' => 'benefit',
                'jenis_input' => 'kualitatif',
                'satuan' => null,
                'bobot_default' => null,
            ],
            [
                'kode' => 'C6',
                'nama' => 'Reputasi Toko',
                'deskripsi' => 'Tingkat kepercayaan dan ulasan riwayat transaksi toko',
                'enum' => 'benefit',
                'jenis_input' => 'kualitatif',
                'satuan' => null,
                'bobot_default' => null,
            ],
        ];

        $kriterias = [];
        foreach ($kriteriaData as $row) {
            $kriterias[$row['kode']] = Kriteria::updateOrCreate(['kode' => $row['kode']], $row);
        }

        // Data kandidat supplier: gabungan Kuantitatif (C1 Rupiah, C3 pcs) & Kualitatif (C2, C4, C5, C6)
        $alternatifData = [
            ['kode' => 'A1',  'nama' => 'CT Icon',                 'c1' => 55000, 'c2' => 'Grade A', 'c3' => 260, 'c4' => 'Tinggi', 'c5' => 'Baik',   'c6' => 'Sangat Baik'],
            ['kode' => 'A2',  'nama' => 'Raja',                    'c1' => 58000, 'c2' => 'Grade A', 'c3' => 240, 'c4' => 'Sedang', 'c5' => 'Cukup',  'c6' => 'Sangat Baik'],
            ['kode' => 'A3',  'nama' => 'Kanaya Collection',       'c1' => 56000, 'c2' => 'Grade B', 'c3' => 250, 'c4' => 'Tinggi', 'c5' => 'Cukup',  'c6' => 'Sangat Baik'],
            ['kode' => 'A4',  'nama' => 'Boneh Store',             'c1' => 38000, 'c2' => 'Grade B', 'c3' => 220, 'c4' => 'Tinggi', 'c5' => 'Cukup',  'c6' => 'Kurang'],
            ['kode' => 'A5',  'nama' => 'Kinan Collection',        'c1' => 60000, 'c2' => 'Grade A', 'c3' => 165, 'c4' => 'Tinggi', 'c5' => 'Baik',   'c6' => 'Kurang'],
            ['kode' => 'A6',  'nama' => 'Karambia',                'c1' => 62000, 'c2' => 'Grade A', 'c3' => 230, 'c4' => 'Tinggi', 'c5' => 'Cukup',  'c6' => 'Kurang'],
            ['kode' => 'A7',  'nama' => 'Indah Collection',        'c1' => 40000, 'c2' => 'Grade B', 'c3' => 215, 'c4' => 'Rendah', 'c5' => 'Kurang', 'c6' => 'Sangat Baik'],
            ['kode' => 'A8',  'nama' => 'Rahma Collection',        'c1' => 63000, 'c2' => 'Grade A', 'c3' => 225, 'c4' => 'Rendah', 'c5' => 'Kurang', 'c6' => 'Sangat Baik'],
            ['kode' => 'A9',  'nama' => 'Fava Blues Collection',   'c1' => 39000, 'c2' => 'Grade B', 'c3' => 85,  'c4' => 'Rendah', 'c5' => 'Kurang', 'c6' => 'Sangat Baik'],
            ['kode' => 'A10', 'nama' => 'Shevin.collection',       'c1' => 42000, 'c2' => 'Grade A', 'c3' => 90,  'c4' => 'Rendah', 'c5' => 'Kurang', 'c6' => 'Kurang'],
            ['kode' => 'A11', 'nama' => 'Ria Almira Collection',   'c1' => 64000, 'c2' => 'Grade A', 'c3' => 210, 'c4' => 'Tinggi', 'c5' => 'Kurang', 'c6' => 'Kurang'],
            ['kode' => 'A12', 'nama' => 'Bursa Collection',        'c1' => 65000, 'c2' => 'Grade B', 'c3' => 150, 'c4' => 'Tinggi', 'c5' => 'Kurang', 'c6' => 'Sangat Baik'],
            ['kode' => 'A13', 'nama' => 'Toko Rasa Icha Pakaian',  'c1' => 62000, 'c2' => 'Grade B', 'c3' => 210, 'c4' => 'Rendah', 'c5' => 'Kurang', 'c6' => 'Sangat Baik'],
            ['kode' => 'A14', 'nama' => 'Toko Zona Rodi',          'c1' => 66000, 'c2' => 'Grade B', 'c3' => 205, 'c4' => 'Tinggi', 'c5' => 'Kurang', 'c6' => 'Kurang'],
            ['kode' => 'A15', 'nama' => 'Ardam Thrifting',         'c1' => 88000, 'c2' => 'Grade B', 'c3' => 230, 'c4' => 'Tinggi', 'c5' => 'Kurang', 'c6' => 'Sangat Baik'],
            ['kode' => 'A16', 'nama' => 'Syukuri Rempita, Beji',   'c1' => 68000, 'c2' => 'Grade C', 'c3' => 215, 'c4' => 'Tinggi', 'c5' => 'Cukup',  'c6' => 'Cukup'],
            ['kode' => 'A17', 'nama' => 'Riko Pasar Senen',        'c1' => 92000, 'c2' => 'Grade C', 'c3' => 240, 'c4' => 'Tinggi', 'c5' => 'Baik',   'c6' => 'Sangat Baik'],
            ['kode' => 'A18', 'nama' => 'Thrift IrwanMonza',       'c1' => 67000, 'c2' => 'Grade B', 'c3' => 195, 'c4' => 'Rendah', 'c5' => 'Kurang', 'c6' => 'Kurang'],
            ['kode' => 'A19', 'nama' => 'Cassanovathrift',         'c1' => 90000, 'c2' => 'Grade B', 'c3' => 210, 'c4' => 'Sedang', 'c5' => 'Kurang', 'c6' => 'Cukup'],
            ['kode' => 'A20', 'nama' => 'BN Second Brand',         'c1' => 94000, 'c2' => 'Grade C', 'c3' => 205, 'c4' => 'Tinggi', 'c5' => 'Kurang', 'c6' => 'Cukup'],
            ['kode' => 'A21', 'nama' => 'Rtr_riterisecond',        'c1' => 95000, 'c2' => 'Grade B', 'c3' => 190, 'c4' => 'Sedang', 'c5' => 'Kurang', 'c6' => 'Kurang'],
        ];

        $sesi = SesiKeputusan::create([
            'nama' => 'Evaluasi Pemasok Pakaian Thrift Faency.id',
            'deskripsi' => 'Penilaian kandidat pemasok menggunakan kombinasi data kuantitatif (Harga, Barang Terjual) dan kategori kualitatif dinamis.',
            'status' => 'aktif',
            'users_id' => $admin->id,
        ]);

        // Konversi kualitatif dinamis tingkat sesi (dapat diubah bebas saat menghitung)
        $sessionQualConfigs = [
            'C2' => [
                ['label' => 'Grade A', 'nilai' => 3],
                ['label' => 'Grade B', 'nilai' => 2],
                ['label' => 'Grade C', 'nilai' => 1],
            ],
            'C4' => [
                ['label' => 'Tinggi', 'nilai' => 3],
                ['label' => 'Sedang', 'nilai' => 2],
                ['label' => 'Rendah', 'nilai' => 1],
            ],
            'C5' => [
                ['label' => 'Baik', 'nilai' => 3],
                ['label' => 'Cukup', 'nilai' => 2],
                ['label' => 'Kurang', 'nilai' => 1],
            ],
            'C6' => [
                ['label' => 'Sangat Baik', 'nilai' => 3],
                ['label' => 'Cukup', 'nilai' => 2],
                ['label' => 'Kurang', 'nilai' => 1],
            ],
        ];

        // Bobot skala 1..10 yang dimasukkan saat perhitungan
        $calculationWeightsByCode = [
            'C1' => 9,
            'C2' => 9,
            'C3' => 4,
            'C4' => 7,
            'C5' => 4,
            'C6' => 7,
        ];

        $sesiKriterias = [];
        $weightsForCalc = [];
        foreach ($kriterias as $kode => $kriteria) {
            $sk = SesiKriteria::create([
                'bobot' => $calculationWeightsByCode[$kode],
                'tipe' => $kriteria->enum,
                'digunakan' => true,
                'jenis_input' => $kriteria->jenis_input,
                'opsi_kualitatif' => $sessionQualConfigs[$kode] ?? null,
                'sesi_keputusans_id' => $sesi->id,
                'kriterias_id' => $kriteria->id,
            ]);
            $sesiKriterias[$kode] = $sk;
            $weightsForCalc[$sk->id] = $calculationWeightsByCode[$kode];
        }

        foreach ($alternatifData as $item) {
            $alternatif = Alternatif::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'nama' => $item['nama'],
                    'deskripsi' => 'Pemasok pakaian thrift (' . $item['kode'] . ' - ' . $item['nama'] . ')',
                ]
            );

            $sa = SesiAlternatif::create([
                'sesi_keputusans_id' => $sesi->id,
                'alternatifs_id' => $alternatif->id,
                'digunakan' => true,
            ]);

            // C1 & C3 Kuantitatif
            Penilaian::create([
                'nilai' => $item['c1'],
                'nilai_teks' => null,
                'sesi_kriterias_id' => $sesiKriterias['C1']->id,
                'sesi_alternatif_id' => $sa->id,
            ]);
            Penilaian::create([
                'nilai' => $item['c3'],
                'nilai_teks' => null,
                'sesi_kriterias_id' => $sesiKriterias['C3']->id,
                'sesi_alternatif_id' => $sa->id,
            ]);

            // C2, C4, C5, C6 Kualitatif
            foreach (['C2' => 'c2', 'C4' => 'c4', 'C5' => 'c5', 'C6' => 'c6'] as $cCode => $field) {
                $sk = $sesiKriterias[$cCode];
                $label = $item[$field];
                $opsiMap = $sk->opsiMap();
                Penilaian::create([
                    'nilai' => $opsiMap[mb_strtolower($label)] ?? null,
                    'nilai_teks' => $label,
                    'sesi_kriterias_id' => $sk->id,
                    'sesi_alternatif_id' => $sa->id,
                ]);
            }
        }

        app(TopsisService::class)->calculate($sesi, $admin->id, $weightsForCalc);

        // Jalankan juga seeder sesi perhitungan kedua & ketiga untuk uji verifikasi Excel
        $this->call([
            SimulasiVerifikasiTopsisSeeder::class,
            SpreadsheetTopsisSeeder::class,
        ]);
    }
}
