<?php

namespace App\Http\Controllers;

use App\Models\AnalisisJabatan;
use App\Models\Attendance;
use App\Models\Jabatan;
use App\Models\KelompokPenugasan;
use App\Models\LayananSurat;
use App\Models\Logbook;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanJabatan;
use App\Models\PengajuanKarir;
use App\Models\RiwayatStrSip;
use App\Models\SuccessionPlan;
use App\Models\TalentMapping;
use App\Models\TugasBelajar;
use App\Models\UsulanSatyalancana;
use App\Services\ApprovalHierarchyService;
use App\Services\DashboardService;
use App\Services\LogbookService;
use App\Services\PegawaiCompletenessService;
use App\Services\SatyalancanaService;
use App\Services\TalentScoringService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    protected DashboardService $dashboardService;

    // Dependency Injection DashboardService
    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /**
     * Menampilkan Halaman Utama Dashboard
     */
    public function index(): View
    {
        $user = Auth::user();
        $isManagerial = $user->shouldShowManagerialDashboard();

        $data = [
            'statistik'           => $isManagerial ? $this->dashboardService->statistics() : [],
            'reminder'            => $isManagerial ? $this->dashboardService->reminder() : [],
            'activePenugasanCount'=> 34,
        ];

        try {
            $data['activePenugasanCount'] = Cache::remember('dashboard_penugasan_summary', 600, function () {
                return KelompokPenugasan::where('is_active', true)->count();
            });
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Dashboard penugasan summary error: ' . $e->getMessage());
        }

        // Cek identitas & peran user (eksklusif sesuai tahapan wewenang masing-masing)
        $isDekan   = $user->isDekan();
        $isWadek1  = $user->isWadek1();
        $isWadek2  = $user->isWadek2();
        $isWadek3  = $user->isWadek3();
        $isKabag   = $user->isKabagUmum();
        $isPokja   = $user->isKaPokjaKepeg();
        $isKajur   = $user->isKajur();
        $isSekjur  = $user->isSekjur();
        $isAdmin   = $user->isScreeningAdmin();
        $isAtasan  = $user->isAtasan() || $user->hasRole('pimpinan') || $user->canAccessExecutiveKepegawaianMenus();

        $data['isAdmin']   = $isAdmin;
        $data['isAtasan']  = $isAtasan;
        $data['isDekan']   = $isDekan;
        $data['isWadek1']  = $isWadek1;
        $data['isWadek2']  = $isWadek2;
        $data['isWadek3']  = $isWadek3;
        $data['isKabag']   = $isKabag;
        $data['isPokja']   = $isPokja;
        $data['isKajur']   = $isKajur;
        $data['isSekjur']  = $isSekjur;

        // Ambil data profil pegawai yang login (baik pegawai mandiri maupun pejabat/admin)
        $pegawaiId = $user->pegawai_id;
        if (!$pegawaiId) {
            $p = Pegawai::where('email', $user->email)->orWhere('nip', $user->name)->first();
            $pegawaiId = $p?->id;
        }

        if ($pegawaiId) {
            $myPegawai = Pegawai::with(['unitKerja', 'jabatan', 'golongan', 'riwayatStrSip', 'riwayatPendidikan', 'riwayatDiklat', 'riwayatSkp'])->find($pegawaiId);
            if ($myPegawai) {
                $user->setRelation('pegawai', $myPegawai);
            }
            $myCuti = PengajuanCuti::where('pegawai_id', $pegawaiId)->latest()->take(5)->get();

            $data['myPegawai']        = $myPegawai;
            $data['myCuti']           = $myCuti;
            $data['completenessData'] = PegawaiCompletenessService::calculate($myPegawai);

            // Tambahan data E-Logbook & Presensi Mandiri
            $logbookService = app(LogbookService::class);
            $now = Carbon::now('Asia/Jakarta');
            $data['myLogbookStats'] = $logbookService->getPegawaiStatistics($pegawaiId, $now->month, $now->year);
            $data['myRecentLogbooks'] = Logbook::where('pegawai_id', $pegawaiId)->latest('tanggal')->latest('jam_mulai')->take(4)->get();

            // Status Kuadran Talenta Mandiri (PermenPAN-RB No. 3/2020)
            $data['myTalentMapping'] = TalentMapping::where('pegawai_id', $pegawaiId)
                ->orderByDesc('tahun')
                ->first();

            // 🌟 DATA LAYANAN & USULAN AKTIF PEGAWAI MANDIRI 🌟
            $data['myLayananSurat']   = LayananSurat::where('pegawai_id', $pegawaiId)->latest()->take(5)->get();
            $data['myPengajuanKarir'] = PengajuanKarir::with(['golonganLama', 'golonganTujuan'])->where('pegawai_id', $pegawaiId)->latest()->take(5)->get();
            $data['mySatyalancana']   = UsulanSatyalancana::where('pegawai_id', $pegawaiId)->latest()->take(5)->get();
        }

        // Aksi Atasan (dipakai di Meja Verifikasi Atasan Langsung Non-Manajerial maupun Dashboard Manajerial)
        if ($isAdmin || $isAtasan) {
            $now = Carbon::now('Asia/Jakarta');
            $bawahanIds = (!$isAdmin && $isAtasan) ? $user->getBawahanIds() : null;
            $hierarchyService = app(ApprovalHierarchyService::class);

            try {
                $data['pendingCutiCount'] = $hierarchyService->countPendingCutiForUser($user);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Dashboard pending cuti count error: ' . $e->getMessage());
                $data['pendingCutiCount'] = 0;
            }

            try {
                $logbookQuery = Logbook::where('status', Logbook::STATUS_DIAJUKAN);
                if ($bawahanIds !== null) {
                    $logbookQuery->whereIn('pegawai_id', $bawahanIds);
                }
                $data['pendingLogbookCount'] = $logbookQuery->count();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Dashboard pending logbook count error: ' . $e->getMessage());
                $data['pendingLogbookCount'] = 0;
            }

            if ($isManagerial) {
                try {
                    $presensiPegawaiIds = $hierarchyService->getScopedPresensiPegawaiIds($user);
                    $attQuery = Attendance::whereDate('attendance_date', $now->toDateString());
                    if ($presensiPegawaiIds !== null) {
                        $attQuery->whereHas('user', fn ($q) => $q->whereIn('pegawai_id', $presensiPegawaiIds));
                    }
                    $data['todayPresentCount'] = $attQuery->count();
                    $data['adminLogbookStats'] = app(LogbookService::class)->getAdminStatistics($now->month, $now->year, null, $bawahanIds);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Dashboard logbook/attendance stats error: ' . $e->getMessage());
                    $data['todayPresentCount'] = 0;
                    $data['adminLogbookStats'] = [];
                }
            }
        }

        // Blok khusus Dashboard Manajerial (Admin & Pejabat Eksekutif Kepegawaian)
        if ($isManagerial) {
            $now = Carbon::now('Asia/Jakarta');

            // 🎓 DATA KHUSUS WAKIL DEKAN I (AKADEMIK, DOSEN, NIDN & TUBEL)
            if ($isWadek1 || $isDekan || $isAdmin) {
                try {
                    $data['akademikStats'] = Cache::remember('dashboard_akademik_stats', 300, function () {
                        $nowJkt = Carbon::now('Asia/Jakarta');
                        $totalDosen = Pegawai::aktif()->dosen()->count();
                        $withNidn = Pegawai::aktif()->dosen()
                            ->whereNotNull('nidn_nuptk')
                            ->where('nidn_nuptk', '!=', '')
                            ->count();
                        $withoutNidn = max(0, $totalDosen - $withNidn);
                        $tubelAktif = TugasBelajar::whereIn('status_studi', ['Aktif', 'aktif', 'Sedang Studi', 'Perpanjangan'])->count();
                        $strExpiring = RiwayatStrSip::where('is_seumur_hidup', false)
                            ->whereNotNull('tanggal_berakhir')
                            ->whereBetween('tanggal_berakhir', [$nowJkt->copy()->startOfDay(), $nowJkt->copy()->addMonths(6)->endOfDay()])
                            ->whereHas('pegawai', fn ($q) => $q->aktif()->dosen())
                            ->count();
                        return [
                            'totalDosen'  => $totalDosen,
                            'withNidn'    => $withNidn,
                            'withoutNidn' => $withoutNidn,
                            'tubelAktif'  => $tubelAktif,
                            'strExpiring' => $strExpiring,
                        ];
                    });
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Dashboard akademik stats error: ' . $e->getMessage());
                    $data['akademikStats'] = [
                        'totalDosen'  => 0,
                        'withNidn'    => 0,
                        'withoutNidn' => 0,
                        'tubelAktif'  => 0,
                        'strExpiring' => 0,
                    ];
                }
            }

            // 🏛️ DATA KHUSUS KAJUR & SEKJUR (MONITORING DOSEN JURUSAN & KINERJA)
            if ($isKajur || $isSekjur) {
                try {
                    $bawahanIds = $user->getBawahanIds();
                    $unitKerjaId = $user->pegawai?->unit_kerja_id;
                    $unitKerjaUser = $user->pegawai?->unitKerja?->nama_unit ?? 'Jurusan Keperawatan';

                    $dosenJurusanQuery = Pegawai::aktif()->where(function ($q) use ($bawahanIds, $unitKerjaId) {
                        if (!empty($bawahanIds)) {
                            $q->whereIn('id', $bawahanIds);
                        }
                        if ($unitKerjaId) {
                            if (!empty($bawahanIds)) {
                                $q->orWhere('unit_kerja_id', $unitKerjaId);
                            } else {
                                $q->where('unit_kerja_id', $unitKerjaId);
                            }
                        }
                        if (empty($bawahanIds) && !$unitKerjaId) {
                            $q->whereRaw('1 = 0');
                        }
                    });
                    $dosenJurusanIds = $dosenJurusanQuery->pluck('id')->toArray();

                    $nowTgl = Carbon::now('Asia/Jakarta');
                    $logbookDosenBulanIni = empty($dosenJurusanIds)
                        ? []
                        : Logbook::whereIn('pegawai_id', $dosenJurusanIds)
                            ->whereMonth('tanggal', $nowTgl->month)
                            ->whereYear('tanggal', $nowTgl->year)
                            ->distinct('pegawai_id')
                            ->pluck('pegawai_id')
                            ->toArray();

                    $strExpiringCount = empty($dosenJurusanIds)
                        ? 0
                        : RiwayatStrSip::whereIn('pegawai_id', $dosenJurusanIds)
                            ->where('is_seumur_hidup', false)
                            ->whereNotNull('tanggal_berakhir')
                            ->whereBetween('tanggal_berakhir', [$nowTgl->copy()->startOfDay(), $nowTgl->copy()->addMonths(6)->endOfDay()])
                            ->count();

                    $data['jurusanStats'] = [
                        'namaUnit'          => $unitKerjaUser,
                        'totalDosen'        => count($dosenJurusanIds),
                        'sudahLogbookCount' => count($logbookDosenBulanIni),
                        'belumLogbookCount' => max(0, count($dosenJurusanIds) - count($logbookDosenBulanIni)),
                        'pendingLogbook'    => empty($dosenJurusanIds) ? 0 : Logbook::whereIn('pegawai_id', $dosenJurusanIds)->where('status', Logbook::STATUS_DIAJUKAN)->count(),
                        'pendingCuti'       => empty($dosenJurusanIds) ? 0 : PengajuanCuti::whereIn('pegawai_id', $dosenJurusanIds)->whereIn('status', ['Menunggu Persetujuan Atasan', 'Menunggu Persetujuan', 'Menunggu Pertimbangan Atasan'])->count(),
                        'strExpiringCount'  => $strExpiringCount,
                        'recentPendingCuti' => empty($dosenJurusanIds) ? collect() : PengajuanCuti::with('pegawai')->whereIn('pegawai_id', $dosenJurusanIds)->whereIn('status', ['Menunggu Persetujuan Atasan', 'Menunggu Persetujuan', 'Menunggu Pertimbangan Atasan'])->latest()->take(3)->get(),
                    ];
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Dashboard jurusan stats error: ' . $e->getMessage());
                    $data['jurusanStats'] = [
                        'namaUnit'          => 'Jurusan Keperawatan',
                        'totalDosen'        => 0,
                        'sudahLogbookCount' => 0,
                        'belumLogbookCount' => 0,
                        'pendingLogbook'    => 0,
                        'pendingCuti'       => 0,
                        'strExpiringCount'  => 0,
                        'recentPendingCuti' => collect(),
                    ];
                }
            }

            // Ringkasan Eksekutif Analisis Jabatan & Formasi Beban Kerja (Anjab & ABK) - Bebas N+1
            try {
                $existingAbk = Cache::get('dashboard_abk_summary_v2');
                if (is_array($existingAbk) && isset($existingAbk['prioritasDefisit']) && !is_array($existingAbk['prioritasDefisit'])) {
                    Cache::forget('dashboard_abk_summary_v2');
                }
                $data['abkSummary'] = Cache::remember('dashboard_abk_summary_v2', 600, function () {
                    $anjabs = AnalisisJabatan::with(['jabatan', 'unitKerja', 'uraianTugas'])
                        ->get()
                        ->sortByDesc('hierarchy_order')
                        ->values();

                    $unitAnjabByJabatan = [];
                    foreach ($anjabs as $anjabItem) {
                        if ($anjabItem->jabatan_id && $anjabItem->unit_kerja_id) {
                            $unitAnjabByJabatan[(int) $anjabItem->jabatan_id][] = (int) $anjabItem->id;
                        }
                    }

                    $aktifCounts = Pegawai::where('status_pegawai', 'Aktif')
                        ->whereNotNull('jabatan_id')
                        ->selectRaw('jabatan_id, unit_kerja_id, COUNT(*) as total')
                        ->groupBy('jabatan_id', 'unit_kerja_id')
                        ->get();

                    $countByJabatan = [];
                    $countByJabatanUnit = [];
                    foreach ($aktifCounts as $row) {
                        $jId = (int) $row->jabatan_id;
                        $countByJabatan[$jId] = ($countByJabatan[$jId] ?? 0) + (int) $row->total;
                        if ($row->unit_kerja_id !== null) {
                            $countByJabatanUnit[$jId . '_' . (int) $row->unit_kerja_id] = (int) $row->total;
                        }
                    }

                    $totalKebutuhan = 0;
                    $totalBezetting = 0;
                    $totalDefisit = 0;
                    $totalIdeal = 0;
                    $totalLebih = 0;
                    $allAnjabsFormatted = [];

                    foreach ($anjabs as $a) {
                        $jId = (int) ($a->jabatan_id ?? 0);
                        $uId = $a->unit_kerja_id ? (int) $a->unit_kerja_id : null;

                        if ($jId === 0) {
                            $bezetting = 0;
                        } else {
                            $siblings = $unitAnjabByJabatan[$jId] ?? [];
                            $hasSibling = false;
                            foreach ($siblings as $sid) {
                                if ($sid !== (int) $a->id) {
                                    $hasSibling = true;
                                    break;
                                }
                            }
                            if ($uId && $hasSibling) {
                                $bezetting = (int) ($countByJabatanUnit[$jId . '_' . $uId] ?? 0);
                            } else {
                                $bezetting = (int) ($countByJabatan[$jId] ?? 0);
                            }
                        }

                        $isCalculated = $a->is_abk_calculated;
                        $kebutuhan    = (int) $a->formasi_pembulatan;
                        $selisih      = $isCalculated ? ($bezetting - $kebutuhan) : 0;

                        if (!$isCalculated) {
                            $statusLabel = 'Belum Dihitung ABK';
                            $statusColor = 'slate';
                        } elseif ($selisih < 0) {
                            $statusLabel = 'Kurang Pegawai (' . abs($selisih) . ')';
                            $statusColor = 'rose';
                        } elseif ($selisih > 0) {
                            $statusLabel = 'Kelebihan Pegawai (+' . $selisih . ')';
                            $statusColor = 'amber';
                        } else {
                            $statusLabel = 'Ideal / Cukup';
                            $statusColor = 'emerald';
                        }

                        $totalKebutuhan += $kebutuhan;
                        $totalBezetting += $bezetting;

                        if ($isCalculated && $selisih < 0) {
                            $totalDefisit += abs($selisih);
                        } elseif ($isCalculated && $selisih === 0) {
                            $totalIdeal++;
                        } elseif ($isCalculated && $selisih > 0) {
                            $totalLebih += $selisih;
                        }

                        $allAnjabsFormatted[] = [
                            'id'           => $a->id,
                            'jabatan'      => $a->jabatan?->nama_jabatan ?? '-',
                            'unit'         => $a->unitKerja?->nama_unit ?? 'Fakultas Keperawatan',
                            'kelas'        => $a->kelas_jabatan ?? $a->jabatan?->kelas_jabatan ?? '-',
                            'kebutuhan'    => $kebutuhan,
                            'bezetting'    => $bezetting,
                            'selisih'      => $selisih,
                            'status_label' => $statusLabel,
                            'status_color' => $statusColor,
                            'kode_anjab'   => $a->kode_anjab ?? ('ANJAB-' . $a->id),
                            'total_jam'    => $a->total_jam_beban,
                            'is_defisit'   => $isCalculated && $selisih < 0,
                            'is_ideal'     => $isCalculated && $selisih === 0,
                            'is_lebih'     => $isCalculated && $selisih > 0,
                            'url_abk'      => route('abk.edit', $a->id),
                            'url_anjab'    => route('anjab.show', $a->id),
                        ];
                    }

                    $rasioKeterisian = $totalKebutuhan > 0 ? round(($totalBezetting / $totalKebutuhan) * 100, 1) : 0;

                    return [
                        'totalKebutuhan'     => $totalKebutuhan,
                        'totalBezetting'     => $totalBezetting,
                        'rasioKeterisian'    => $rasioKeterisian,
                        'totalDefisit'       => $totalDefisit,
                        'totalIdeal'         => $totalIdeal,
                        'totalLebih'         => $totalLebih,
                        'totalDokumen'       => $anjabs->count(),
                        'totalMasterJabatan' => Jabatan::count(),
                        'prioritasDefisit'   => [],
                        'items'              => $allAnjabsFormatted,
                    ];
                });
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Dashboard abk summary error: ' . $e->getMessage());
                $data['abkSummary'] = [
                    'totalKebutuhan'     => 0,
                    'totalBezetting'     => 0,
                    'rasioKeterisian'    => 0,
                    'totalDefisit'       => 0,
                    'totalIdeal'         => 0,
                    'totalLebih'         => 0,
                    'totalDokumen'       => 0,
                    'totalMasterJabatan' => 0,
                    'prioritasDefisit'   => [],
                    'items'              => [],
                ];
            }

            // 🎯 Ringkasan Eksekutif Manajemen Talenta ASN (PermenPAN-RB No. 3/2020)
            // Cache sebagai array primitif murni agar aman terhadap serializable_classes=false,
            // lalu hidrasi ke objek/Collection untuk tampilan Blade.
            $currentYear = (int) $now->year;
            $talentCacheKey = "talent_summary_{$currentYear}";
            try {
                $cachedTalent = Cache::get($talentCacheKey);
                $isValidPrimitiveTalent = is_array($cachedTalent) && isset($cachedTalent['boxes']) && is_array($cachedTalent['boxes']);
                if ($isValidPrimitiveTalent) {
                    foreach ($cachedTalent['boxes'] as $box) {
                        if (!is_array($box) || !isset($box['items']) || !is_array($box['items'])) {
                            $isValidPrimitiveTalent = false;
                            break;
                        }
                        foreach ($box['items'] as $boxItem) {
                            if (!is_array($boxItem)) {
                                $isValidPrimitiveTalent = false;
                                break 2;
                            }
                        }
                    }
                }

                if (!$isValidPrimitiveTalent) {
                    Cache::forget($talentCacheKey);
                    $talentScoringService = app(TalentScoringService::class);
                    if (!TalentMapping::where('tahun', $currentYear)->exists()) {
                        try {
                            \App\Jobs\BatchCalculateTalentJob::dispatch($currentYear);
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::warning('Dispatch BatchCalculateTalentJob error: ' . $e->getMessage());
                        }
                    }
                    $freshTalent = $talentScoringService->getNineBoxDistribution($currentYear);
                    $primitiveBoxes = [];
                    foreach (($freshTalent['boxes'] ?? []) as $boxNum => $boxData) {
                        $primitiveItems = [];
                        foreach (($boxData['items'] ?? []) as $item) {
                            $peg = $item->pegawai ?? null;
                            $primitiveItems[] = [
                                'id'                  => (int) ($item->id ?? 0),
                                'pegawai_id'          => (int) ($item->pegawai_id ?? 0),
                                'kuadran_box'         => (int) ($item->kuadran_box ?? $boxNum),
                                'box_name'            => (string) ($item->box_name ?? ''),
                                'sumbu_kinerja_nilai' => (float) ($item->sumbu_kinerja_nilai ?? 0),
                                'sumbu_potensi_nilai' => (float) ($item->sumbu_potensi_nilai ?? 0),
                                'is_suksesi_eligible' => (bool) ($item->is_suksesi_eligible ?? false),
                                'pegawai'             => $peg ? [
                                    'id'           => (int) ($peg->id ?? 0),
                                    'nama'         => (string) ($peg->nama ?? '-'),
                                    'nama_lengkap' => (string) ($peg->nama_lengkap ?? $peg->nama ?? '-'),
                                    'nip'          => (string) ($peg->nip ?? '-'),
                                    'foto_url'     => $peg->foto_url ?? null,
                                    'unit_kerja'   => isset($peg->unit_kerja) && $peg->unit_kerja ? [
                                        'id'        => (int) ($peg->unit_kerja->id ?? 0),
                                        'nama_unit' => (string) ($peg->unit_kerja->nama_unit ?? '-'),
                                    ] : null,
                                    'jabatan'      => isset($peg->jabatan) && $peg->jabatan ? [
                                        'id'           => (int) ($peg->jabatan->id ?? 0),
                                        'nama_jabatan' => (string) ($peg->jabatan->nama_jabatan ?? 'Pegawai'),
                                    ] : null,
                                ] : null,
                            ];
                        }
                        $primitiveBoxes[$boxNum] = [
                            'box'   => (int) ($boxData['box'] ?? $boxNum),
                            'count' => (int) ($boxData['count'] ?? count($primitiveItems)),
                            'items' => $primitiveItems,
                        ];
                    }
                    $cachedTalent = [
                        'tahun'            => (int) ($freshTalent['tahun'] ?? $currentYear),
                        'total'            => (int) ($freshTalent['total'] ?? 0),
                        'eligible_suksesi' => (int) ($freshTalent['eligible_suksesi'] ?? 0),
                        'boxes'            => $primitiveBoxes,
                    ];
                    Cache::put($talentCacheKey, $cachedTalent, 600);
                }

                // Hidrasi items ke Collection of stdClass agar kompatibel dengan view dashboard.blade.php
                $hydratedBoxes = [];
                foreach (($cachedTalent['boxes'] ?? []) as $boxNum => $boxData) {
                    $hydratedBoxes[$boxNum] = [
                        'box'   => (int) ($boxData['box'] ?? $boxNum),
                        'count' => (int) ($boxData['count'] ?? 0),
                        'items' => collect($boxData['items'] ?? [])->map(function ($item) {
                            $peg = $item['pegawai'] ?? null;
                            return (object) [
                                'id'                  => $item['id'] ?? 0,
                                'pegawai_id'          => $item['pegawai_id'] ?? 0,
                                'kuadran_box'         => $item['kuadran_box'] ?? 0,
                                'box_name'            => $item['box_name'] ?? '',
                                'sumbu_kinerja_nilai' => $item['sumbu_kinerja_nilai'] ?? 0,
                                'sumbu_potensi_nilai' => $item['sumbu_potensi_nilai'] ?? 0,
                                'is_suksesi_eligible' => $item['is_suksesi_eligible'] ?? false,
                                'pegawai'             => is_array($peg) ? (object) [
                                    'id'           => $peg['id'] ?? 0,
                                    'nama'         => $peg['nama'] ?? '-',
                                    'nama_lengkap' => $peg['nama_lengkap'] ?? $peg['nama'] ?? '-',
                                    'nip'          => $peg['nip'] ?? '-',
                                    'foto_url'     => $peg['foto_url'] ?? null,
                                    'unit_kerja'   => is_array($peg['unit_kerja'] ?? null) ? (object) $peg['unit_kerja'] : null,
                                    'jabatan'      => is_array($peg['jabatan'] ?? null) ? (object) $peg['jabatan'] : null,
                                ] : null,
                            ];
                        })->values(),
                    ];
                }

                $data['talentSummary'] = [
                    'tahun'            => (int) ($cachedTalent['tahun'] ?? $currentYear),
                    'total'            => (int) ($cachedTalent['total'] ?? 0),
                    'eligible_suksesi' => (int) ($cachedTalent['eligible_suksesi'] ?? 0),
                    'boxes'            => $hydratedBoxes,
                ];
                $data['totalSuccessionPlans'] = Cache::remember('total_succession_plans', 600, fn () => SuccessionPlan::count());
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Dashboard talent summary error: ' . $e->getMessage());
                Cache::forget($talentCacheKey);
                $data['talentSummary'] = [
                    'tahun'            => $currentYear,
                    'total'            => 0,
                    'eligible_suksesi' => 0,
                    'boxes'            => [],
                ];
                $data['totalSuccessionPlans'] = 0;
            }

            // 🏅 Jumlah Nominasi Satyalancana Tahun Berjalan (PNS Aktif)
            try {
                $data['totalNominasiSatya'] = Cache::remember('dashboard_nominasi_satya_count', 600, function () {
                    $satyaService = app(SatyalancanaService::class);
                    $count = 0;
                    foreach (Pegawai::aktif()->pns()->get() as $peg) {
                        if ($satyaService->cekKelayakanSatyalancana($peg)) {
                            $count++;
                        }
                    }
                    return $count;
                });
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Dashboard nominasi satya error: ' . $e->getMessage());
                $data['totalNominasiSatya'] = 0;
            }

            // 📊 Monitoring Kelengkapan Data Pegawai Fakultas
            try {
                $data['facultyCompleteness'] = PegawaiCompletenessService::getFacultyCompleteness();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Dashboard faculty completeness error: ' . $e->getMessage());
            }

            // 🌟 WORKFLOW ACTION CENTER: INBOX PENGESAHAN DOKUMEN & TATA NASKAH BERJENJANG 🌟
            $defaultWorkflowStats = [
                'admin_screening_total' => 0,
                'admin_screening_karir' => 0,
                'admin_screening_surat' => 0,
                'admin_screening_satya' => 0,
                'admin_screening_cuti'  => 0,
                'admin_nomor_total'     => 0,
                'admin_nomor_surat'     => 0,
                'admin_nomor_karir'     => 0,
                'admin_nomor_satya'     => 0,
                'admin_nomor_cuti'      => 0,
                'pokja_pending_total'   => 0,
                'pokja_pending_karir'   => 0,
                'pokja_pending_surat'   => 0,
                'pokja_pending_satya'   => 0,
                'pokja_pending_cuti'    => 0,
                'kabag_pending_total'   => 0,
                'kabag_pending_karir'   => 0,
                'kabag_pending_surat'   => 0,
                'kabag_pending_satya'   => 0,
                'kabag_pending_cuti'    => 0,
                'wd2_pending_total'     => 0,
                'wd2_pending_karir'     => 0,
                'wd2_pending_surat'     => 0,
                'wd2_pending_satya'     => 0,
                'dekan_pending_total'   => 0,
                'dekan_pending_surat'   => 0,
                'dekan_pending_karir'   => 0,
                'cuti_stage4_pending'   => 0,
                'pending_jabatan'       => 0,
            ];

            try {
                $data['workflowStats'] = Cache::remember('dashboard_workflow_stats', 60, function () use ($defaultWorkflowStats) {
                    // 1. Pengajuan Karir Agregasi
                    $karirStats = PengajuanKarir::selectRaw("
                        COUNT(CASE WHEN verifikasi_admin_at IS NULL AND status = 'diajukan' THEN 1 END) as admin_screening,
                        COUNT(CASE WHEN (nomor_surat IS NULL OR nomor_surat = '') AND status IN ('diverifikasi_wd2', 'disetujui_wd2', 'disetujui_dekan', 'selesai') THEN 1 END) as admin_nomor,
                        COUNT(CASE WHEN verifikasi_admin_at IS NOT NULL AND paraf_kapokja_at IS NULL AND status NOT IN ('ditolak', 'selesai', 'dibatalkan') THEN 1 END) as pokja_pending,
                        COUNT(CASE WHEN paraf_kapokja_at IS NOT NULL AND paraf_kabag_at IS NULL AND status NOT IN ('ditolak', 'selesai', 'dibatalkan') THEN 1 END) as kabag_pending,
                        COUNT(CASE WHEN paraf_kabag_at IS NOT NULL AND paraf_wd2_at IS NULL AND status NOT IN ('ditolak', 'disetujui_wd2', 'selesai', 'dibatalkan') THEN 1 END) as wd2_pending,
                        COUNT(CASE WHEN paraf_wd2_at IS NOT NULL AND ttd_dekan_at IS NULL AND status NOT IN ('ditolak', 'selesai', 'dibatalkan') THEN 1 END) as dekan_pending
                    ")->first();

                    // 2. Layanan Surat Agregasi
                    $suratStats = LayananSurat::selectRaw("
                        COUNT(CASE WHEN verifikasi_admin_at IS NULL AND status = 'diajukan' THEN 1 END) as admin_screening,
                        COUNT(CASE WHEN (nomor_surat IS NULL OR nomor_surat = '') AND status IN ('diparaf_kabag', 'disetujui', 'selesai') THEN 1 END) as admin_nomor,
                        COUNT(CASE WHEN verifikasi_admin_at IS NOT NULL AND paraf_kapokja_at IS NULL AND status NOT IN ('ditolak', 'selesai', 'dibatalkan') THEN 1 END) as pokja_pending,
                        COUNT(CASE WHEN paraf_kapokja_at IS NOT NULL AND paraf_kabag_at IS NULL AND status NOT IN ('ditolak', 'selesai', 'dibatalkan') THEN 1 END) as kabag_pending,
                        COUNT(CASE WHEN paraf_kabag_at IS NOT NULL AND status NOT IN ('ditolak', 'selesai', 'dibatalkan') AND (penandatangan_jabatan LIKE '%WAKIL DEKAN%' OR penandatangan_jabatan LIKE '%WD%') THEN 1 END) as wd2_pending,
                        COUNT(CASE WHEN paraf_kabag_at IS NOT NULL AND status NOT IN ('ditolak', 'selesai', 'dibatalkan') AND (penandatangan_jabatan LIKE '%DEKAN%' AND penandatangan_jabatan NOT LIKE '%WAKIL%') THEN 1 END) as dekan_pending
                    ")->first();

                    // 3. Usulan Satyalancana Agregasi
                    $satyaStats = UsulanSatyalancana::selectRaw("
                        COUNT(CASE WHEN verifikasi_admin_at IS NULL AND status IN ('diajukan', 'draft') THEN 1 END) as admin_screening,
                        COUNT(CASE WHEN (nomor_surat_usulan IS NULL OR nomor_surat_usulan = '') AND status IN ('diparaf_kabag', 'disetujui_wd2', 'selesai') THEN 1 END) as admin_nomor,
                        COUNT(CASE WHEN verifikasi_admin_at IS NOT NULL AND paraf_kapokja_at IS NULL AND status NOT IN ('ditolak', 'selesai', 'dibatalkan') THEN 1 END) as pokja_pending,
                        COUNT(CASE WHEN paraf_kapokja_at IS NOT NULL AND paraf_kabag_at IS NULL AND status NOT IN ('ditolak', 'selesai', 'dibatalkan') THEN 1 END) as kabag_pending,
                        COUNT(CASE WHEN paraf_kabag_at IS NOT NULL AND ttd_wd2_at IS NULL AND status NOT IN ('ditolak', 'selesai', 'dibatalkan') THEN 1 END) as wd2_pending
                    ")->first();

                    // 4. Pengajuan Cuti Agregasi (4 Tahap Berjenjang)
                    $cutiStats = PengajuanCuti::selectRaw("
                        COUNT(CASE WHEN verifikasi_admin_at IS NULL AND status IN ('Menunggu Persetujuan', 'Menunggu Pertimbangan Atasan', 'Menunggu Persetujuan Atasan') THEN 1 END) as admin_screening,
                        COUNT(CASE WHEN (nomor_surat IS NULL OR nomor_surat = '') AND status = ? THEN 1 END) as admin_nomor,
                        COUNT(CASE WHEN verifikasi_admin_at IS NOT NULL AND paraf_kapokja_at IS NULL AND status NOT IN ('Disetujui', 'Ditolak', 'Dibatalkan', 'disetujui', 'ditolak', 'dibatalkan') THEN 1 END) as pokja_pending,
                        COUNT(CASE WHEN paraf_kapokja_at IS NOT NULL AND (pertimbangan_atasan IS NULL OR pertimbangan_atasan = '' OR pertimbangan_atasan = 'Menunggu Persetujuan') AND status NOT IN ('Disetujui', 'Ditolak', 'Dibatalkan', 'disetujui', 'ditolak', 'dibatalkan') THEN 1 END) as kabag_pending,
                        COUNT(CASE WHEN (status = ? OR (pertimbangan_atasan = 'Disetujui' AND approved_at IS NULL)) AND status NOT IN ('Disetujui', 'Ditolak', 'Dibatalkan', 'disetujui', 'ditolak', 'dibatalkan') THEN 1 END) as cuti_stage4_pending
                    ", [PengajuanCuti::STATUS_DISETUJUI, PengajuanCuti::STATUS_DISETUJUI_ATASAN])->first();

                    $pendingJabatan = 0;
                    try {
                        $pendingJabatan = PengajuanJabatan::menunggu()->count();
                    } catch (\Throwable $e) {
                        $pendingJabatan = 0;
                    }

                    $adminScreeningKarir = (int) ($karirStats->admin_screening ?? 0);
                    $adminScreeningSurat = (int) ($suratStats->admin_screening ?? 0);
                    $adminScreeningSatya = (int) ($satyaStats->admin_screening ?? 0);
                    $adminScreeningCuti  = (int) ($cutiStats->admin_screening ?? 0);
                    $adminScreeningTotal = $adminScreeningKarir + $adminScreeningSurat + $adminScreeningSatya + $adminScreeningCuti;

                    $adminNomorSuratCount = (int) ($suratStats->admin_nomor ?? 0);
                    $adminNomorKarirCount = (int) ($karirStats->admin_nomor ?? 0);
                    $adminNomorSatyaCount = (int) ($satyaStats->admin_nomor ?? 0);
                    $adminNomorCutiCount  = (int) ($cutiStats->admin_nomor ?? 0);
                    $adminNomorTotal      = $adminNomorSuratCount + $adminNomorKarirCount + $adminNomorSatyaCount + $adminNomorCutiCount;

                    $pokjaPendingKarir = (int) ($karirStats->pokja_pending ?? 0);
                    $pokjaPendingSurat = (int) ($suratStats->pokja_pending ?? 0);
                    $pokjaPendingSatya = (int) ($satyaStats->pokja_pending ?? 0);
                    $pokjaPendingCuti  = (int) ($cutiStats->pokja_pending ?? 0);
                    $pokjaPendingTotal = $pokjaPendingKarir + $pokjaPendingSurat + $pokjaPendingSatya + $pokjaPendingCuti;

                    $kabagPendingKarir = (int) ($karirStats->kabag_pending ?? 0);
                    $kabagPendingSurat = (int) ($suratStats->kabag_pending ?? 0);
                    $kabagPendingSatya = (int) ($satyaStats->kabag_pending ?? 0);
                    $kabagPendingCuti  = (int) ($cutiStats->kabag_pending ?? 0);
                    $kabagPendingTotal = $kabagPendingKarir + $kabagPendingSurat + $kabagPendingSatya + $kabagPendingCuti;

                    $wd2PendingKarir = (int) ($karirStats->wd2_pending ?? 0);
                    $wd2PendingSurat = (int) ($suratStats->wd2_pending ?? 0);
                    $wd2PendingSatya = (int) ($satyaStats->wd2_pending ?? 0);
                    $wd2PendingTotal = $wd2PendingKarir + $wd2PendingSurat + $wd2PendingSatya;

                    $dekanPendingSurat = (int) ($suratStats->dekan_pending ?? 0);
                    $dekanPendingKarir = (int) ($karirStats->dekan_pending ?? 0);
                    $dekanPendingTotal = $dekanPendingSurat + $dekanPendingKarir;

                    $cutiStage4Pending = (int) ($cutiStats->cuti_stage4_pending ?? 0);

                    return [
                        'admin_screening_total' => $adminScreeningTotal,
                        'admin_screening_karir' => $adminScreeningKarir,
                        'admin_screening_surat' => $adminScreeningSurat,
                        'admin_screening_satya' => $adminScreeningSatya,
                        'admin_screening_cuti'  => $adminScreeningCuti,
                        'admin_nomor_total'     => $adminNomorTotal,
                        'admin_nomor_surat'     => $adminNomorSuratCount,
                        'admin_nomor_karir'     => $adminNomorKarirCount,
                        'admin_nomor_satya'     => $adminNomorSatyaCount,
                        'admin_nomor_cuti'      => $adminNomorCutiCount,
                        'pokja_pending_total'   => $pokjaPendingTotal,
                        'pokja_pending_karir'   => $pokjaPendingKarir,
                        'pokja_pending_surat'   => $pokjaPendingSurat,
                        'pokja_pending_satya'   => $pokjaPendingSatya,
                        'pokja_pending_cuti'    => $pokjaPendingCuti,
                        'kabag_pending_total'   => $kabagPendingTotal,
                        'kabag_pending_karir'   => $kabagPendingKarir,
                        'kabag_pending_surat'   => $kabagPendingSurat,
                        'kabag_pending_satya'   => $kabagPendingSatya,
                        'kabag_pending_cuti'    => $kabagPendingCuti,
                        'wd2_pending_total'     => $wd2PendingTotal,
                        'wd2_pending_karir'     => $wd2PendingKarir,
                        'wd2_pending_surat'     => $wd2PendingSurat,
                        'wd2_pending_satya'     => $wd2PendingSatya,
                        'dekan_pending_total'   => $dekanPendingTotal,
                        'dekan_pending_surat'   => $dekanPendingSurat,
                        'dekan_pending_karir'   => $dekanPendingKarir,
                        'cuti_stage4_pending'   => $cutiStage4Pending,
                        'pending_jabatan'       => $pendingJabatan,
                    ];
                });
                $data['workflowStageLists'] = Cache::remember('dashboard_workflow_stage_lists', 60, function () {
                    return $this->getWorkflowStageLists();
                });
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Dashboard workflow stats error: ' . $e->getMessage());
                $data['workflowStats'] = $defaultWorkflowStats;
                $data['workflowStageLists'] = [1 => [], 2 => [], 3 => [], 4 => []];
            }
        } else {
            $data['workflowStageLists'] = [1 => [], 2 => [], 3 => [], 4 => []];
        }

        return view('dashboard', $data);
    }

    /**
     * Mengumpulkan daftar berkas riil yang sedang menunggu tindakan di 4 tahapan SOP Pengesahan Berjenjang:
     * 1. Screening Admin
     * 2. Paraf Ka Pokja
     * 3. Paraf / Telaah Kabag Umum
     * 4. TTE Pimpinan (WD II / Dekan / PYBMC)
     */
    private function getWorkflowStageLists(): array
    {
        $stages = [
            1 => [],
            2 => [],
            3 => [],
            4 => [],
        ];

        $formatNama = function ($pegawai) {
            if (!$pegawai) return 'Pegawai SIKAP';
            return trim(($pegawai->gelar_depan ? $pegawai->gelar_depan . ' ' : '') . $pegawai->nama . ($pegawai->gelar_belakang ? ', ' . $pegawai->gelar_belakang : ''));
        };

        // 1. Layanan Surat (E-Surat Mandiri)
        try {
            $suratList = LayananSurat::with(['pegawai.unitKerja'])
                ->whereNotIn('status', ['ditolak', 'selesai', 'dibatalkan'])
                ->latest('id')
                ->take(50)
                ->get();

            foreach ($suratList as $s) {
                $namaJenis = ucwords(str_replace('_', ' ', $s->jenis_surat ?? 'Surat Keterangan'));
                $item = [
                    'id'           => $s->id,
                    'modul'        => 'surat',
                    'modul_label'  => 'E-Surat Mandiri',
                    'modul_icon'   => '📄',
                    'judul'        => $namaJenis,
                    'nomor'        => $s->nomor_surat ?: 'Belum bernomor',
                    'pegawai_nama' => $formatNama($s->pegawai),
                    'pegawai_nip'  => $s->pegawai?->nip ?? '-',
                    'unit_kerja'   => $s->pegawai?->unitKerja?->nama_unit ?? 'Fakultas Keperawatan',
                    'metode_ttd'   => $s->metode_ttd ?: 'elektronik',
                    'tanggal'      => $s->created_at ? $s->created_at->translatedFormat('d M Y') : '-',
                    'status'       => $s->status,
                    'url'          => route('layanan-surat.index', array_filter(['search' => $s->pegawai?->nip ?: $s->pegawai?->nama])),
                    'url_modul'    => route('layanan-surat.index'),
                ];

                if (is_null($s->verifikasi_admin_at) && $s->status === 'diajukan') {
                    $stages[1][] = $item;
                } elseif (!is_null($s->verifikasi_admin_at) && is_null($s->paraf_kapokja_at)) {
                    $stages[2][] = $item;
                } elseif (!is_null($s->paraf_kapokja_at) && is_null($s->paraf_kabag_at)) {
                    $stages[3][] = $item;
                } elseif (!is_null($s->paraf_kabag_at) && is_null($s->ttd_pimpinan_at)) {
                    $stages[4][] = $item;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Dashboard stage list surat error: ' . $e->getMessage());
        }

        // 2. Pengajuan Karir (KP & KGB)
        try {
            $karirList = PengajuanKarir::with(['pegawai.unitKerja', 'golonganTujuan'])
                ->whereNotIn('status', ['ditolak', 'selesai', 'dibatalkan'])
                ->latest('id')
                ->take(50)
                ->get();

            foreach ($karirList as $k) {
                $judul = 'Usulan ' . ($k->jenis_pengajuan ?: 'Karir');
                if ($k->golonganTujuan) {
                    $judul .= ' (' . $k->golonganTujuan->nama_golongan . ')';
                }
                $item = [
                    'id'           => $k->id,
                    'modul'        => 'karir',
                    'modul_label'  => 'Usulan ' . ($k->jenis_pengajuan ?: 'KP & KGB'),
                    'modul_icon'   => '🎖️',
                    'judul'        => $judul,
                    'nomor'        => $k->nomor_surat ?: 'Belum bernomor',
                    'pegawai_nama' => $formatNama($k->pegawai),
                    'pegawai_nip'  => $k->pegawai?->nip ?? '-',
                    'unit_kerja'   => $k->pegawai?->unitKerja?->nama_unit ?? 'Fakultas Keperawatan',
                    'metode_ttd'   => $k->metode_ttd ?: 'elektronik',
                    'tanggal'      => $k->created_at ? $k->created_at->translatedFormat('d M Y') : '-',
                    'status'       => $k->status,
                    'url'          => route('pengajuan-karir.show', $k->id),
                    'url_modul'    => route('pengajuan-karir.index'),
                ];

                if (is_null($k->verifikasi_admin_at) && $k->status === 'diajukan') {
                    $stages[1][] = $item;
                } elseif (!is_null($k->verifikasi_admin_at) && is_null($k->paraf_kapokja_at)) {
                    $stages[2][] = $item;
                } elseif (!is_null($k->paraf_kapokja_at) && is_null($k->paraf_kabag_at)) {
                    $stages[3][] = $item;
                } elseif (!is_null($k->paraf_kabag_at) && (is_null($k->paraf_wd2_at) || is_null($k->ttd_dekan_at))) {
                    $stages[4][] = $item;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Dashboard stage list karir error: ' . $e->getMessage());
        }

        // 3. Usulan Satyalancana
        try {
            $satyaList = UsulanSatyalancana::with(['pegawai.unitKerja'])
                ->whereNotIn('status', ['ditolak', 'selesai', 'dibatalkan'])
                ->latest('id')
                ->take(50)
                ->get();

            foreach ($satyaList as $st) {
                $kat = trim($st->kategori ?? '');
                if ($kat && !str_ends_with(strtolower($kat), 'tahun')) {
                    $kat .= ' Tahun';
                }
                $judul = 'Satyalancana ' . ($kat ?: 'Karya Satya');
                $item = [
                    'id'           => $st->id,
                    'modul'        => 'satya',
                    'modul_label'  => 'Usulan Satyalancana',
                    'modul_icon'   => '🏅',
                    'judul'        => $judul,
                    'nomor'        => $st->nomor_surat_usulan ?: 'Belum bernomor',
                    'pegawai_nama' => $formatNama($st->pegawai),
                    'pegawai_nip'  => $st->pegawai?->nip ?? '-',
                    'unit_kerja'   => $st->pegawai?->unitKerja?->nama_unit ?? 'Fakultas Keperawatan',
                    'metode_ttd'   => $st->metode_ttd ?: 'elektronik',
                    'tanggal'      => $st->created_at ? $st->created_at->translatedFormat('d M Y') : '-',
                    'status'       => $st->status,
                    'url'          => route('satyalancana.show', $st->id),
                    'url_modul'    => route('satyalancana.index'),
                ];

                if (is_null($st->verifikasi_admin_at) && in_array($st->status, ['diajukan', 'draft'])) {
                    $stages[1][] = $item;
                } elseif (!is_null($st->verifikasi_admin_at) && is_null($st->paraf_kapokja_at)) {
                    $stages[2][] = $item;
                } elseif (!is_null($st->paraf_kapokja_at) && is_null($st->paraf_kabag_at)) {
                    $stages[3][] = $item;
                } elseif (!is_null($st->paraf_kabag_at) && is_null($st->ttd_wd2_at)) {
                    $stages[4][] = $item;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Dashboard stage list satya error: ' . $e->getMessage());
        }

        // 4. Pengajuan Cuti (E-Cuti Pegawai)
        try {
            $cutiList = PengajuanCuti::with(['pegawai.unitKerja'])
                ->whereNotIn('status', ['Disetujui', 'Ditolak', 'Dibatalkan', 'disetujui', 'ditolak', 'dibatalkan'])
                ->latest('id')
                ->take(50)
                ->get();

            foreach ($cutiList as $c) {
                $judul = ($c->jenis_cuti ?: 'Pengajuan Cuti') . ' (' . ($c->jumlah_hari ?: 1) . ' Hari)';
                $item = [
                    'id'           => $c->id,
                    'modul'        => 'cuti',
                    'modul_label'  => 'E-Cuti Pegawai',
                    'modul_icon'   => '🏖️',
                    'judul'        => $judul,
                    'nomor'        => $c->nomor_surat ?: 'Belum bernomor',
                    'pegawai_nama' => $formatNama($c->pegawai),
                    'pegawai_nip'  => $c->pegawai?->nip ?? '-',
                    'unit_kerja'   => $c->pegawai?->unitKerja?->nama_unit ?? 'Fakultas Keperawatan',
                    'metode_ttd'   => $c->metode_ttd ?: 'elektronik',
                    'tanggal'      => $c->created_at ? $c->created_at->translatedFormat('d M Y') : '-',
                    'status'       => $c->status,
                    'url'          => route('pengajuan-cuti.show', $c->id),
                    'url_modul'    => route('pengajuan-cuti.index'),
                ];

                if (is_null($c->verifikasi_admin_at) && in_array($c->status, ['Menunggu Persetujuan', 'Menunggu Pertimbangan Atasan', 'Menunggu Persetujuan Atasan'])) {
                    $stages[1][] = $item;
                } elseif (!is_null($c->verifikasi_admin_at) && is_null($c->paraf_kapokja_at)) {
                    $stages[2][] = $item;
                } elseif (!is_null($c->paraf_kapokja_at) && (is_null($c->pertimbangan_atasan) || $c->pertimbangan_atasan === '' || $c->pertimbangan_atasan === 'Menunggu Persetujuan')) {
                    $stages[3][] = $item;
                } elseif ($c->status === PengajuanCuti::STATUS_DISETUJUI_ATASAN || ($c->pertimbangan_atasan === 'Disetujui' && is_null($c->approved_at))) {
                    $stages[4][] = $item;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Dashboard stage list cuti error: ' . $e->getMessage());
        }

        return $stages;
    }
}