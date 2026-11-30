<?php

namespace App\Http\Controllers;

use App\Models\AnalisisJabatan;
use App\Models\Jabatan;
use App\Models\StandarKompetensiJabatan;
use App\Models\UnitKerja;
use App\Services\ActivityLoggerService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class AnjabController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        if (!Gate::has('canManageAnjabAbk')) {
            Gate::define('canManageAnjabAbk', fn ($user) => $user->canManageAnjabAbk());
        }
    }

    public function index(Request $request)
    {
        $query = AnalisisJabatan::with(['jabatan.standarKompetensi', 'unitKerja', 'uraianTugas']);

        if ($request->filled('unit_kerja_id')) {
            $query->where('unit_kerja_id', $request->unit_kerja_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($sub) use ($search) {
                $sub->whereHas('jabatan', function ($q) use ($search) {
                    $q->where('nama_jabatan', 'like', "%{$search}%")
                      ->orWhere('kode_jabatan', 'like', "%{$search}%");
                })->orWhere('kode_anjab', 'like', "%{$search}%");
            });
        }

        $all = $query->get()->sortByDesc('hierarchy_order')->values();
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 10;
        $anjabs = new \Illuminate\Pagination\LengthAwarePaginator(
            $all->forPage($page, $perPage),
            $all->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        $unitKerjas = UnitKerja::orderBy('urutan')->get();

        return view('anjab.index', compact('anjabs', 'unitKerjas'));
    }

    public function show(AnalisisJabatan $anjab)
    {
        $anjab->load(['jabatan.standarKompetensi', 'unitKerja', 'uraianTugas']);
        $pegawaiAktifList = $anjab->pegawaiAktif()->loadMissing(['unitKerja', 'golongan']);
        if (!auth()->user()?->canAccessExecutiveKepegawaianMenus()) {
            $pegawaiAktifList->makeHidden(['no_hp', 'email', 'no_ktp', 'npwp']);
        }
        return view('anjab.show', compact('anjab', 'pegawaiAktifList'));
    }

    /**
     * Katalog Standar Kompetensi Jabatan (SKJ) sesuai PermenPAN-RB No. 38 Tahun 2017 & UU No. 20 Tahun 2023
     */
    public function skjIndex(Request $request)
    {
        $query = Jabatan::with(['unitKerja', 'standarKompetensi', 'analisisJabatan'])
            ->withCount(['pegawai as pegawai_aktif_count' => fn ($q) => $q->where('status_pegawai', 'Aktif')]);

        if ($request->filled('unit_kerja_id')) {
            $query->where('unit_kerja_id', $request->unit_kerja_id);
        }

        if ($request->filled('kategori')) {
            $kat = $request->input('kategori');
            $query->whereHas('standarKompetensi', fn ($q) => $q->where('kategori_jabatan_asn', $kat));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_jabatan', 'like', "%{$search}%")
                  ->orWhere('kode_jabatan', 'like', "%{$search}%");
            });
        }

        $allJabatans = $query->get()->sortByDesc('hierarchy_order')->values();

        // Statistik agregat SKJ
        $allSkj = StandarKompetensiJabatan::all();
        $totalSkj = $allSkj->count();
        $totalManajerial = $allSkj->filter(fn ($s) =>
            str_contains($s->kategori_jabatan_asn, 'Tugas Tambahan')
            || str_contains($s->kategori_jabatan_asn, 'Pimpinan Tinggi')
            || str_contains($s->kategori_jabatan_asn, 'Manajerial')
            || str_contains($s->kategori_jabatan_asn, 'Administrator')
            || str_contains($s->kategori_jabatan_asn, 'Pengawas')
        )->count();
        $totalFungsional = $allSkj->filter(fn ($s) => str_contains($s->kategori_jabatan_asn, 'Fungsional'))->count();
        $totalPelaksana = $allSkj->filter(fn ($s) => str_contains($s->kategori_jabatan_asn, 'Pelaksana'))->count();

        $page = max(1, (int) $request->input('page', 1));
        $perPage = 10;
        $jabatans = new \Illuminate\Pagination\LengthAwarePaginator(
            $allJabatans->forPage($page, $perPage)->values(),
            $allJabatans->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $unitKerjas = UnitKerja::orderBy('urutan')->get();
        $kategoriOptions = StandarKompetensiJabatan::KATEGORI_JABATAN_ASN_OPTIONS;

        return view('anjab.skj.index', compact(
            'jabatans',
            'unitKerjas',
            'kategoriOptions',
            'totalSkj',
            'totalManajerial',
            'totalFungsional',
            'totalPelaksana'
        ));
    }

    /**
     * Form Edit Standar Kompetensi Jabatan (SKJ - PermenPAN-RB No. 38/2017)
     */
    public function skjEdit(Jabatan $jabatan)
    {
        Gate::authorize('canManageAnjabAbk');

        $jabatan->load(['unitKerja', 'analisisJabatan', 'standarKompetensi']);
        $skj = $jabatan->standarKompetensi ?? StandarKompetensiJabatan::firstOrCreate(
            ['jabatan_id' => $jabatan->id],
            [
                'kode_skj'             => 'SKJ-' . str_pad((string) $jabatan->id, 3, '0', STR_PAD_LEFT),
                'kategori_jabatan_asn' => 'Jabatan Pelaksana',
            ]
        );

        $kompetensiList = StandarKompetensiJabatan::KOMPETENSI_MANAJERIAL_LIST;
        $kategoriOptions = StandarKompetensiJabatan::KATEGORI_JABATAN_ASN_OPTIONS;

        return view('anjab.skj.edit', compact('jabatan', 'skj', 'kompetensiList', 'kategoriOptions'));
    }

    /**
     * Simpan Pembaruan Standar Kompetensi Jabatan (SKJ)
     */
    public function skjUpdate(Request $request, Jabatan $jabatan)
    {
        Gate::authorize('canManageAnjabAbk');

        $validated = $request->validate([
            'kode_skj'                    => 'nullable|string|max:50',
            'kategori_jabatan_asn'        => 'required|string|max:80',
            'lvl_integritas'              => 'required|integer|min:1|max:5',
            'lvl_kerjasama'               => 'required|integer|min:1|max:5',
            'lvl_komunikasi'              => 'required|integer|min:1|max:5',
            'lvl_orientasi_hasil'         => 'required|integer|min:1|max:5',
            'lvl_pelayanan_publik'        => 'required|integer|min:1|max:5',
            'lvl_pengembangan_diri'       => 'required|integer|min:1|max:5',
            'lvl_mengelola_perubahan'     => 'required|integer|min:1|max:5',
            'lvl_pengambilan_keputusan'   => 'required|integer|min:1|max:5',
            'lvl_perekat_bangsa'          => 'required|integer|min:1|max:5',
            'lvl_teknis'                  => 'required|integer|min:1|max:5',
            'indikator_kompetensi_teknis' => 'nullable|string',
            'min_pendidikan'              => 'required|string|max:50',
            'min_pangkat_pns'             => 'required|string|max:20',
            'min_golongan_pppk'           => 'required|string|max:20',
            'min_jafung_dosen'            => 'nullable|string|max:50',
            'wajib_diklat_kepemimpinan'   => 'nullable|boolean',
            'min_skor_asesmen'            => 'required|numeric|min:0|max:100',
        ]);

        $validated['wajib_diklat_kepemimpinan'] = $request->boolean('wajib_diklat_kepemimpinan');

        $skj = StandarKompetensiJabatan::updateOrCreate(
            ['jabatan_id' => $jabatan->id],
            $validated
        );

        ActivityLoggerService::log(
            $skj->wasRecentlyCreated ? 'create_skj' : 'update_skj',
            ($skj->wasRecentlyCreated ? 'Menetapkan' : 'Memperbarui') . " Standar Kompetensi Jabatan (SKJ) untuk {$jabatan->nama_jabatan}",
            'StandarKompetensiJabatan',
            $skj->id,
            [
                'jabatan_id'           => $jabatan->id,
                'kategori_jabatan_asn' => $skj->kategori_jabatan_asn,
                'min_pendidikan'       => $skj->min_pendidikan,
                'min_pangkat_pns'      => $skj->min_pangkat_pns,
                'min_skor_asesmen'     => $skj->min_skor_asesmen,
            ]
        );

        return redirect()->route('anjab.skj.index')
            ->with('success', "Standar Kompetensi Jabatan (SKJ) untuk {$jabatan->nama_jabatan} berhasil diperbarui sesuai PermenPAN-RB No. 38/2017.");
    }

    public function create(Request $request)
    {
        Gate::authorize('canManageAnjabAbk');

        $selectedJabatanId = $request->integer('jabatan_id') ?: null;
        $existingJabatanIds = AnalisisJabatan::pluck('jabatan_id')->toArray();
        $jabatans = Jabatan::with(['unitKerja', 'standarKompetensi'])
            ->where(function ($q) use ($existingJabatanIds, $selectedJabatanId) {
                $q->whereNotIn('id', $existingJabatanIds);
                if ($selectedJabatanId) {
                    $q->orWhere('id', $selectedJabatanId);
                }
            })
            ->orderBy('nama_jabatan')
            ->get();
        if ($jabatans->isEmpty()) {
            $jabatans = Jabatan::with(['unitKerja', 'standarKompetensi'])->orderBy('nama_jabatan')->get();
        }
        $unitKerjas = UnitKerja::orderBy('urutan')->get();

        return view('anjab.create', compact('jabatans', 'unitKerjas', 'selectedJabatanId'));
    }

    public function store(Request $request)
    {
        Gate::authorize('canManageAnjabAbk');

        $validated = $request->validate([
            'jabatan_id'             => 'required|exists:jabatan,id',
            'unit_kerja_id'          => 'nullable|exists:unit_kerja,id',
            'kode_anjab'             => 'nullable|string|max:50',
            'ikhtisar_jabatan'       => 'nullable|string',
            'kualifikasi_pendidikan' => 'nullable|string',
            'kualifikasi_pelatihan'  => 'nullable|string',
            'kualifikasi_pengalaman' => 'nullable|string',
            'bahan_kerja'            => 'nullable|string',
            'perangkat_kerja'        => 'nullable|string',
            'hasil_kerja'            => 'nullable|string',
            'tanggung_jawab'         => 'nullable|string',
            'wewenang'               => 'nullable|string',
            'korelasi_jabatan'       => 'nullable|string',
            'kondisi_lingkungan'     => 'nullable|string',
            'resiko_bahaya'          => 'nullable|string',
            'syarat_keterampilan'    => 'nullable|string',
            'syarat_bakat'           => 'nullable|string',
            'syarat_temperamen'      => 'nullable|string',
            'syarat_minat'           => 'nullable|string',
            'syarat_upaya_fisik'     => 'nullable|string',
            'kondisi_fisik'          => 'nullable|string',
            'prestasi_diharapkan'    => 'nullable|string',
            'kelas_jabatan'          => 'nullable|integer|min:1|max:17',
            'status'                 => 'required|in:draft,disetujui',
        ]);

        $jabatan = Jabatan::find($validated['jabatan_id']);
        if (empty($validated['unit_kerja_id']) && $jabatan?->unit_kerja_id) {
            $validated['unit_kerja_id'] = $jabatan->unit_kerja_id;
        }

        $anjab = AnalisisJabatan::create($validated);

        // Sinkronisasi kelas & ikhtisar ke Master Jabatan serta pastikan profil SKJ tersedia
        if ($jabatan) {
            $jabUpdate = [];
            if ($request->filled('kelas_jabatan')) {
                $jabUpdate['kelas_jabatan'] = $validated['kelas_jabatan'];
            }
            if ($request->filled('ikhtisar_jabatan') && empty($jabatan->ikhtisar_jabatan)) {
                $jabUpdate['ikhtisar_jabatan'] = $validated['ikhtisar_jabatan'];
            }
            if (!empty($jabUpdate)) {
                $jabatan->update($jabUpdate);
            }
            StandarKompetensiJabatan::ensureDefaultForJabatan($jabatan->fresh());
        }

        Cache::forget('dashboard_abk_summary_v2');

        $anjab->loadMissing('jabatan');
        ActivityLoggerService::logCreate(
            'AnalisisJabatan',
            $anjab->id,
            "Membuat dokumen Analisis Jabatan untuk {$anjab->jabatan?->nama_jabatan}",
            [
                'jabatan_id'    => $anjab->jabatan_id,
                'unit_kerja_id' => $anjab->unit_kerja_id,
                'kelas_jabatan' => $anjab->kelas_jabatan,
                'status'        => $anjab->status,
            ]
        );

        return redirect()->route('anjab.show', $anjab)->with('success', 'Dokumen Analisis Jabatan berhasil disimpan.');
    }

    public function edit(AnalisisJabatan $anjab)
    {
        Gate::authorize('canManageAnjabAbk');

        $jabatans = Jabatan::orderBy('nama_jabatan')->get();
        $unitKerjas = UnitKerja::orderBy('urutan')->get();

        return view('anjab.edit', compact('anjab', 'jabatans', 'unitKerjas'));
    }

    public function update(Request $request, AnalisisJabatan $anjab)
    {
        Gate::authorize('canManageAnjabAbk');

        $validated = $request->validate([
            'unit_kerja_id'          => 'nullable|exists:unit_kerja,id',
            'kode_anjab'             => 'nullable|string|max:50',
            'ikhtisar_jabatan'       => 'nullable|string',
            'kualifikasi_pendidikan' => 'nullable|string',
            'kualifikasi_pelatihan'  => 'nullable|string',
            'kualifikasi_pengalaman' => 'nullable|string',
            'bahan_kerja'            => 'nullable|string',
            'perangkat_kerja'        => 'nullable|string',
            'hasil_kerja'            => 'nullable|string',
            'tanggung_jawab'         => 'nullable|string',
            'wewenang'               => 'nullable|string',
            'korelasi_jabatan'       => 'nullable|string',
            'kondisi_lingkungan'     => 'nullable|string',
            'resiko_bahaya'          => 'nullable|string',
            'syarat_keterampilan'    => 'nullable|string',
            'syarat_bakat'           => 'nullable|string',
            'syarat_temperamen'      => 'nullable|string',
            'syarat_minat'           => 'nullable|string',
            'syarat_upaya_fisik'     => 'nullable|string',
            'kondisi_fisik'          => 'nullable|string',
            'prestasi_diharapkan'    => 'nullable|string',
            'kelas_jabatan'          => 'nullable|integer|min:1|max:17',
            'status'                 => 'required|in:draft,disetujui',
        ]);

        $oldData = [
            'unit_kerja_id' => $anjab->unit_kerja_id,
            'kelas_jabatan' => $anjab->kelas_jabatan,
            'status'        => $anjab->status,
        ];

        if (empty($validated['unit_kerja_id']) && $anjab->jabatan?->unit_kerja_id) {
            $validated['unit_kerja_id'] = $anjab->jabatan->unit_kerja_id;
        }

        $anjab->update($validated);

        if ($anjab->jabatan_id) {
            $jabUpdate = [];
            if ($request->filled('kelas_jabatan')) {
                $jabUpdate['kelas_jabatan'] = $validated['kelas_jabatan'];
            }
            if ($request->filled('ikhtisar_jabatan')) {
                $jabUpdate['ikhtisar_jabatan'] = $validated['ikhtisar_jabatan'];
            }
            if (!empty($jabUpdate)) {
                Jabatan::where('id', $anjab->jabatan_id)->update($jabUpdate);
            }
        }

        Cache::forget('dashboard_abk_summary_v2');

        $anjab->loadMissing('jabatan');
        ActivityLoggerService::logUpdate(
            'AnalisisJabatan',
            $anjab->id,
            "Memperbarui dokumen Analisis Jabatan {$anjab->jabatan?->nama_jabatan}",
            $oldData,
            [
                'unit_kerja_id' => $anjab->unit_kerja_id,
                'kelas_jabatan' => $anjab->kelas_jabatan,
                'status'        => $anjab->status,
            ]
        );

        return redirect()->route('anjab.show', $anjab)->with('success', 'Dokumen Analisis Jabatan berhasil diperbarui.');
    }

    public function destroy(AnalisisJabatan $anjab)
    {
        Gate::authorize('canManageAnjabAbk');

        $anjabId = $anjab->id;
        $namaJabatan = $anjab->jabatan?->nama_jabatan ?? 'Jabatan';

        $anjab->delete();
        Cache::forget('dashboard_abk_summary_v2');

        ActivityLoggerService::logDelete(
            'AnalisisJabatan',
            $anjabId,
            "Menghapus dokumen Analisis Jabatan #{$anjabId} ({$namaJabatan})"
        );

        return redirect()->route('anjab.index')->with('success', 'Dokumen Analisis Jabatan berhasil dihapus.');
    }

    public function print(AnalisisJabatan $anjab)
    {
        $anjab->load(['jabatan', 'unitKerja', 'uraianTugas']);

        $pejabatService = app(\App\Services\PejabatService::class);
        $dekan = $pejabatService->getDekan();
        $kapokja = $pejabatService->getKaPokja();

        $verifyCode = $anjab->verification_token;
        $verifyUrl = $verifyCode ? route('verify.document', ['code' => $verifyCode]) : null;
        $qrCodeDataUri = $verifyUrl ? \App\Services\QrCodeService::generateDataUri($verifyUrl) : null;

        return view('anjab.print', compact('anjab', 'verifyCode', 'verifyUrl', 'qrCodeDataUri', 'dekan', 'kapokja'));
    }

    /**
     * Verifikasi & Validasi Digital Dokumen Anjab oleh Pimpinan / Admin
     */
    public function verifikasi(Request $request, AnalisisJabatan $anjab)
    {
        Gate::authorize('canManageAnjabAbk');

        $action = $request->input('action', 'setujui');
        $namaJabatan = $anjab->jabatan->nama_jabatan ?? 'Jabatan';
        $oldStatus = $anjab->status;

        if ($action === 'setujui') {
            $anjab->update(['status' => 'disetujui']);
            $msg = "Dokumen Analisis Jabatan {$namaJabatan} berhasil diverifikasi & disahkan secara digital oleh Dekanat FKP UNRI.";
        } else {
            $anjab->update(['status' => 'draft']);
            $msg = "Status Dokumen Anjab {$namaJabatan} berhasil dikembalikan ke status Draft.";
        }

        ActivityLoggerService::log(
            'verifikasi_anjab',
            $msg,
            'AnalisisJabatan',
            $anjab->id,
            [
                'old' => ['status' => $oldStatus],
                'new' => ['status' => $anjab->status, 'action' => $action],
            ]
        );

        return back()->with('success', $msg);
    }

    /**
     * Unggah Dokumen Pendukung Anjab
     */
    public function uploadDoc(Request $request, AnalisisJabatan $anjab)
    {
        Gate::authorize('canManageAnjabAbk');

        $request->validate([
            'file_dokumen' => 'required|file|mimes:pdf,doc,docx|max:5120',
        ]);

        if ($request->hasFile('file_dokumen')) {
            $path = $request->file('file_dokumen')->store('anjab-docs', 'public');
            if ($anjab->file_dokumen && Storage::disk('public')->exists($anjab->file_dokumen)) {
                Storage::disk('public')->delete($anjab->file_dokumen);
            }
            $anjab->update(['file_dokumen' => $path]);

            ActivityLoggerService::logUpload(
                'AnalisisJabatan',
                $anjab->id,
                'file_dokumen',
                basename($path)
            );
        }

        return back()->with('success', 'Dokumen pendukung Analisis Jabatan berhasil diunggah.');
    }

    /**
     * Halaman Evaluasi Jabatan FES (Factor Evaluation System) PermenPAN-RB No. 34/2011 & 39/2013
     */
    public function evaluasiJabatan(AnalisisJabatan $anjab)
    {
        Gate::authorize('canManageAnjabAbk');

        $anjab->load(['jabatan', 'unitKerja', 'uraianTugas']);
        return view('anjab.evaluasi_jabatan', compact('anjab'));
    }

    /**
     * Simpan Hasil Evaluasi Jabatan & Perbarui Kelas Jabatan
     */
    public function updateEvaluasiJabatan(Request $request, AnalisisJabatan $anjab)
    {
        Gate::authorize('canManageAnjabAbk');

        $validated = $request->validate([
            'faktor_1' => 'required|integer',
            'faktor_2' => 'required|integer',
            'faktor_3' => 'required|integer',
            'faktor_4' => 'required|integer',
            'faktor_5' => 'required|integer',
            'faktor_6' => 'required|integer',
            'faktor_7' => 'required|integer',
            'faktor_8' => 'required|integer',
            'faktor_9' => 'required|integer',
            'catatan_evaluasi' => 'nullable|string|max:1000',
        ]);

        $totalNilai = $validated['faktor_1'] + $validated['faktor_2'] + $validated['faktor_3']
                    + $validated['faktor_4'] + $validated['faktor_5'] + $validated['faktor_6']
                    + $validated['faktor_7'] + $validated['faktor_8'] + $validated['faktor_9'];

        $kelasJabatan = self::konversiNilaiKeKelas($totalNilai);

        $oldFes = [
            'fes_total_poin' => $anjab->fes_total_poin,
            'kelas_jabatan'  => $anjab->kelas_jabatan,
        ];

        $anjab->update([
            'fes_faktor_1'     => $validated['faktor_1'],
            'fes_faktor_2'     => $validated['faktor_2'],
            'fes_faktor_3'     => $validated['faktor_3'],
            'fes_faktor_4'     => $validated['faktor_4'],
            'fes_faktor_5'     => $validated['faktor_5'],
            'fes_faktor_6'     => $validated['faktor_6'],
            'fes_faktor_7'     => $validated['faktor_7'],
            'fes_faktor_8'     => $validated['faktor_8'],
            'fes_faktor_9'     => $validated['faktor_9'],
            'fes_total_poin'   => $totalNilai,
            'catatan_evaluasi' => $validated['catatan_evaluasi'] ?? null,
            'kelas_jabatan'    => $kelasJabatan,
        ]);

        if ($anjab->jabatan_id) {
            Jabatan::where('id', $anjab->jabatan_id)->update([
                'kelas_jabatan' => $kelasJabatan
            ]);
        }

        Cache::forget('dashboard_abk_summary_v2');

        $anjab->loadMissing('jabatan');
        ActivityLoggerService::logUpdate(
            'AnalisisJabatan',
            $anjab->id,
            "Evaluasi Jabatan FES {$anjab->jabatan?->nama_jabatan}: Total {$totalNilai} poin -> Kelas {$kelasJabatan}",
            $oldFes,
            [
                'fes_total_poin' => $totalNilai,
                'kelas_jabatan'  => $kelasJabatan,
            ]
        );

        return redirect()->route('anjab.show', $anjab)
            ->with('success', "Evaluasi jabatan berhasil disimpan! Total Nilai Jabatan: {$totalNilai} -> Ditetapkan Kelas Jabatan: Grade {$kelasJabatan}.");
    }

    /**
     * Konversi Total Nilai FES ke Kelas Jabatan 1 s/d 17 (Standar BKN & PermenPAN-RB)
     */
    public static function konversiNilaiKeKelas(int $nilai): int
    {
        if ($nilai <= 240) return 1;
        if ($nilai <= 300) return 2;
        if ($nilai <= 370) return 3;
        if ($nilai <= 450) return 4;
        if ($nilai <= 650) return 5;
        if ($nilai <= 850) return 6;
        if ($nilai <= 1100) return 7;
        if ($nilai <= 1350) return 8;
        if ($nilai <= 1600) return 9;
        if ($nilai <= 1850) return 10;
        if ($nilai <= 2100) return 11;
        if ($nilai <= 2350) return 12;
        if ($nilai <= 2750) return 13;
        if ($nilai <= 3150) return 14;
        if ($nilai <= 3600) return 15;
        if ($nilai <= 4050) return 16;
        return 17;
    }
}

