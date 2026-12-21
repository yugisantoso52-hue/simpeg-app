<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\Jabatan;
use App\Models\TalentMapping;
use App\Models\TalentAssessment;
use App\Models\SuccessionPlan;
use App\Services\ActivityLoggerService;
use App\Services\TalentScoringService;
use App\Services\SuccessionMatchingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class TalentManagementController extends Controller
{
    protected TalentScoringService $scoringService;

    public function __construct(TalentScoringService $scoringService)
    {
        $this->scoringService = $scoringService;
    }

    /**
     * Dashboard Interaktif Matriks 9-Kotak Talenta ASN (PermenPAN-RB No. 3/2020)
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user->canAccessTalentManagement()) {
            return redirect()->route('manajemen-talenta.my-talent')
                ->with('info', 'Anda dialihkan ke halaman Transparansi Profil Talenta Mandiri.');
        }

        $tahun = (int) ($request->input('tahun', date('Y')));
        $unitKerjaId = $request->filled('unit_kerja_id') ? (int) $request->input('unit_kerja_id') : null;

        // Cek apakah data tahun ini sudah ada snapshot-nya. Jika belum, hitung otomatis
        $exists = TalentMapping::where('tahun', $tahun)->exists();
        if (!$exists) {
            $this->scoringService->batchCalculate($tahun, $unitKerjaId);
        }

        $distribution = $this->scoringService->getNineBoxDistribution($tahun, $unitKerjaId);
        $completeness = $this->scoringService->getDataCompletenessSummary($tahun, $unitKerjaId);
        $unitKerjas = UnitKerja::orderBy('nama_unit')->get();

        // Opsi tahun evaluasi (5 tahun terakhir)
        $availableYears = range(date('Y'), date('Y') - 4);

        return view('talent.index', compact('distribution', 'completeness', 'tahun', 'unitKerjaId', 'unitKerjas', 'availableYears'));
    }

    /**
     * Rekap Data Tabel Talenta & Filter Detail
     */
    public function rekap(Request $request)
    {
        $user = Auth::user();
        if (!$user->canAccessTalentManagement()) {
            abort(403, 'Akses terbatas untuk pimpinan dan tim manajemen kepegawaian.');
        }

        $tahun = (int) ($request->input('tahun', date('Y')));
        $unitKerjaId = $request->input('unit_kerja_id');
        $kuadran = $request->input('kuadran');
        $search = $request->input('search');
        $onlySuksesi = $request->boolean('only_suksesi');

        $query = TalentMapping::with(['pegawai.unitKerja', 'pegawai.jabatan', 'pegawai.golongan'])
            ->where('tahun', $tahun)
            ->whereHas('pegawai', fn ($q) => $q->where('status_pegawai', 'Aktif')->hanyaAsn());

        if ($unitKerjaId) {
            $query->where('unit_kerja_saat_ini_id', $unitKerjaId);
        }

        if ($kuadran) {
            $query->where('kuadran_box', $kuadran);
        }

        if ($onlySuksesi) {
            $query->where('is_suksesi_eligible', true);
        }

        if ($search) {
            $query->whereHas('pegawai', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        $mappings = $query->orderBy('kuadran_box', 'desc')
                          ->orderBy('sumbu_kinerja_nilai', 'desc')
                          ->paginate(10)->withQueryString();

        $unitKerjas = UnitKerja::orderBy('nama_unit')->get();
        $availableYears = range(date('Y'), date('Y') - 4);

        return view('talent.rekap', compact('mappings', 'tahun', 'unitKerjaId', 'kuadran', 'search', 'onlySuksesi', 'unitKerjas', 'availableYears'));
    }

    /**
     * Hitung Ulang Skor Talenta secara Massal (Sync Batch)
     */
    public function calculate(Request $request)
    {
        $user = Auth::user();
        if (!$user->canManageTalentManagement()) {
            abort(403, 'Anda tidak memiliki hak akses untuk memicu sinkronisasi kalkulasi talenta.');
        }

        $tahun = (int) ($request->input('tahun', date('Y')));
        $unitKerjaId = $request->filled('unit_kerja_id') ? (int) $request->input('unit_kerja_id') : null;

        $result = $this->scoringService->batchCalculate($tahun, $unitKerjaId);

        ActivityLoggerService::log(
            'batch_calculate_talent',
            "Kalkulasi massal 9-Box Talenta tahun {$tahun} ({$result['processed']} ASN aktif diproses)",
            'TalentMapping',
            null,
            [
                'tahun'         => $tahun,
                'unit_kerja_id' => $unitKerjaId,
                'processed'     => $result['processed'],
            ]
        );

        return back()->with('success', "Kalkulasi talenta berhasil diperbarui untuk {$result['processed']} ASN pada tahun evaluasi {$tahun}.");
    }

    /**
     * Profil Detail Talenta & Breakdown Penilaian ASN
     */
    public function show(Pegawai $pegawai, Request $request)
    {
        $user = Auth::user();
        
        // Cek otorisasi: Pimpinan/Admin atau Pegawai yang bersangkutan
        if (!$user->canAccessTalentManagement() && $user->pegawai_id !== $pegawai->id) {
            abort(403, 'Anda tidak memiliki otorisasi untuk melihat profil talenta pegawai ini.');
        }

        $tahun = (int) ($request->input('tahun', date('Y')));

        // Pastikan mapping tahun ini terhitung
        $mapping = TalentMapping::where('pegawai_id', $pegawai->id)
            ->where('tahun', $tahun)
            ->first();

        if (!$mapping) {
            $mapping = $this->scoringService->syncIfEligibleAsn($pegawai, $tahun);
            if (!$mapping) {
                return redirect()->route('manajemen-talenta.index', ['tahun' => $tahun])
                    ->with('error', "Pegawai {$pegawai->nama} bukan ASN aktif sehingga tidak termasuk populasi Matriks 9-Kotak Talenta ASN.");
            }
        }

        // Riwayat pemetaan tahun-tahun lainnya
        $historyMappings = TalentMapping::where('pegawai_id', $pegawai->id)
            ->orderBy('tahun', 'desc')
            ->get();

        // Riwayat Asesmen Kompetensi
        $assessments = $pegawai->talentAssessments()
            ->orderBy('tanggal_asesmen', 'desc')
            ->get();

        // Riwayat SKP & Diklat
        $skpRecords = $pegawai->riwayatSkp()->orderBy('tahun', 'desc')->take(3)->get();
        $diklatRecords = $pegawai->riwayatDiklat()->orderBy('tanggal_selesai', 'desc')->take(5)->get();

        return view('talent.show', compact('pegawai', 'mapping', 'tahun', 'historyMappings', 'assessments', 'skpRecords', 'diklatRecords'));
    }

    /**
     * Validasi Status oleh Komite Talenta
     */
    public function validateStatus(Pegawai $pegawai, Request $request)
    {
        $user = Auth::user();
        if (!$user->canManageTalentManagement()) {
            abort(403, 'Hanya Komite Talenta atau Admin yang dapat memvalidasi data talenta.');
        }

        $request->validate([
            'tahun'               => 'required|integer',
            'status_validasi'     => 'required|in:Draft,Ditinjau Komite,Ditetapkan PPK',
            'is_suksesi_eligible' => 'required|boolean',
            'catatan_komite'      => 'nullable|string|max:1000',
        ]);

        $mapping = TalentMapping::where('pegawai_id', $pegawai->id)
            ->where('tahun', $request->input('tahun'))
            ->firstOrFail();

        $oldData = [
            'status_validasi'     => $mapping->status_validasi,
            'is_suksesi_eligible' => (bool) $mapping->is_suksesi_eligible,
        ];

        $mapping->update([
            'status_validasi'     => $request->input('status_validasi'),
            'is_suksesi_eligible' => $request->boolean('is_suksesi_eligible'),
            'catatan_komite'      => $request->input('catatan_komite'),
            'validated_by'        => $user->id,
            'validated_at'        => now(),
        ]);

        Cache::forget("talent_summary_" . (int) $request->input('tahun'));

        ActivityLoggerService::logUpdate(
            'TalentMapping',
            $mapping->id,
            "Validasi Komite Talenta untuk {$pegawai->nama} (Tahun {$mapping->tahun}): {$mapping->status_validasi}",
            $oldData,
            [
                'status_validasi'     => $mapping->status_validasi,
                'is_suksesi_eligible' => (bool) $mapping->is_suksesi_eligible,
            ]
        );

        return back()->with('success', 'Status validasi Komite Talenta berhasil disimpan.');
    }

    /**
     * Transparansi Profil Talenta Mandiri untuk Pegawai yang Sedang Login (atau Inspeksi Admin/Pimpinan)
     */
    public function myTalent(Request $request)
    {
        $user = Auth::user();
        $canSelectPegawai = $user->hasRole('admin') || $user->canAccessTalentManagement();
        $pegawai = $user->pegawai;

        if ($canSelectPegawai && $request->filled('pegawai_id')) {
            $pegawai = Pegawai::findOrFail((int) $request->input('pegawai_id'));
        }

        $pegawaiList = $canSelectPegawai
            ? \App\Support\DukOrdering::sort(
                Pegawai::with(\App\Support\DukOrdering::LIGHT_RELATIONS)->where('status_pegawai', 'Aktif')->hanyaAsn()->get(),
                true
            )
            : collect();

        if (!$pegawai && $canSelectPegawai) {
            $pegawai = $pegawaiList->first();
        }

        if (!$pegawai) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda belum terhubung dengan data pegawai ASN.');
        }

        $tahun = (int) ($request->input('tahun', date('Y')));

        $mapping = TalentMapping::where('pegawai_id', $pegawai->id)
            ->where('tahun', $tahun)
            ->first();

        if (!$mapping) {
            $mapping = $this->scoringService->syncIfEligibleAsn($pegawai, $tahun);
            if (!$mapping) {
                return redirect()->route('dashboard')
                    ->with('error', 'Pemetaan Talenta 9-Box hanya tersedia untuk pegawai ASN aktif (PNS & PPPK).');
            }
        }

        $historyMappings = TalentMapping::where('pegawai_id', $pegawai->id)
            ->orderBy('tahun', 'desc')
            ->get();

        $assessments = $pegawai->talentAssessments()
            ->orderBy('tanggal_asesmen', 'desc')
            ->get();

        $skpRecords = $pegawai->riwayatSkp()->orderBy('tahun', 'desc')->take(3)->get();
        $diklatRecords = $pegawai->riwayatDiklat()->orderBy('tanggal_selesai', 'desc')->take(5)->get();

        return view('talent.my-talent', compact('pegawai', 'mapping', 'tahun', 'historyMappings', 'assessments', 'skpRecords', 'diklatRecords', 'canSelectPegawai', 'pegawaiList'));
    }

    /**
     * Halaman Katalog Rekam Jejak Uji Kompetensi & Asesmen
     */
    public function asesmenIndex(Request $request)
    {
        $user = Auth::user();
        if (!$user->canAccessTalentManagement()) {
            abort(403, 'Akses terbatas untuk pimpinan dan tim manajemen kepegawaian.');
        }

        $search = $request->input('search');

        $query = TalentAssessment::with('pegawai.jabatan', 'pegawai.unitKerja');

        if ($search) {
            $query->whereHas('pegawai', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%");
            })->orWhere('lembaga_penyelenggara', 'like', "%{$search}%")
              ->orWhere('nomor_surat', 'like', "%{$search}%");
        }

        $assessments = $query->orderBy('tanggal_asesmen', 'desc')->paginate(10)->withQueryString();

        return view('talent.asesmen.index', compact('assessments', 'search'));
    }

    /**
     * Form Tambah Hasil Asesmen Baru
     */
    public function asesmenCreate()
    {
        $user = Auth::user();
        if (!$user->canManageTalentManagement()) {
            abort(403, 'Akses ditolak.');
        }

        $pegawais = \App\Support\DukOrdering::sort(
            Pegawai::with(\App\Support\DukOrdering::LIGHT_RELATIONS)->where('status_pegawai', 'Aktif')->hanyaAsn()->get(),
            true
        );

        return view('talent.asesmen.create', compact('pegawais'));
    }

    /**
     * Simpan Data Asesmen Baru & Auto Refresh Kalkulasi Talenta Pegawai
     */
    public function storeAsesmen(Request $request)
    {
        $user = Auth::user();
        if (!$user->canManageTalentManagement()) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'pegawai_id'              => 'required|exists:pegawai,id',
            'tanggal_asesmen'         => 'required|date',
            'nomor_surat'             => 'nullable|string|max:100',
            'lembaga_penyelenggara'   => 'required|string|max:150',
            'metode_asesmen'          => 'required|string|max:150',
            'skor_manajerial'         => 'nullable|numeric|between:0,100',
            'skor_sosio_kultural'     => 'nullable|numeric|between:0,100',
            'skor_teknis'             => 'nullable|numeric|between:0,100',
            'skor_potensi'            => 'nullable|numeric|between:0,100',
            'skor_total'              => 'required|numeric|between:0,100',
            'kategori_kelayakan'      => 'required|string|max:50',
            'ringkasan_kompetensi'    => 'nullable|string',
            'rekomendasi_pengembangan'=> 'nullable|string',
            'file_laporan'            => 'nullable|file|mimes:pdf,jpg,png|max:5120',
        ]);

        if ($request->hasFile('file_laporan')) {
            $path = $request->file('file_laporan')->store('talent_assessments', 'private');
            $validated['file_laporan'] = $path;
        }

        $validated['created_by'] = $user->id;

        $assessment = TalentAssessment::create($validated);

        // Langsung refresh nilai talenta pegawai untuk tahun asesmen tersebut & tahun berjalan
        $pegawai = Pegawai::findOrFail($validated['pegawai_id']);
        $year = (int) date('Y', strtotime($validated['tanggal_asesmen']));
        $this->scoringService->syncIfEligibleAsn($pegawai, $year);
        Cache::forget("talent_summary_{$year}");
        $currentYear = (int) date('Y');
        if ($currentYear !== $year) {
            $this->scoringService->syncIfEligibleAsn($pegawai, $currentYear);
            Cache::forget("talent_summary_{$currentYear}");
        }

        ActivityLoggerService::logCreate(
            'TalentAssessment',
            $assessment->id,
            "Menyimpan asesmen kompetensi {$pegawai->nama} (Skor Total: {$assessment->skor_total}, Kategori: {$assessment->kategori_kelayakan})",
            [
                'pegawai_id'         => $pegawai->id,
                'tanggal_asesmen'    => $assessment->tanggal_asesmen,
                'skor_total'         => $assessment->skor_total,
                'kategori_kelayakan' => $assessment->kategori_kelayakan,
            ]
        );

        return redirect()->route('manajemen-talenta.asesmen.index')
            ->with('success', 'Data hasil asesmen berhasil disimpan dan posisi talenta pegawai telah dikalkulasi ulang.');
    }

    /**
     * Hapus Data Asesmen
     */
    public function destroyAsesmen(TalentAssessment $asesmen)
    {
        $user = Auth::user();
        if (!$user->canManageTalentManagement()) {
            abort(403, 'Akses ditolak.');
        }

        $pegawai = $asesmen->pegawai;
        $year = (int) date('Y', strtotime($asesmen->tanggal_asesmen));
        $asesmenId = $asesmen->id;
        $pegawaiNama = $pegawai?->nama ?? '-';
        $tglAsesmen = $asesmen->tanggal_asesmen;

        if ($asesmen->file_laporan && Storage::disk('private')->exists($asesmen->file_laporan)) {
            Storage::disk('private')->delete($asesmen->file_laporan);
        }

        $asesmen->delete();

        // Refresh kalkulasi
        if ($pegawai) {
            $this->scoringService->syncIfEligibleAsn($pegawai, $year);
            Cache::forget("talent_summary_{$year}");
            $currentYear = (int) date('Y');
            if ($currentYear !== $year) {
                $this->scoringService->syncIfEligibleAsn($pegawai, $currentYear);
                Cache::forget("talent_summary_{$currentYear}");
            }
        }

        ActivityLoggerService::logDelete(
            'TalentAssessment',
            $asesmenId,
            "Menghapus data asesmen #{$asesmenId} ({$pegawaiNama}, tgl {$tglAsesmen})"
        );

        return back()->with('success', 'Data asesmen berhasil dihapus.');
    }

    /**
     * Dashboard Rencana Suksesi Jabatan (Succession Planning Overview)
     */
    public function suksesiIndex(Request $request)
    {
        $user = Auth::user();
        if (!$user->canAccessTalentManagement()) {
            abort(403, 'Akses terbatas untuk pimpinan dan tim manajemen kepegawaian.');
        }

        $tahun = (int) ($request->input('tahun', date('Y')));
        $unitKerjaId = $request->input('unit_kerja_id');
        $prioritas = $request->input('prioritas'); // 'kritis', 'pensiun', 'lowong'

        // Daftar Jabatan di Fakultas beserta Anjab, SKJ, Inkumben, dan Rencana Suksesi
        $queryJabatan = Jabatan::with([
            'unitKerja',
            'analisisJabatan.uraianTugas',
            'standarKompetensi',
            'pegawai' => function ($q) {
                $q->where('status_pegawai', 'Aktif')->with('golongan');
            },
            'successionPlans' => function ($q) use ($tahun) {
                $q->where('tahun', $tahun)->with([
                    'pegawai.golongan',
                    'pegawai.jabatan',
                    'pegawai.unitKerja',
                    'jabatanTarget.unitKerja',
                ]);
            },
        ]);

        if ($unitKerjaId) {
            $queryJabatan->where('unit_kerja_id', $unitKerjaId);
        }

        $now = \Carbon\Carbon::now();
        $jabatansAll = $queryJabatan->get()->map(function ($jab) use ($now) {
            $anjab = $jab->analisisJabatan;
            $bezetting = $jab->pegawai->count();
            $kebutuhan = ($anjab && $anjab->is_abk_calculated) ? $anjab->formasi_pembulatan : 1;
            $selisihAbk = ($anjab && $anjab->is_abk_calculated) ? ($bezetting - $kebutuhan) : 0;

            $pensiun1Thn = 0;
            $pensiun3Thn = 0;
            $pensiunList = [];

            foreach ($jab->pegawai as $peg) {
                $tglPensiun = $peg->tanggal_pensiun_calculated;
                if (!$tglPensiun && $peg->tanggal_lahir) {
                    $bup = $peg->batas_usia_pensiun ?: ($peg->isDosen() ? 65 : 58);
                    $tglPensiun = \Carbon\Carbon::parse($peg->tanggal_lahir)->addYears($bup);
                }

                if ($tglPensiun) {
                    $sisaBulan = (int) $now->diffInMonths($tglPensiun, false);
                    if ($sisaBulan <= 12 && $sisaBulan >= -6) {
                        $pensiun1Thn++;
                        $pensiunList[] = [
                            'nama'        => $peg->nama_lengkap ?? $peg->nama,
                            'sisa_bulan'  => max(0, $sisaBulan),
                            'tgl_pensiun' => $tglPensiun->format('d/m/Y'),
                        ];
                    } elseif ($sisaBulan > 12 && $sisaBulan <= 36) {
                        $pensiun3Thn++;
                    }
                }
            }

            $jab->bezetting_riil = $bezetting;
            $jab->kebutuhan_abk = $kebutuhan;
            $jab->selisih_abk = $selisihAbk;
            $jab->is_lowong_atau_defisit = ($bezetting === 0 || $selisihAbk < 0);
            $jab->pensiun_1_thn = $pensiun1Thn;
            $jab->pensiun_3_thn = $pensiun3Thn;
            $jab->pensiun_alerts = $pensiunList;
            $jab->is_kritis_suksesi = ($jab->is_lowong_atau_defisit || $pensiun1Thn > 0);

            return $jab;
        })->sortByDesc(function ($j) {
            return ($j->is_kritis_suksesi ? 10000 : 0) + $j->hierarchy_order;
        })->values();

        $jabatanKritisCount = $jabatansAll->where('is_kritis_suksesi', true)->count();

        if ($prioritas === 'kritis') {
            $jabatansAll = $jabatansAll->where('is_kritis_suksesi', true)->values();
        } elseif ($prioritas === 'pensiun') {
            $jabatansAll = $jabatansAll->filter(fn ($j) => $j->pensiun_1_thn > 0 || $j->pensiun_3_thn > 0)->values();
        } elseif ($prioritas === 'lowong') {
            $jabatansAll = $jabatansAll->where('is_lowong_atau_defisit', true)->values();
        }

        $page = max(1, (int) $request->input('page', 1));
        $jabatans = new \Illuminate\Pagination\LengthAwarePaginator(
            $jabatansAll->forPage($page, 10)->values(),
            $jabatansAll->count(),
            10,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $unitKerjas = UnitKerja::orderBy('nama_unit')->get();
        $availableYears = range(date('Y'), date('Y') - 4);

        // Rekap Statistik Suksesi
        $totalNominasi = SuccessionPlan::where('tahun', $tahun)->count();
        $readyNowCount = SuccessionPlan::where('tahun', $tahun)->where('status_kesiapan', 'Siap Sekarang')->count();

        return view('talent.suksesi.index', compact(
            'jabatans',
            'tahun',
            'unitKerjaId',
            'prioritas',
            'unitKerjas',
            'availableYears',
            'totalNominasi',
            'readyNowCount',
            'jabatanKritisCount'
        ));
    }

    /**
     * Detail Job Matching & Gap Analysis Kandidat Suksesi untuk Jabatan Target Tertentu
     */
    public function suksesiJabatan(Jabatan $jabatan, Request $request, SuccessionMatchingService $matchingService)
    {
        $user = Auth::user();
        if (!$user->canAccessTalentManagement()) {
            abort(403, 'Akses terbatas untuk pimpinan dan tim manajemen kepegawaian.');
        }

        $tahun = (int) ($request->input('tahun', date('Y')));

        // Pastikan talent mapping tahun ini sudah tersedia
        if (!TalentMapping::where('tahun', $tahun)->exists()) {
            $this->scoringService->batchCalculate($tahun);
        }

        $jabatan->loadMissing(['unitKerja', 'analisisJabatan', 'standarKompetensi']);
        $candidates = $matchingService->findCandidatePool($jabatan, $tahun);

        $existingPlans = SuccessionPlan::with([
            'pegawai.jabatan',
            'pegawai.unitKerja',
            'jabatanTarget.unitKerja',
        ])
            ->where('jabatan_target_id', $jabatan->id)
            ->where('tahun', $tahun)
            ->orderBy('peringkat_prioritas')
            ->get();

        $incumbents = $jabatan->pegawai()->where('status_pegawai', 'Aktif')->get();
        $anjab = $jabatan->analisisJabatan;

        return view('talent.suksesi.show', compact('jabatan', 'candidates', 'existingPlans', 'incumbents', 'anjab', 'tahun'));
    }

    /**
     * Simpan Penetapan Nominasi Kandidat Suksesi ke Jabatan Target
     */
    public function storeSuksesiNominasi(Request $request, SuccessionMatchingService $matchingService)
    {
        $user = Auth::user();
        if (!$user->canManageTalentManagement()) {
            abort(403, 'Akses ditolak. Hanya Komite Talenta yang dapat menetapkan nominasi suksesi.');
        }

        $validated = $request->validate([
            'jabatan_target_id'   => 'required|exists:jabatan,id',
            'pegawai_id'          => 'required|exists:pegawai,id',
            'tahun'               => 'required|integer',
            'peringkat_prioritas' => 'required|integer|min:1|max:10',
            'status_kesiapan'     => 'required|in:Siap Sekarang,Siap 1-2 Tahun,Potensial Jangka Panjang',
            'status_nominasi'     => 'required|in:Kandidat Terpilih,Dalam Seleksi,Ditetapkan PPK,Batal',
            'catatan_komite'      => 'nullable|string|max:1000',
        ]);

        $jabatan = Jabatan::findOrFail($validated['jabatan_target_id']);
        $pegawai = Pegawai::findOrFail($validated['pegawai_id']);

        // Dapatkan mapping talenta
        $mapping = TalentMapping::where('pegawai_id', $pegawai->id)
            ->where('tahun', $validated['tahun'])
            ->first();

        if (!$mapping) {
            $mapping = $this->scoringService->syncIfEligibleAsn($pegawai, $validated['tahun']);
            if (!$mapping) {
                return back()->with('error', "Pegawai {$pegawai->nama} bukan ASN aktif yang memenuhi syarat untuk dinominasikan dalam Rencana Suksesi.");
            }
        }

        $matchResult = $matchingService->calculateMatchScore($pegawai, $mapping, $jabatan, $jabatan->analisisJabatan);

        $plan = SuccessionPlan::updateOrCreate(
            [
                'jabatan_target_id' => $validated['jabatan_target_id'],
                'pegawai_id'        => $validated['pegawai_id'],
                'tahun'             => $validated['tahun'],
            ],
            [
                'peringkat_prioritas' => $validated['peringkat_prioritas'],
                'match_score'         => $matchResult['total_score'],
                'gap_analysis'        => $matchResult['gap_items'],
                'status_kesiapan'     => $validated['status_kesiapan'],
                'status_nominasi'     => $validated['status_nominasi'],
                'catatan_komite'      => $validated['catatan_komite'],
                'created_by'          => $user->id,
            ]
        );

        Cache::forget('total_succession_plans');

        ActivityLoggerService::log(
            $plan->wasRecentlyCreated ? 'create_suksesi' : 'update_suksesi',
            "Menetapkan nominasi suksesi {$pegawai->nama} untuk jabatan {$jabatan->nama_jabatan} (Status: {$plan->status_nominasi}, Fit: {$plan->match_score}%)",
            'SuccessionPlan',
            $plan->id,
            [
                'jabatan_target_id'   => $jabatan->id,
                'pegawai_id'          => $pegawai->id,
                'tahun'               => $plan->tahun,
                'peringkat_prioritas' => $plan->peringkat_prioritas,
                'status_kesiapan'     => $plan->status_kesiapan,
                'status_nominasi'     => $plan->status_nominasi,
                'match_score'         => $plan->match_score,
            ]
        );

        return back()->with('success', "Pegawai {$pegawai->nama} berhasil ditetapkan ke dalam Rencana Suksesi Jabatan {$jabatan->nama_jabatan}.");
    }

    /**
     * Hapus / Batalkan Nominasi Suksesi
     */
    public function destroySuksesiNominasi(SuccessionPlan $plan)
    {
        $user = Auth::user();
        if (!$user->canManageTalentManagement()) {
            abort(403, 'Akses ditolak.');
        }

        $plan->loadMissing(['pegawai', 'jabatanTarget']);
        $planId = $plan->id;
        $pegawaiNama = $plan->pegawai?->nama ?? '-';
        $jabatanNama = $plan->jabatanTarget?->nama_jabatan ?? '-';

        $plan->delete();
        Cache::forget('total_succession_plans');

        ActivityLoggerService::logDelete(
            'SuccessionPlan',
            $planId,
            "Menghapus/membatalkan nominasi suksesi #{$planId} ({$pegawaiNama} -> {$jabatanNama})"
        );

        return back()->with('success', 'Nominasi kandidat suksesi berhasil dihapus.');
    }

    /**
     * Simulasi Job Fit & Head-to-Head Comparison Kandidat Suksesi
     */
    public function komparasiKandidat(Jabatan $jabatan, Request $request, SuccessionMatchingService $matchingService)
    {
        $user = Auth::user();
        if (!$user->canAccessTalentManagement()) {
            abort(403, 'Akses terbatas untuk pimpinan dan tim manajemen kepegawaian.');
        }

        $tahun = (int) ($request->input('tahun', date('Y')));
        $candidateIds = $request->input('candidate_ids', []);

        // Pastikan kalkulasi talent mapping tahun ini tersedia
        if (!TalentMapping::where('tahun', $tahun)->exists()) {
            $this->scoringService->batchCalculate($tahun);
        }

        $jabatan->loadMissing(['unitKerja', 'analisisJabatan', 'standarKompetensi']);
        $allPool = $matchingService->findCandidatePool($jabatan, $tahun);

        if (!empty($candidateIds)) {
            $candidateIdsArray = is_array($candidateIds) ? $candidateIds : explode(',', (string) $candidateIds);
            $selectedCandidates = $allPool->filter(fn($c) => in_array($c->pegawai->id, $candidateIdsArray))->values();
            if ($selectedCandidates->isEmpty()) {
                $selectedCandidates = $allPool->take(3);
            }
        } else {
            $selectedCandidates = $allPool->take(3);
        }

        // Muat data relasi tambahan untuk perbandingan komparatif
        foreach ($selectedCandidates as $cand) {
            $cand->pegawai->load([
                'riwayatSkp' => fn($q) => $q->orderBy('tahun', 'desc')->take(2),
                'riwayatDiklat' => fn($q) => $q->orderBy('tanggal_selesai', 'desc'),
                'talentAssessments' => fn($q) => $q->orderBy('tanggal_asesmen', 'desc')->take(1),
                'riwayatJabatan' => fn($q) => $q->orderBy('tmt_jabatan', 'desc')->take(3),
            ]);
            $cand->total_jp = $this->scoringService->getTotalJpForYear($cand->pegawai, $tahun);
            $cand->latest_assessment = $cand->pegawai->talentAssessments->first();
        }

        $anjab = $jabatan->analisisJabatan;

        return view('talent.suksesi.komparasi', compact('jabatan', 'selectedCandidates', 'allPool', 'anjab', 'tahun'));
    }

    /**
     * Dashboard Rencana Pengembangan Kompetensi Individu (IDP - Hak 20 JP Pegawai ASN)
     */
    public function idpIndex(Request $request)
    {
        $user = Auth::user();
        if (!$user->canAccessTalentManagement()) {
            abort(403, 'Akses terbatas untuk pimpinan dan tim manajemen kepegawaian.');
        }

        $tahun = (int) ($request->input('tahun', date('Y')));
        $unitKerjaId = $request->input('unit_kerja_id');
        $statusJp = $request->input('status_jp'); // 'memenuhi', 'kurang'
        $search = $request->input('search');

        $query = Pegawai::with(['jabatan', 'unitKerja', 'golongan', 'riwayatDiklat', 'talentMappings' => function ($q) use ($tahun) {
            $q->where('tahun', $tahun);
        }])->where('status_pegawai', 'Aktif')->hanyaAsn();

        if ($unitKerjaId) {
            $query->where('unit_kerja_id', $unitKerjaId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        $allPegawais = \App\Support\DukOrdering::sort($query->get(), true);

        // Hitung pemenuhan 20 JP khusus untuk tahun evaluasi ($tahun) sesuai PP No. 11/2017 jo. PP No. 17/2020
        $pegawaiList = $allPegawais->map(function ($peg) use ($tahun) {
            $totalJp = $this->scoringService->getTotalJpForYear($peg, $tahun);
            $targetJp = 20;
            $sisaJp = max(0, $targetJp - $totalJp);
            $persen = min(100, round(($totalJp / $targetJp) * 100));
            $isMemenuhi = $totalJp >= $targetJp;

            $mapping = $peg->talentMappings->first();
            $kuadranBox = $mapping?->kuadran_box ?? 5;

            // Rekomendasi program pelatihan berdasarkan kuadran 9-kotak
            $rekomendasi = match (true) {
                $kuadranBox >= 8 => 'Pelatihan Kepemimpinan Nasional/Administrator (PKN/PKA) & Strategic Thinking',
                $kuadranBox === 7 => 'Executive Coaching, Manajemen Perubahan & Kepemimpinan Pengawas (PKP)',
                $kuadranBox >= 5 => 'Pelatihan Kompetensi Teknis Fungsional Keperawatan & Sertifikasi Keahlian',
                default => 'Pelatihan Dasar Teknis, Bimbingan Sikap Kerja, & Peningkatan Kinerja Tugas Pokok',
            };

            return [
                'pegawai' => $peg,
                'total_jp' => $totalJp,
                'sisa_jp' => $sisaJp,
                'persen' => $persen,
                'is_memenuhi' => $isMemenuhi,
                'kuadran_box' => $kuadranBox,
                'box_name' => $mapping?->box_name ?? 'Kotak 5',
                'rekomendasi' => $rekomendasi,
            ];
        });

        // Agregasi Statistik Tahun Evaluasi ($tahun)
        $totalPegawai = $pegawaiList->count();
        $totalMemenuhi = $pegawaiList->where('is_memenuhi', true)->count();
        $totalKurang = $totalPegawai - $totalMemenuhi;
        $totalJpSemua = $pegawaiList->sum('total_jp');
        $rataRataJp = $totalPegawai > 0 ? round($totalJpSemua / $totalPegawai, 1) : 0;

        if ($statusJp === 'memenuhi') {
            $pegawaiList = $pegawaiList->filter(fn($p) => $p['is_memenuhi'])->values();
        } elseif ($statusJp === 'kurang') {
            $pegawaiList = $pegawaiList->filter(fn($p) => !$p['is_memenuhi'])->values();
        }

        $page = max(1, (int) $request->input('page', 1));
        $pegawaiList = new \Illuminate\Pagination\LengthAwarePaginator(
            $pegawaiList->forPage($page, 10)->values(),
            $pegawaiList->count(),
            10,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $unitKerjas = UnitKerja::orderBy('nama_unit')->get();

        return view('talent.idp.index', compact(
            'pegawaiList',
            'tahun',
            'unitKerjaId',
            'statusJp',
            'search',
            'unitKerjas',
            'totalPegawai',
            'totalMemenuhi',
            'totalKurang',
            'rataRataJp'
        ));
    }

    /**
     * Detail Rencana Pengembangan Kompetensi Individu Pegawai (IDP Roadmap)
     */
    public function idpDetail(Pegawai $pegawai, Request $request)
    {
        $user = Auth::user();
        if (!$user->canAccessTalentManagement()) {
            abort(403, 'Akses terbatas untuk pimpinan dan tim manajemen kepegawaian.');
        }

        $tahun = (int) ($request->input('tahun', date('Y')));
        $pegawai->load(['jabatan', 'unitKerja', 'golongan', 'riwayatDiklat' => fn($q) => $q->orderBy('tanggal_selesai', 'desc'), 'talentAssessments']);

        $mapping = TalentMapping::where('pegawai_id', $pegawai->id)->where('tahun', $tahun)->first();
        if (!$mapping) {
            $mapping = $this->scoringService->syncIfEligibleAsn($pegawai, $tahun);
            if (!$mapping) {
                return redirect()->route('manajemen-talenta.idp.index', ['tahun' => $tahun])
                    ->with('error', "Pegawai {$pegawai->nama} bukan ASN aktif sehingga tidak termasuk populasi IDP & Matriks 9-Kotak Talenta ASN.");
            }
        }

        $totalJp = $this->scoringService->getTotalJpForYear($pegawai, $tahun);
        $targetJp = 20;
        $sisaJp = max(0, $targetJp - $totalJp);
        $persen = min(100, round(($totalJp / $targetJp) * 100));

        return view('talent.idp.show', compact('pegawai', 'mapping', 'tahun', 'totalJp', 'targetJp', 'sisaJp', 'persen'));
    }

    /**
     * Dashboard Sidang Komite Talenta & Penetapan Talent Pool Resmi
     */
    public function sidangKomiteIndex(Request $request)
    {
        $user = Auth::user();
        if (!$user->canAccessTalentManagement()) {
            abort(403, 'Akses terbatas untuk pimpinan dan tim manajemen kepegawaian.');
        }

        $tahun = (int) ($request->input('tahun', date('Y')));
        $statusValidasi = $request->input('status_validasi');

        // Pastikan snapshot mapping tersedia
        if (!TalentMapping::where('tahun', $tahun)->exists()) {
            $this->scoringService->batchCalculate($tahun);
        }

        $poolBoxes = TalentScoringService::TALENT_POOL_BOXES;

        $query = TalentMapping::with(['pegawai.jabatan', 'pegawai.unitKerja', 'pegawai.golongan'])
            ->where('tahun', $tahun)
            ->whereIn('kuadran_box', $poolBoxes)
            ->whereHas('pegawai', fn ($q) => $q->where('status_pegawai', 'Aktif')->hanyaAsn());

        if ($statusValidasi) {
            $query->where('status_validasi', $statusValidasi);
        }

        $talentPoolCandidates = $query->orderBy('kuadran_box', 'desc')
            ->orderBy('sumbu_kinerja_nilai', 'desc')
            ->get();

        $successionPlans = SuccessionPlan::with(['jabatanTarget.unitKerja', 'pegawai.golongan'])
            ->where('tahun', $tahun)
            ->orderBy('peringkat_prioritas')
            ->get();

        // Rekap status
        $basePoolQuery = fn () => TalentMapping::where('tahun', $tahun)
            ->whereIn('kuadran_box', $poolBoxes)
            ->whereHas('pegawai', fn ($q) => $q->where('status_pegawai', 'Aktif')->hanyaAsn());

        $totalKandidat = $basePoolQuery()->count();
        $totalDitetapkan = $basePoolQuery()->where('status_validasi', 'Ditetapkan PPK')->count();
        $totalDitinjau = $basePoolQuery()->where('status_validasi', 'Ditinjau Komite')->count();
        $totalDraft = $basePoolQuery()->where('status_validasi', 'Draft')->count();

        return view('talent.sidang_komite', compact(
            'talentPoolCandidates',
            'successionPlans',
            'tahun',
            'statusValidasi',
            'totalKandidat',
            'totalDitetapkan',
            'totalDitinjau',
            'totalDraft'
        ));
    }

    /**
     * Simpan Keputusan Sidang Komite Talenta
     */
    public function tetapkanSidangKomite(Request $request)
    {
        $user = Auth::user();
        if (!$user->canManageTalentManagement()) {
            abort(403, 'Akses ditolak. Hanya Dewan Komite Talenta yang dapat menetapkan keputusan.');
        }

        $validated = $request->validate([
            'mapping_ids'      => 'required|array|min:1',
            'mapping_ids.*'    => 'exists:talent_mappings,id',
            'status_validasi'  => 'required|in:Draft,Ditinjau Komite,Ditetapkan PPK',
            'catatan_komite'   => 'nullable|string|max:1000',
        ]);

        $years = TalentMapping::whereIn('id', $validated['mapping_ids'])->pluck('tahun')->unique();

        TalentMapping::whereIn('id', $validated['mapping_ids'])->update([
            'status_validasi' => $validated['status_validasi'],
            'catatan_komite'  => $validated['catatan_komite'] ?? 'Disetujui dalam Sidang Komite Talenta Fakultas Keperawatan UNRI.',
            'validated_by'    => $user->id,
            'validated_at'    => now(),
        ]);

        foreach ($years as $y) {
            Cache::forget("talent_summary_{$y}");
        }

        ActivityLoggerService::log(
            'sidang_komite_tetapkan',
            'Penetapan Sidang Komite Talenta: ' . count($validated['mapping_ids']) . " kandidat diubah statusnya menjadi '{$validated['status_validasi']}'",
            'TalentMapping',
            null,
            [
                'mapping_ids_count' => count($validated['mapping_ids']),
                'tahun_list'        => $years->values()->all(),
                'status_validasi'   => $validated['status_validasi'],
            ]
        );

        return back()->with('success', count($validated['mapping_ids']) . " kandidat talent pool berhasil diperbarui statusnya menjadi '{$validated['status_validasi']}'.");
    }

    /**
     * Cetak Berita Acara Rapat Komite Talenta & Penetapan Talent Pool Resmi
     */
    public function cetakBeritaAcara(Request $request)
    {
        $user = Auth::user();
        if (!$user->canAccessTalentManagement()) {
            abort(403, 'Akses terbatas untuk pimpinan dan tim manajemen kepegawaian.');
        }

        $tahun = (int) ($request->input('tahun', date('Y')));
        $poolBoxes = TalentScoringService::TALENT_POOL_BOXES;

        $talentPool = TalentMapping::with(['pegawai.jabatan', 'pegawai.unitKerja', 'pegawai.golongan'])
            ->where('tahun', $tahun)
            ->whereIn('kuadran_box', $poolBoxes)
            ->whereHas('pegawai', fn ($q) => $q->where('status_pegawai', 'Aktif')->hanyaAsn())
            ->where('status_validasi', 'Ditetapkan PPK')
            ->orderBy('kuadran_box', 'desc')
            ->orderBy('sumbu_kinerja_nilai', 'desc')
            ->get();

        if ($talentPool->isEmpty()) {
            $talentPool = TalentMapping::with(['pegawai.jabatan', 'pegawai.unitKerja', 'pegawai.golongan'])
                ->where('tahun', $tahun)
                ->whereIn('kuadran_box', $poolBoxes)
                ->whereHas('pegawai', fn ($q) => $q->where('status_pegawai', 'Aktif')->hanyaAsn())
                ->orderBy('kuadran_box', 'desc')
                ->get();
        }

        $successionPlans = SuccessionPlan::with(['jabatanTarget.unitKerja', 'pegawai.golongan', 'pegawai.jabatan'])
            ->where('tahun', $tahun)
            ->orderBy('peringkat_prioritas')
            ->get();

        $watermarkService = app(\App\Services\DocumentWatermarkService::class);
        $verifyCode = $watermarkService->generateVerificationCode('Berita Acara Sidang Komite Talenta', 'BA-TALENTA/' . $tahun . '/' . date('Ymd'), 'Fakultas Keperawatan UNRI');
        $verifyUrl = route('verify.document', ['code' => $verifyCode]);
        $qrCodeDataUri = \App\Services\QrCodeService::generateDataUri($verifyUrl);

        return view('talent.berita_acara_print', compact('talentPool', 'successionPlans', 'tahun', 'verifyCode', 'verifyUrl', 'qrCodeDataUri'));
    }
}

