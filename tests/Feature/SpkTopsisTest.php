<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\DetailPerhitungan;
use App\Models\HasilPerhitungan;
use App\Models\IdealPerhitungan;
use App\Models\Kriteria;
use App\Models\RiwayatPerhitungan;
use App\Models\SesiKeputusan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpkTopsisTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_runs_with_quantitative_and_qualitative_scores_and_no_master_weights(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('kriterias', 6);
        $this->assertDatabaseCount('alternatifs', 21);
        $this->assertDatabaseCount('sesi_keputusans', 1);
        $this->assertDatabaseCount('riwayat_perhitungans', 1);
        $this->assertDatabaseCount('hasil_perhitungans', 21);
        $this->assertDatabaseCount('ideal_perhitungans', 6);
        $this->assertDatabaseCount('detail_perhitungans', 21 * 6);

        // Master criteria should have no default weights
        $this->assertSame(0, Kriteria::whereNotNull('bobot_default')->count());

        $riwayat = RiwayatPerhitungan::firstOrFail();
        $top = HasilPerhitungan::where('riwayat_perhitungans_id', $riwayat->id)
            ->where('ranking', 1)
            ->with('sesiAlternatif.alternatif')
            ->firstOrFail();

        $this->assertSame('CT Icon', $top->sesiAlternatif->alternatif->nama);
    }

    public function test_decision_maker_can_select_subset_of_criteria_and_custom_qualitative_labels_with_1_to_10_weights(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::firstOrFail());

        $sesi = SesiKeputusan::with(['sesiKriterias.kriteria', 'sesiAlternatifs.alternatif'])->firstOrFail();

        // Pick ONLY 3 out of 6 criteria (e.g., C1 Harga [quant], C2 Kualitas [qual], C4 Stok [qual])
        $chosenSk = $sesi->sesiKriterias->filter(fn ($sk) => in_array($sk->kriteria->kode, ['C1', 'C2', 'C4'], true))->values();
        $chosenSa = $sesi->sesiAlternatifs->take(5)->values();

        $nilaiNum = [];
        $nilaiTeks = [];
        foreach ($chosenSa as $idx => $sa) {
            foreach ($chosenSk as $sk) {
                if ($sk->jenis_input === 'kuantitatif') {
                    $nilaiNum[$sa->id][$sk->id] = $idx === 0 ? 35000 : 75000;
                } else {
                    // Introduce a brand-new qualitative label never predefined before!
                    $nilaiTeks[$sa->id][$sk->id] = $idx === 0 ? 'Super Istimewa' : 'Standar Pasar';
                }
            }
        }

        $bobotHitung = [];
        $konversiKualitatif = [];
        foreach ($chosenSk as $sk) {
            $bobotHitung[$sk->id] = 8; // Scale 1..10
            if ($sk->jenis_input === 'kualitatif') {
                $konversiKualitatif[$sk->id] = [
                    ['label' => 'Super Istimewa', 'nilai' => 5],
                    ['label' => 'Standar Pasar', 'nilai' => 2],
                ];
            }
        }

        $response = $this->put(route('sesi-keputusans.penilaians.update', $sesi), [
            'after_save' => 'hitung',
            'selected_kriterias' => $chosenSk->pluck('id')->all(),
            'selected_alternatifs' => $chosenSa->pluck('id')->all(),
            'nilai' => $nilaiNum,
            'nilai_teks' => $nilaiTeks,
            'bobot_hitung' => $bobotHitung,
            'konversi_kualitatif' => $konversiKualitatif,
        ]);

        $latestRiwayat = RiwayatPerhitungan::latest('id')->firstOrFail();
        $response->assertRedirect(route('riwayat-perhitungans.show', $latestRiwayat));

        // Verify ONLY 3 criteria & 5 suppliers were evaluated in this calculation snapshot!
        $this->assertSame(3, IdealPerhitungan::where('riwayat_perhitungans_id', $latestRiwayat->id)->count());
        $this->assertSame(5, HasilPerhitungan::where('riwayat_perhitungans_id', $latestRiwayat->id)->count());
        $this->assertSame(5 * 3, DetailPerhitungan::where('riwayat_perhitungans_id', $latestRiwayat->id)->count());

        $top = HasilPerhitungan::where('riwayat_perhitungans_id', $latestRiwayat->id)
            ->where('ranking', 1)
            ->firstOrFail();
        $this->assertSame($chosenSa->first()->id, $top->sesi_alternatif_id);
        $this->assertEquals(1.0, round($top->nilai_preferensi, 4));
    }

    public function test_master_kriteria_can_be_created_without_weight(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::firstOrFail());

        $this->post(route('kriterias.store'), [
            'kode' => 'C7',
            'nama' => 'Kemudahan Retur',
            'deskripsi' => 'Fleksibilitas penukaran barang cacat',
            'enum' => 'benefit',
            'jenis_input' => 'kualitatif',
        ])->assertRedirect(route('kriterias.index'));

        $c7 = Kriteria::where('kode', 'C7')->firstOrFail();
        $this->assertNull($c7->bobot_default);
        $this->assertSame('kualitatif', $c7->jenis_input);
    }
}
