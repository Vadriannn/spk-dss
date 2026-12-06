<?php

namespace App\Http\Controllers;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\Penilaian;
use App\Models\SesiAlternatif;
use App\Models\SesiKeputusan;
use App\Models\SesiKriteria;
use App\Models\User;
use App\Services\TopsisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class SesiKeputusanController extends Controller
{
    public function index(): View
    {
        $isManager = Auth::user()?->isManager() ?? false;

        $query = SesiKeputusan::with(['user'])
            ->withCount(['sesiKriterias', 'sesiAlternatifs', 'riwayatPerhitungans'])
            ->latest('id');

        if ($isManager) {
            $query->with(['latestRiwayat.hasilPerhitungans' => fn ($q) => $q->orderBy('ranking')->with('sesiAlternatif.alternatif')]);
        }

        $sesis = $query->get();

        $kriterias = Kriteria::master()->orderBy('id')->get();
        $alternatifs = Alternatif::master()->orderBy('id')->get();

        return view('sesi_keputusans.index', compact('sesis', 'kriterias', 'alternatifs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
            'copy_from_sesi_id' => ['nullable', 'integer', 'exists:sesi_keputusans,id'],
            'kriteria_ids' => ['nullable', 'array'],
            'kriteria_ids.*' => ['integer', 'exists:kriterias,id'],
            'alternatif_ids' => ['nullable', 'array'],
            'alternatif_ids.*' => ['integer', 'exists:alternatifs,id'],
        ]);

        $userId = Auth::id() ?? User::first()?->id;
        if (! $userId) {
            $userId = User::create([
                'nama' => 'Admin Faency.id',
                'email' => 'admin@faency.id',
                'password' => bcrypt('password'),
            ])->id;
        }

        $sourceSesi = ! empty($data['copy_from_sesi_id'])
            ? SesiKeputusan::with(['sesiKriterias', 'sesiAlternatifs.penilaians'])->find($data['copy_from_sesi_id'])
            : null;

        $sesi = DB::transaction(function () use ($data, $userId, $sourceSesi): SesiKeputusan {
            $sesi = SesiKeputusan::create([
                'nama' => $data['nama'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'status' => 'aktif',
                'users_id' => $userId,
            ]);

            $kriterias = ! empty($data['kriteria_ids'])
                ? Kriteria::whereIn('id', $data['kriteria_ids'])->orderBy('id')->get()
                : Kriteria::master()->orderBy('id')->get();

            $sourceSkByKriteriaId = $sourceSesi
                ? $sourceSesi->sesiKriterias->keyBy('kriterias_id')
                : collect();

            $sesiKriteriasByKriteriaId = [];
            foreach ($kriterias as $kriteria) {
                $srcSk = $sourceSkByKriteriaId->get($kriteria->id);
                $jenisInput = $srcSk?->jenis_input ?? ($kriteria->jenis_input ?? 'kuantitatif');

                $sesiKriteriasByKriteriaId[$kriteria->id] = SesiKriteria::create([
                    'bobot' => $srcSk?->bobot ?? 5,
                    'tipe' => $srcSk?->tipe ?? $kriteria->enum,
                    'digunakan' => true,
                    'jenis_input' => $jenisInput,
                    'opsi_kualitatif' => $srcSk?->opsi_kualitatif ?? null,
                    'sesi_keputusans_id' => $sesi->id,
                    'kriterias_id' => $kriteria->id,
                ]);
            }

            $alternatifs = ! empty($data['alternatif_ids'])
                ? Alternatif::whereIn('id', $data['alternatif_ids'])->orderBy('id')->get()
                : Alternatif::master()->orderBy('id')->get();

            // Index source penilaians by [alternatifs_id][kriterias_id]
            $sourcePenilaianMap = [];
            if ($sourceSesi) {
                $srcKritIdBySkId = $sourceSesi->sesiKriterias->pluck('kriterias_id', 'id');
                foreach ($sourceSesi->sesiAlternatifs as $srcSa) {
                    foreach ($srcSa->penilaians as $srcP) {
                        $kId = $srcKritIdBySkId[$srcP->sesi_kriterias_id] ?? null;
                        if ($kId) {
                            $sourcePenilaianMap[$srcSa->alternatifs_id][$kId] = $srcP;
                        }
                    }
                }
            }

            $now = now();
            $penilaianRows = [];
            foreach ($alternatifs as $alternatif) {
                $sa = SesiAlternatif::create([
                    'sesi_keputusans_id' => $sesi->id,
                    'alternatifs_id' => $alternatif->id,
                    'digunakan' => true,
                ]);

                foreach ($sesiKriteriasByKriteriaId as $kritId => $sk) {
                    $srcP = $sourcePenilaianMap[$alternatif->id][$kritId] ?? null;

                    $penilaianRows[] = [
                        'nilai' => $srcP?->nilai,
                        'nilai_teks' => $srcP?->nilai_teks,
                        'sesi_kriterias_id' => $sk->id,
                        'sesi_alternatif_id' => $sa->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($penilaianRows !== []) {
                Penilaian::insert($penilaianRows);
            }

            return $sesi;
        });

        return redirect()->route('sesi-keputusans.show', $sesi)
            ->with('success', 'Sesi penilaian baru berhasil dibuat. Silakan isi skor supplier dan pilih kriteria yang ingin dihitung.');
    }

    public function show(SesiKeputusan $sesiKeputusan): View
    {
        $sesiKeputusan->load([
            'user',
            'sesiKriterias' => fn ($q) => $q->orderBy('id')->with('kriteria'),
            'sesiAlternatifs' => fn ($q) => $q->orderBy('id')->with('alternatif'),
            'riwayatPerhitungans' => fn ($q) => $q->latest('id')->with('user'),
        ]);

        $penilaians = Penilaian::query()
            ->whereIn('sesi_alternatif_id', $sesiKeputusan->sesiAlternatifs->pluck('id'))
            ->whereIn('sesi_kriterias_id', $sesiKeputusan->sesiKriterias->pluck('id'))
            ->get()
            ->keyBy(fn (Penilaian $p): string => "{$p->sesi_alternatif_id}_{$p->sesi_kriterias_id}");

        $existingKriteriaIds = $sesiKeputusan->sesiKriterias->pluck('kriterias_id');
        $availableKriterias = Kriteria::master()->whereNotIn('id', $existingKriteriaIds)->orderBy('id')->get();

        $existingAlternatifIds = $sesiKeputusan->sesiAlternatifs->pluck('alternatifs_id');
        $availableAlternatifs = Alternatif::master()->whereNotIn('id', $existingAlternatifIds)->orderBy('id')->get();

        $nextAltNum = Alternatif::count() + 1;
        while (Alternatif::where('kode', 'A' . $nextAltNum)->exists()) {
            $nextAltNum++;
        }
        $suggestedCode = 'A' . $nextAltNum;
        $suggestedKriteriaCode = Kriteria::generateNextCode('C');

        $isManager = Auth::user()?->isManager() ?? false;
        $latestRiwayat = $isManager ? $sesiKeputusan->riwayatPerhitungans->first() : null;
        if ($latestRiwayat) {
            $latestRiwayat->load([
                'hasilPerhitungans' => fn ($q) => $q->orderBy('ranking')->with('sesiAlternatif.alternatif'),
            ]);
        }

        return view('sesi_keputusans.show', compact(
            'sesiKeputusan',
            'penilaians',
            'availableKriterias',
            'availableAlternatifs',
            'suggestedCode',
            'suggestedKriteriaCode',
            'latestRiwayat'
        ));
    }

    public function update(Request $request, SesiKeputusan $sesiKeputusan): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['draft', 'aktif', 'selesai'])],
        ]);

        $sesiKeputusan->update($data);

        return redirect()->route('sesi-keputusans.show', $sesiKeputusan)
            ->with('success', 'Informasi sesi penilaian berhasil diperbarui.');
    }

    public function toggleStatus(SesiKeputusan $sesiKeputusan): RedirectResponse
    {
        $newStatus = $sesiKeputusan->status === 'selesai' ? 'aktif' : 'selesai';
        $sesiKeputusan->update(['status' => $newStatus]);

        $msg = $newStatus === 'selesai'
            ? 'Sesi penilaian ditandai sebagai Selesai (Keputusan Ditetapkan).'
            : 'Sesi penilaian dibuka kembali (Aktif) untuk simulasi evaluasi.';

        return redirect()->back()->with('success', $msg);
    }

    public function updateKriterias(Request $request, SesiKeputusan $sesiKeputusan): RedirectResponse
    {
        $data = $request->validate([
            'kriterias' => ['required', 'array'],
            'kriterias.*.tipe' => ['required', Rule::in(['benefit', 'cost'])],
            'kriterias.*.jenis_input' => ['required', Rule::in(['kuantitatif', 'kualitatif'])],
            'kriterias.*.bobot' => ['nullable', 'numeric', 'min:1', 'max:10'],
        ]);

        foreach ($data['kriterias'] as $sesiKriteriaId => $row) {
            $sk = SesiKriteria::where('id', $sesiKriteriaId)
                ->where('sesi_keputusans_id', $sesiKeputusan->id)
                ->first();

            if (! $sk) {
                continue;
            }

            $oldJenis = $sk->jenis_input;
            $newJenis = $row['jenis_input'];

            $updates = [
                'tipe' => $row['tipe'],
                'jenis_input' => $newJenis,
            ];
            if (isset($row['bobot'])) {
                $updates['bobot'] = (float) $row['bobot'];
            }
            $sk->update($updates);

            // Preserve already-typed numbers when switching kualitatif -> kuantitatif (or vice versa)
            if ($oldJenis !== $newJenis && $newJenis === 'kuantitatif') {
                foreach ($sk->penilaians as $p) {
                    if ($p->nilai_teks !== null && is_numeric(trim($p->nilai_teks)) && (float) $p->nilai_teks > 0) {
                        $p->update([
                            'nilai' => (float) $p->nilai_teks,
                            'nilai_teks' => null,
                        ]);
                    }
                }
            }
        }

        $targetTab = $request->input('after_save') === 'matriks' ? 'matriks' : 'kriteria';

        return redirect()->route('sesi-keputusans.show', ['sesiKeputusan' => $sesiKeputusan, 'tab' => $targetTab])
            ->with('success', 'Pengaturan kriteria pada sesi ini berhasil diperbarui.');
    }

    public function addKriteria(Request $request, SesiKeputusan $sesiKeputusan): RedirectResponse
    {
        $data = $request->validate([
            'kriterias_id' => ['required', 'integer', 'exists:kriterias,id'],
            'tipe' => ['nullable', Rule::in(['benefit', 'cost'])],
        ]);

        $kriteria = Kriteria::findOrFail($data['kriterias_id']);

        $exists = SesiKriteria::where('sesi_keputusans_id', $sesiKeputusan->id)
            ->where('kriterias_id', $kriteria->id)
            ->exists();

        if (! $exists) {
            $jenisInput = $kriteria->jenis_input ?? 'kuantitatif';
            $sk = SesiKriteria::create([
                'bobot' => 5,
                'tipe' => $data['tipe'] ?? $kriteria->enum,
                'digunakan' => true,
                'jenis_input' => $jenisInput,
                'opsi_kualitatif' => null,
                'sesi_keputusans_id' => $sesiKeputusan->id,
                'kriterias_id' => $kriteria->id,
            ]);

            $now = now();
            $rows = [];
            foreach ($sesiKeputusan->sesiAlternatifs as $sa) {
                $rows[] = [
                    'sesi_kriterias_id' => $sk->id,
                    'sesi_alternatif_id' => $sa->id,
                    'nilai' => null,
                    'nilai_teks' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if ($rows !== []) {
                Penilaian::insertOrIgnore($rows);
            }
        }

        return redirect()->route('sesi-keputusans.show', ['sesiKeputusan' => $sesiKeputusan, 'tab' => 'kriteria'])
            ->with('success', 'Kriteria ' . $kriteria->kode . ' berhasil ditambahkan ke sesi.');
    }

    public function addNewKriteria(Request $request, SesiKeputusan $sesiKeputusan): RedirectResponse
    {
        $simpanKeMaster = $request->boolean('simpan_ke_master');

        $rules = [
            'kode' => $simpanKeMaster
                ? ['nullable', 'string', 'max:45']
                : ['required', 'string', 'max:45', 'unique:kriterias,kode'],
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
            'enum' => ['required', Rule::in(['benefit', 'cost'])],
            'jenis_input' => ['required', Rule::in(['kuantitatif', 'kualitatif'])],
            'satuan' => ['nullable', 'string', 'max:30'],
            'simpan_ke_master' => ['nullable', 'boolean'],
        ];

        $data = $request->validate($rules);

        $jenisInput = $data['jenis_input'];
        $kode = $simpanKeMaster
            ? Kriteria::generateNextCode('C')
            : trim((string) $data['kode']);

        DB::transaction(function () use ($data, $sesiKeputusan, $jenisInput, $simpanKeMaster, $kode): void {
            $kriteria = Kriteria::create([
                'kode' => $kode,
                'nama' => $data['nama'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'enum' => $data['enum'],
                'jenis_input' => $jenisInput,
                'satuan' => $jenisInput === 'kuantitatif' ? ($data['satuan'] ?? null) : null,
                'bobot_default' => null,
                'is_master' => $simpanKeMaster,
            ]);

            $sk = SesiKriteria::create([
                'bobot' => 5,
                'tipe' => $data['enum'],
                'digunakan' => true,
                'jenis_input' => $jenisInput,
                'opsi_kualitatif' => null,
                'sesi_keputusans_id' => $sesiKeputusan->id,
                'kriterias_id' => $kriteria->id,
            ]);

            $now = now();
            $rows = [];
            foreach ($sesiKeputusan->sesiAlternatifs as $sa) {
                $rows[] = [
                    'sesi_kriterias_id' => $sk->id,
                    'sesi_alternatif_id' => $sa->id,
                    'nilai' => null,
                    'nilai_teks' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if ($rows !== []) {
                Penilaian::insertOrIgnore($rows);
            }
        });

        $tujuan = $simpanKeMaster
            ? 'dan disimpan ke Daftar Kriteria (Master).'
            : '(khusus untuk sesi ini saja).';

        return redirect()->route('sesi-keputusans.show', ['sesiKeputusan' => $sesiKeputusan, 'tab' => 'kriteria'])
            ->with('success', 'Kriteria baru ' . $kode . ' – ' . $data['nama'] . ' berhasil ditambahkan ke sesi ' . $tujuan);
    }

    public function removeKriteria(SesiKeputusan $sesiKeputusan, SesiKriteria $sesiKriteria): RedirectResponse
    {
        if ($sesiKriteria->sesi_keputusans_id === $sesiKeputusan->id) {
            $kriteria = $sesiKriteria->kriteria;
            $sesiKriteria->delete();

            if ($kriteria && ! $kriteria->is_master && ! $kriteria->sesiKriterias()->exists()) {
                $kriteria->delete();
            }
        }

        return redirect()->route('sesi-keputusans.show', ['sesiKeputusan' => $sesiKeputusan, 'tab' => 'kriteria'])
            ->with('success', 'Kriteria berhasil dihapus dari sesi ini.');
    }

    public function addExistingAlternatif(Request $request, SesiKeputusan $sesiKeputusan): RedirectResponse
    {
        $data = $request->validate([
            'alternatifs_id' => ['required', 'integer', 'exists:alternatifs,id'],
            'nilai' => ['nullable', 'array'],
            'nilai_teks' => ['nullable', 'array'],
        ]);

        $alternatif = Alternatif::findOrFail($data['alternatifs_id']);

        $sa = SesiAlternatif::firstOrCreate(
            [
                'sesi_keputusans_id' => $sesiKeputusan->id,
                'alternatifs_id' => $alternatif->id,
            ],
            ['digunakan' => true]
        );

        $this->saveSingleSupplierScores($sesiKeputusan, $sa, $data['nilai'] ?? [], $data['nilai_teks'] ?? []);

        return redirect()->route('sesi-keputusans.show', $sesiKeputusan)
            ->with('success', 'Supplier ' . $alternatif->nama . ' berhasil dimasukkan ke sesi ini.');
    }

    public function addNewAlternatif(Request $request, SesiKeputusan $sesiKeputusan): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:45', 'unique:alternatifs,kode'],
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
            'nilai' => ['nullable', 'array'],
            'nilai_teks' => ['nullable', 'array'],
            'simpan_ke_master' => ['nullable', 'boolean'],
        ]);

        $simpanKeMaster = (bool) ($data['simpan_ke_master'] ?? false);

        DB::transaction(function () use ($data, $sesiKeputusan, $simpanKeMaster): void {
            $alternatif = Alternatif::create([
                'kode' => $data['kode'],
                'nama' => $data['nama'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'is_master' => $simpanKeMaster,
            ]);

            $sa = SesiAlternatif::create([
                'sesi_keputusans_id' => $sesiKeputusan->id,
                'alternatifs_id' => $alternatif->id,
                'digunakan' => true,
            ]);

            $this->saveSingleSupplierScores($sesiKeputusan, $sa, $data['nilai'] ?? [], $data['nilai_teks'] ?? []);
        });

        $tujuan = $simpanKeMaster
            ? 'dan disimpan ke Daftar Supplier (Master).'
            : '(khusus untuk sesi ini saja).';

        return redirect()->route('sesi-keputusans.show', $sesiKeputusan)
            ->with('success', 'Supplier baru ' . $data['nama'] . ' (' . $data['kode'] . ') berhasil ditambahkan ke sesi ' . $tujuan);
    }

    private function saveSingleSupplierScores(SesiKeputusan $sesi, SesiAlternatif $sa, array $nilaiNum, array $nilaiTeks): void
    {
        $now = now();
        $rows = [];

        foreach ($sesi->sesiKriterias as $sk) {
            if ($sk->jenis_input === 'kualitatif') {
                $teks = isset($nilaiTeks[$sk->id]) ? trim((string) $nilaiTeks[$sk->id]) : '';
                $opsiMap = $sk->opsiMap();
                $mappedVal = ($teks !== '' && isset($opsiMap[mb_strtolower($teks)]))
                    ? $opsiMap[mb_strtolower($teks)]
                    : (isset($nilaiNum[$sk->id]) && is_numeric($nilaiNum[$sk->id]) ? (float) $nilaiNum[$sk->id] : null);

                $rows[] = [
                    'sesi_kriterias_id' => $sk->id,
                    'sesi_alternatif_id' => $sa->id,
                    'nilai_teks' => $teks !== '' ? $teks : null,
                    'nilai' => $mappedVal,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            } else {
                $raw = $nilaiNum[$sk->id] ?? null;
                $val = ($raw !== null && $raw !== '' && is_numeric($raw) && (float) $raw > 0)
                    ? (float) $raw
                    : null;

                $rows[] = [
                    'sesi_kriterias_id' => $sk->id,
                    'sesi_alternatif_id' => $sa->id,
                    'nilai' => $val,
                    'nilai_teks' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            Penilaian::upsert($rows, ['sesi_kriterias_id', 'sesi_alternatif_id'], ['nilai', 'nilai_teks', 'updated_at']);
        }
    }

    public function removeAlternatif(SesiKeputusan $sesiKeputusan, SesiAlternatif $sesiAlternatif): RedirectResponse
    {
        if ($sesiAlternatif->sesi_keputusans_id === $sesiKeputusan->id) {
            $alternatif = $sesiAlternatif->alternatif;
            $sesiAlternatif->delete();

            if ($alternatif && ! $alternatif->is_master && ! $alternatif->sesiAlternatifs()->exists()) {
                $alternatif->delete();
            }
        }

        return redirect()->route('sesi-keputusans.show', $sesiKeputusan)
            ->with('success', 'Supplier berhasil dikeluarkan dari sesi ini.');
    }

    public function updatePenilaian(Request $request, SesiKeputusan $sesiKeputusan, TopsisService $topsisService): RedirectResponse
    {
        $isCalculating = $request->input('after_save') === 'hitung';

        if ($isCalculating && ! ($request->user()?->isManager() ?? false)) {
            abort(403, 'Akses terbatas: Hanya Manager yang dapat menjalankan perhitungan dan melihat hasil akhir keputusan.');
        }

        $rules = [
            'nilai' => ['nullable', 'array'],
            'nilai_teks' => ['nullable', 'array'],
            'selected_kriterias' => ['nullable', 'array'],
            'selected_kriterias.*' => ['integer'],
            'selected_alternatifs' => ['nullable', 'array'],
            'selected_alternatifs.*' => ['integer'],
            'konversi_kualitatif' => ['nullable', 'array'],
        ];

        if ($isCalculating) {
            $rules['selected_kriterias'] = ['required', 'array', 'min:1'];
            $rules['selected_alternatifs'] = ['required', 'array', 'min:2'];
            $rules['bobot_hitung'] = ['required', 'array'];
            $rules['bobot_hitung.*'] = ['required', 'numeric', 'min:1', 'max:10'];
        }

        $data = $request->validate($rules, [
            'selected_kriterias.required' => 'Pilih minimal 1 kriteria penilaian yang akan diikutkan dalam perhitungan.',
            'selected_alternatifs.required' => 'Pilih minimal 2 supplier untuk dibandingkan dalam perhitungan TOPSIS.',
            'selected_alternatifs.min' => 'Pilih minimal 2 supplier untuk dibandingkan dalam perhitungan TOPSIS.',
            'bobot_hitung.*.min' => 'Bobot kriteria minimal bernilai 1.',
            'bobot_hitung.*.max' => 'Bobot kriteria maksimal bernilai 10.',
        ]);

        $sesiKriterias = $sesiKeputusan->sesiKriterias()->with('kriteria')->get()->keyBy('id');
        $sesiAlternatifs = $sesiKeputusan->sesiAlternatifs()->with('alternatif')->get()->keyBy('id');

        $selectedKritIds = isset($data['selected_kriterias'])
            ? array_map('intval', $data['selected_kriterias'])
            : $sesiKriterias->where('digunakan', true)->keys()->map(fn ($id) => (int) $id)->all();

        $selectedAltIds = isset($data['selected_alternatifs'])
            ? array_map('intval', $data['selected_alternatifs'])
            : $sesiAlternatifs->where('digunakan', true)->keys()->map(fn ($id) => (int) $id)->all();

        try {
            DB::transaction(function () use ($data, $sesiKeputusan, $sesiKriterias, $sesiAlternatifs, $selectedKritIds, $selectedAltIds): void {
                // 1. Update qualitative label-to-score mappings if sent from modal/form
                $konversiInput = $data['konversi_kualitatif'] ?? [];
                foreach ($konversiInput as $skId => $pairs) {
                    $sk = $sesiKriterias->get((int) $skId);
                    if (! $sk || ! is_array($pairs)) {
                        continue;
                    }

                    $mergedMap = [];
                    foreach ($sk->opsi_kualitatif ?? [] as $existing) {
                        $lbl = trim((string) ($existing['label'] ?? ''));
                        if ($lbl !== '' && isset($existing['nilai']) && is_numeric($existing['nilai'])) {
                            $mergedMap[mb_strtolower($lbl)] = ['label' => $lbl, 'nilai' => (float) $existing['nilai']];
                        }
                    }

                    foreach ($pairs as $pair) {
                        $lbl = trim((string) ($pair['label'] ?? ''));
                        $val = $pair['nilai'] ?? null;
                        if ($lbl !== '' && $val !== null && $val !== '' && is_numeric($val) && (float) $val > 0) {
                            $mergedMap[mb_strtolower($lbl)] = [
                                'label' => $lbl,
                                'nilai' => (float) $val,
                            ];
                        }
                    }

                    $sk->opsi_kualitatif = array_values($mergedMap);
                    $sk->save();
                }

                // 2. Save active checkboxes on criteria & alternatives via bulk queries
                SesiKriteria::where('sesi_keputusans_id', $sesiKeputusan->id)
                    ->whereIn('id', $selectedKritIds)
                    ->update(['digunakan' => true]);
                SesiKriteria::where('sesi_keputusans_id', $sesiKeputusan->id)
                    ->whereNotIn('id', $selectedKritIds)
                    ->update(['digunakan' => false]);

                SesiAlternatif::where('sesi_keputusans_id', $sesiKeputusan->id)
                    ->whereIn('id', $selectedAltIds)
                    ->update(['digunakan' => true]);
                SesiAlternatif::where('sesi_keputusans_id', $sesiKeputusan->id)
                    ->whereNotIn('id', $selectedAltIds)
                    ->update(['digunakan' => false]);

                // 3. Persist matrix scores via single bulk upsert
                $nilaiNum = $data['nilai'] ?? [];
                $nilaiTeks = $data['nilai_teks'] ?? [];
                $now = now();
                $upsertRows = [];

                foreach ($sesiAlternatifs as $saId => $sa) {
                    foreach ($sesiKriterias as $skId => $sk) {
                        if ($sk->jenis_input === 'kualitatif') {
                            $hasTeksKey = isset($nilaiTeks[$saId]) && array_key_exists($skId, $nilaiTeks[$saId]);
                            $hasNumKey = isset($nilaiNum[$saId]) && array_key_exists($skId, $nilaiNum[$saId]);

                            if (! $hasTeksKey && ! $hasNumKey) {
                                continue;
                            }

                            $teks = $hasTeksKey ? trim((string) $nilaiTeks[$saId][$skId]) : '';
                            $opsiMap = $sk->opsiMap();
                            $resolvedNum = null;

                            if ($teks !== '' && isset($opsiMap[mb_strtolower($teks)])) {
                                $resolvedNum = $opsiMap[mb_strtolower($teks)];
                            } elseif ($teks !== '' && is_numeric($teks) && (float) $teks > 0) {
                                $resolvedNum = (float) $teks;
                            } elseif ($hasNumKey && is_numeric($nilaiNum[$saId][$skId])) {
                                $resolvedNum = (float) $nilaiNum[$saId][$skId];
                            }

                            $upsertRows[] = [
                                'sesi_alternatif_id' => (int) $saId,
                                'sesi_kriterias_id' => (int) $skId,
                                'nilai_teks' => $teks !== '' ? $teks : null,
                                'nilai' => $resolvedNum,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        } else {
                            if (! isset($nilaiNum[$saId]) || ! array_key_exists($skId, $nilaiNum[$saId])) {
                                continue;
                            }
                            $rawVal = $nilaiNum[$saId][$skId];
                            $parsedVal = ($rawVal !== null && $rawVal !== '' && is_numeric($rawVal))
                                ? (float) $rawVal
                                : null;

                            $upsertRows[] = [
                                'sesi_alternatif_id' => (int) $saId,
                                'sesi_kriterias_id' => (int) $skId,
                                'nilai' => $parsedVal,
                                'nilai_teks' => null,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }
                }

                if ($upsertRows !== []) {
                    Penilaian::upsert(
                        $upsertRows,
                        ['sesi_kriterias_id', 'sesi_alternatif_id'],
                        ['nilai', 'nilai_teks', 'updated_at']
                    );
                }
            });

            if ($isCalculating) {
                $kriteriaWeights = [];
                foreach ($selectedKritIds as $skId) {
                    if (isset($data['bobot_hitung'][$skId])) {
                        $kriteriaWeights[$skId] = (float) $data['bobot_hitung'][$skId];
                    }
                }

                $userId = Auth::id() ?? $sesiKeputusan->users_id;
                $riwayat = $topsisService->calculate($sesiKeputusan, $userId, $kriteriaWeights, $selectedAltIds);

                return redirect()->route('riwayat-perhitungans.show', $riwayat)
                    ->with('success', 'Perhitungan TOPSIS berhasil dijalankan dengan ' . count($kriteriaWeights) . ' kriteria dan ' . count($selectedAltIds) . ' supplier.');
            }
        } catch (InvalidArgumentException $e) {
            return redirect()->route('sesi-keputusans.show', $sesiKeputusan)
                ->withErrors(['perhitungan' => $e->getMessage()])
                ->withInput();
        }

        return redirect()->route('sesi-keputusans.show', $sesiKeputusan)
            ->with('success', 'Draf skor penilaian & pilihan supplier/kriteria berhasil disimpan.')
            ->with('draft_saved_at', now()->format('H:i:s'));
    }

    public function hitung(Request $request, SesiKeputusan $sesiKeputusan, TopsisService $topsisService): RedirectResponse
    {
        $data = $request->validate([
            'bobot' => ['nullable', 'array'],
            'bobot.*' => ['numeric', 'min:1', 'max:10'],
            'selected_alternatifs' => ['nullable', 'array'],
            'selected_alternatifs.*' => ['integer'],
        ]);

        try {
            $userId = Auth::id() ?? $sesiKeputusan->users_id;
            $weights = ! empty($data['bobot']) ? array_map('floatval', $data['bobot']) : null;
            $altIds = ! empty($data['selected_alternatifs']) ? array_map('intval', $data['selected_alternatifs']) : null;

            $riwayat = $topsisService->calculate($sesiKeputusan, $userId, $weights, $altIds);

            return redirect()->route('riwayat-perhitungans.show', $riwayat)
                ->with('success', 'Perhitungan TOPSIS selesai dijalankan.');
        } catch (InvalidArgumentException $e) {
            return redirect()->route('sesi-keputusans.show', $sesiKeputusan)
                ->withErrors(['perhitungan' => $e->getMessage()]);
        }
    }

    public function destroy(SesiKeputusan $sesiKeputusan): RedirectResponse
    {
        $nama = $sesiKeputusan->nama;
        $sesiKeputusan->delete();

        return redirect()->route('sesi-keputusans.index')
            ->with('success', 'Sesi penilaian "' . $nama . '" berhasil dihapus.');
    }
}
