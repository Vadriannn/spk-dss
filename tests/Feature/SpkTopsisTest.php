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

        $this->assertSame(6, Kriteria::master()->count());
        $this->assertSame(23, Alternatif::master()->count());
        $this->assertDatabaseCount('sesi_keputusans', 3);
        $this->assertDatabaseCount('riwayat_perhitungans', 3);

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
            'kode' => 'C9',
            'nama' => 'Kemudahan Retur',
            'deskripsi' => 'Fleksibilitas penukaran barang cacat',
            'enum' => 'benefit',
            'jenis_input' => 'kualitatif',
        ])->assertRedirect(route('kriterias.index'));

        $c9 = Kriteria::where('kode', 'C9')->firstOrFail();
        $this->assertNull($c9->bobot_default);
        $this->assertSame('kualitatif', $c9->jenis_input);
        $this->assertTrue($c9->is_master);
    }

    public function test_session_can_add_new_kriteria_only_for_session_without_entering_master_list(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::firstOrFail());

        $sesi = SesiKeputusan::firstOrFail();

        $this->post(route('sesi-keputusans.kriterias.add-new', $sesi), [
            'kode' => 'C9',
            'nama' => 'Ongkos Kirim',
            'deskripsi' => 'Khusus evaluasi sesi ini',
            'enum' => 'cost',
            'jenis_input' => 'kuantitatif',
            'satuan' => 'Rp',
            'simpan_ke_master' => '0',
        ])->assertRedirect(route('sesi-keputusans.show', ['sesiKeputusan' => $sesi, 'tab' => 'kriteria']));

        $c9 = Kriteria::where('kode', 'C9')->firstOrFail();
        $this->assertFalse($c9->is_master);
        $this->assertTrue($sesi->sesiKriterias()->where('kriterias_id', $c9->id)->exists());

        // Must NOT appear in Master Kriteria page outside the session
        $this->get(route('kriterias.index'))
            ->assertOk()
            ->assertViewHas('kriterias', fn ($kriterias) => ! $kriterias->contains('kode', 'C9'));

        // Removing session-only kriteria cleans up the non-master Kriteria row
        $sk = $sesi->sesiKriterias()->where('kriterias_id', $c9->id)->firstOrFail();
        $this->delete(route('sesi-keputusans.kriterias.remove', [$sesi, $sk]))
            ->assertRedirect(route('sesi-keputusans.show', ['sesiKeputusan' => $sesi, 'tab' => 'kriteria']));

        $this->assertDatabaseMissing('kriterias', ['id' => $c9->id]);
    }

    public function test_session_can_add_new_kriteria_and_also_save_to_master_list(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::firstOrFail());

        $sesi = SesiKeputusan::firstOrFail();

        $this->post(route('sesi-keputusans.kriterias.add-new', $sesi), [
            'nama' => 'Kecepatan Pengiriman',
            'deskripsi' => 'Estimasi lama pengiriman barang',
            'enum' => 'cost',
            'jenis_input' => 'kuantitatif',
            'satuan' => 'hari',
            'simpan_ke_master' => '1',
        ])->assertRedirect(route('sesi-keputusans.show', ['sesiKeputusan' => $sesi, 'tab' => 'kriteria']));

        $c9 = Kriteria::where('kode', 'C9')->firstOrFail();
        $this->assertTrue($c9->is_master);
        $this->assertTrue($sesi->sesiKriterias()->where('kriterias_id', $c9->id)->exists());

        // Saving draft scores flashes notice & timestamp
        $this->put(route('sesi-keputusans.penilaians.update', $sesi), [
            'after_save' => 'stay',
        ])->assertSessionHas('success')->assertSessionHas('draft_saved_at');

        // Must appear in Master Kriteria page outside the session
        $this->get(route('kriterias.index'))
            ->assertOk()
            ->assertSee('Kecepatan Pengiriman');
    }

    public function test_session_can_add_new_supplier_only_for_session_or_to_master_without_default_one_score(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::firstOrFail());

        $sesi = SesiKeputusan::firstOrFail();

        $this->post(route('sesi-keputusans.alternatifs.add-new', $sesi), [
            'kode' => 'A99',
            'nama' => 'Supplier Simulasi Sesi',
            'deskripsi' => 'Kandidat sementara',
            'simpan_ke_master' => '0',
        ])->assertRedirect(route('sesi-keputusans.show', $sesi));

        $alt = Alternatif::where('kode', 'A99')->firstOrFail();
        $this->assertFalse($alt->is_master);

        $sa = $sesi->sesiAlternatifs()->where('alternatifs_id', $alt->id)->firstOrFail();
        // Quantitative scores should initialize to null (not 1!) when omitted
        $this->assertTrue($sa->penilaians()->whereNotNull('nilai')->doesntExist());

        // Must NOT appear in Master Alternatif page
        $this->get(route('alternatifs.index'))
            ->assertOk()
            ->assertViewHas('alternatifs', fn ($alternatifs) => ! $alternatifs->getCollection()->contains('kode', 'A99'));

        // Removing session-only supplier cleans up orphan Alternatif row
        $this->delete(route('sesi-keputusans.alternatifs.remove', [$sesi, $sa]))
            ->assertRedirect(route('sesi-keputusans.show', $sesi));

        $this->assertDatabaseMissing('alternatifs', ['id' => $alt->id]);
    }

    public function test_calculation_requires_at_least_two_suppliers_keeps_session_active_and_supports_scenario_comparison(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::firstOrFail());

        $sesi = SesiKeputusan::with(['sesiKriterias', 'sesiAlternatifs'])->firstOrFail();
        $sk = $sesi->sesiKriterias->firstWhere('jenis_input', 'kuantitatif');
        $twoSuppliers = $sesi->sesiAlternatifs->take(2)->values();

        // Trying to calculate with only 1 supplier must fail validation
        $this->put(route('sesi-keputusans.penilaians.update', $sesi), [
            'after_save' => 'hitung',
            'selected_kriterias' => [$sk->id],
            'selected_alternatifs' => [$twoSuppliers[0]->id],
            'bobot_hitung' => [$sk->id => 5],
        ])->assertSessionHasErrors('selected_alternatifs');

        // Run a second calculation on the same session (first one came from DatabaseSeeder)
        $this->put(route('sesi-keputusans.penilaians.update', $sesi), [
            'after_save' => 'hitung',
            'selected_kriterias' => [$sk->id],
            'selected_alternatifs' => $twoSuppliers->pluck('id')->all(),
            'bobot_hitung' => [$sk->id => 9],
        ])->assertRedirect();

        // Session stays 'aktif' until explicitly finalized
        $this->assertSame('aktif', $sesi->fresh()->status);

        $this->patch(route('sesi-keputusans.toggle-status', $sesi))->assertRedirect();
        $this->assertSame('selesai', $sesi->fresh()->status);

        // Multi-run comparison view renders cleanly for this session
        $this->get(route('riwayat-perhitungans.compare', ['sesi_id' => $sesi->id]))
            ->assertOk()
            ->assertSee('Analisis Sensitivitas');
    }

    public function test_staff_can_create_session_and_input_scores_but_cannot_calculate_or_view_final_results(): void
    {
        $this->seed(DatabaseSeeder::class);

        $staff = User::where('email', 'staff@faency.id')->firstOrFail();
        $manager = User::where('email', 'manager@faency.id')->firstOrFail();
        $riwayat = RiwayatPerhitungan::firstOrFail();

        // Verify 1 Role -> Many Users & 1 User -> 1 Role relationship
        $this->assertSame('staff', $staff->role->kode);
        $this->assertSame('manager', $manager->role->kode);
        $this->assertTrue($staff->role->users->contains('id', $staff->id));

        $this->actingAs($staff);

        // Staff sees operational dashboard without final ranking table
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Operasional Penilaian')
            ->assertDontSee('Peringkat Supplier Terbaik');

        // Staff CAN create a new assessment session
        $kriterias = Kriteria::master()->take(2)->pluck('id')->all();
        $alternatifs = Alternatif::master()->take(2)->pluck('id')->all();

        $this->post(route('sesi-keputusans.store'), [
            'nama' => 'Sesi Input Staff Pembelian',
            'kriteria_ids' => $kriterias,
            'alternatif_ids' => $alternatifs,
        ])->assertRedirect();

        $newSesi = SesiKeputusan::where('nama', 'Sesi Input Staff Pembelian')->firstOrFail();

        // Staff CAN save score inputs
        $nilai = [];
        $nilaiTeks = [];
        foreach ($newSesi->sesiAlternatifs as $idx => $sa) {
            foreach ($newSesi->sesiKriterias as $sk) {
                if ($sk->jenis_input === 'kuantitatif') {
                    $nilai[$sa->id][$sk->id] = ($idx + 1) * 45000;
                } else {
                    $nilaiTeks[$sa->id][$sk->id] = $idx === 0 ? 'Grade A' : 'Grade B';
                }
            }
        }

        $this->put(route('sesi-keputusans.penilaians.update', $newSesi), [
            'after_save' => 'stay',
            'nilai' => $nilai,
            'nilai_teks' => $nilaiTeks,
        ])->assertRedirect(route('sesi-keputusans.show', $newSesi));

        // Staff CANNOT run calculation or view any final results / user management
        $this->put(route('sesi-keputusans.penilaians.update', $newSesi), [
            'after_save' => 'hitung',
        ])->assertForbidden();

        $this->post(route('sesi-keputusans.hitung', $newSesi))->assertForbidden();
        $this->get(route('riwayat-perhitungans.index'))->assertForbidden();
        $this->get(route('riwayat-perhitungans.show', $riwayat))->assertForbidden();
        $this->get(route('riwayat-perhitungans.compare', ['sesi_id' => $riwayat->sesi_keputusans_id]))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();

        // Manager CAN access results and user management
        $this->actingAs($manager);
        $this->get(route('riwayat-perhitungans.show', $riwayat))->assertOk();
        $this->get(route('users.index'))->assertOk();
    }

    public function test_user_can_login_using_nama_or_email(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Login using nama (case-insensitive)
        $this->post(route('login.submit'), [
            'login' => 'staff',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertSame('staff@faency.id', auth()->user()->email);

        $this->post(route('logout'));

        // Login using email still works too
        $this->post(route('login.submit'), [
            'login' => 'manager@faency.id',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('manager@faency.id', auth()->user()->email);
    }

    public function test_spreadsheet_seeder_matches_excel_topsis_stages_and_values(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::where('email', 'manager@faency.id')->firstOrFail();
        $sesi = SesiKeputusan::where('nama', 'Verifikasi Perhitungan Spreadsheet TOPSIS (3 Pemasok)')->firstOrFail();
        $riwayat = $sesi->riwayatPerhitungans()->latest('id')->firstOrFail();

        $results = HasilPerhitungan::where('riwayat_perhitungans_id', $riwayat->id)
            ->with('sesiAlternatif.alternatif')
            ->orderBy('ranking')
            ->get()
            ->keyBy(fn ($h) => $h->sesiAlternatif->alternatif->kode);

        // Ranking & Preference values matching Excel exactly (A1, A2, A3)
        $this->assertSame(1, $results['A2']->ranking);
        $this->assertEqualsWithDelta(1.000000, $results['A2']->nilai_preferensi, 0.000001);
        $this->assertEqualsWithDelta(0.000000, $results['A2']->jarak_positif, 0.000001);

        $this->assertSame(2, $results['A1']->ranking);
        $this->assertEqualsWithDelta(0.381150, $results['A1']->nilai_preferensi, 0.000001);
        $this->assertEqualsWithDelta(0.048410, $results['A1']->jarak_positif, 0.000001);

        $this->assertSame(3, $results['A3']->ranking);
        $this->assertEqualsWithDelta(0.233475, $results['A3']->nilai_preferensi, 0.000001);
        $this->assertEqualsWithDelta(0.062606, $results['A3']->jarak_positif, 0.000001);

        // Report page renders all Excel-aligned stages (Tahap 0..6) and intermediate values
        $this->actingAs($manager)
            ->get(route('riwayat-perhitungans.show', $riwayat))
            ->assertOk()
            ->assertSee('Tahap 0')
            ->assertSee('Tahap 1')
            ->assertSee('Tahap 2')
            ->assertSee('Tahap 3')
            ->assertSee('Tahap 4')
            ->assertSee('Tahap 5')
            ->assertSee('Tahap 6')
            ->assertSee('755.000')
            ->assertSee('868.907')
            ->assertSee('0.002344')
            ->assertSee('0.048410')
            ->assertSee('0.381150');
    }
}
