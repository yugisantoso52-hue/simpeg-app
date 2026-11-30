<?php

namespace App\Http\Controllers;

use App\Models\AnalisisJabatan;
use App\Models\AbkUraianTugas;
use App\Models\UnitKerja;
use App\Models\Pegawai;
use App\Services\ActivityLoggerService;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class AbkController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        if (!Gate::has('canManageAnjabAbk')) {
            Gate::define('canManageAnjabAbk', fn ($user) => $user->canManageAnjabAbk());
        }
    }

    /**
     * Dashboard Rekapitulasi Formasi & Analisis Beban Kerja
     */
    public function index(Request $request)
    {
        $query = AnalisisJabatan::with(['jabatan', 'unitKerja', 'uraianTugas']);

        if ($request->filled('unit_kerja_id')) {
            $query->where('unit_kerja_id', $request->unit_kerja_id);
        }

        $anjabs = $query->get()->sortByDesc('hierarchy_order')->values();

        // Rekapitulasi agregat tersinkronisasi penuh dengan status perhitungan ABK & Data Kepegawaian
        $totalKebutuhan = (int) $anjabs->sum('formasi_pembulatan');
        $totalBezetting = (int) $anjabs->sum('bezetting');
        $totalKurang = (int) $anjabs->filter(fn($a) => $a->is_abk_calculated && $a->selisih_formasi < 0)->sum(fn($a) => abs($a->selisih_formasi));
        $totalLebih  = (int) $anjabs->filter(fn($a) => $a->is_abk_calculated && $a->selisih_formasi > 0)->sum('selisih_formasi');
        $totalPegawaiAktif = Pegawai::when($request->filled('unit_kerja_id'), fn ($q) => $q->where('unit_kerja_id', $request->unit_kerja_id))
            ->where('status_pegawai', 'Aktif')
            ->count();

        $unitKerjas = UnitKerja::orderBy('urutan')->get();
        $jabatanTanpaAnjab = \App\Models\Jabatan::whereDoesntHave('analisisJabatan')
            ->when($request->filled('unit_kerja_id'), fn ($q) => $q->where('unit_kerja_id', $request->unit_kerja_id))
            ->with('unitKerja')
            ->orderBy('nama_jabatan')
            ->get();

        return view('abk.index', compact('anjabs', 'unitKerjas', 'totalKebutuhan', 'totalBezetting', 'totalKurang', 'totalLebih', 'totalPegawaiAktif', 'jabatanTanpaAnjab'));
    }

    /**
     * Halaman Kelola Butir Tugas ABK untuk 1 Jabatan
     */
    public function edit(AnalisisJabatan $anjab)
    {
        $anjab->load(['jabatan', 'unitKerja', 'uraianTugas']);
        return view('abk.edit', compact('anjab'));
    }

    /**
     * Tambah Butir Tugas Baru
     */
    public function storeTugas(Request $request, AnalisisJabatan $anjab)
    {
        Gate::authorize('canManageAnjabAbk');

        $validated = $request->validate([
            'uraian_tugas'       => 'required|string',
            'satuan_hasil'       => 'required|string|max:100',
            'norma_waktu_menit'  => 'required|numeric|min:1',
            'volume_1_tahun'     => 'required|numeric|min:0.1',
            'keterangan'         => 'nullable|string',
        ]);

        $maxUrutan = (int) $anjab->uraianTugas()->max('urutan');
        $validated['urutan'] = $maxUrutan + 1;
        $validated['analisis_jabatan_id'] = $anjab->id;

        $tugas = AbkUraianTugas::create($validated);
        Cache::forget('dashboard_abk_summary_v2');

        ActivityLoggerService::logCreate(
            'AbkUraianTugas',
            $tugas->id,
            "Menambahkan butir tugas ABK pada Anjab #{$anjab->id} ({$anjab->jabatan?->nama_jabatan})",
            [
                'analisis_jabatan_id' => $anjab->id,
                'uraian_tugas'        => Str::limit($tugas->uraian_tugas, 100),
                'norma_waktu_menit'   => $tugas->norma_waktu_menit,
                'volume_1_tahun'      => $tugas->volume_1_tahun,
            ]
        );

        return redirect()->route('abk.edit', $anjab)->with('success', 'Butir tugas berhasil ditambahkan ke beban kerja.');
    }

    public function store(Request $request, AnalisisJabatan $anjab)
    {
        Gate::authorize('canManageAnjabAbk');

        return $this->storeTugas($request, $anjab);
    }

    /**
     * Update Butir Tugas
     */
    public function updateTugas(Request $request, AbkUraianTugas $tugas)
    {
        Gate::authorize('canManageAnjabAbk');

        $validated = $request->validate([
            'uraian_tugas'       => 'required|string',
            'satuan_hasil'       => 'required|string|max:100',
            'norma_waktu_menit'  => 'required|numeric|min:1',
            'volume_1_tahun'     => 'required|numeric|min:0.1',
            'keterangan'         => 'nullable|string',
        ]);

        $oldData = [
            'uraian_tugas'      => Str::limit($tugas->uraian_tugas, 100),
            'norma_waktu_menit' => $tugas->norma_waktu_menit,
            'volume_1_tahun'    => $tugas->volume_1_tahun,
        ];

        $tugas->update($validated);
        Cache::forget('dashboard_abk_summary_v2');

        ActivityLoggerService::logUpdate(
            'AbkUraianTugas',
            $tugas->id,
            "Memperbarui butir tugas ABK #{$tugas->id} pada Anjab #{$tugas->analisis_jabatan_id}",
            $oldData,
            [
                'uraian_tugas'      => Str::limit($tugas->uraian_tugas, 100),
                'norma_waktu_menit' => $tugas->norma_waktu_menit,
                'volume_1_tahun'    => $tugas->volume_1_tahun,
            ]
        );

        return redirect()->route('abk.edit', $tugas->analisis_jabatan_id)->with('success', 'Butir tugas berhasil diperbarui.');
    }

    public function update(Request $request, AbkUraianTugas $tugas)
    {
        Gate::authorize('canManageAnjabAbk');

        return $this->updateTugas($request, $tugas);
    }

    /**
     * Hapus Butir Tugas
     */
    public function destroyTugas(AbkUraianTugas $tugas)
    {
        Gate::authorize('canManageAnjabAbk');

        $anjabId = $tugas->analisis_jabatan_id;
        $tugasId = $tugas->id;
        $ringkas = Str::limit($tugas->uraian_tugas, 80);

        $tugas->delete();
        Cache::forget('dashboard_abk_summary_v2');

        ActivityLoggerService::logDelete(
            'AbkUraianTugas',
            $tugasId,
            "Menghapus butir tugas ABK #{$tugasId} ({$ringkas}) dari Anjab #{$anjabId}"
        );

        return redirect()->route('abk.edit', $anjabId)->with('success', 'Butir tugas berhasil dihapus.');
    }

    public function destroy(AbkUraianTugas $tugas)
    {
        Gate::authorize('canManageAnjabAbk');

        return $this->destroyTugas($tugas);
    }

    /**
     * Cetak Rekapitulasi Formasi ABK Standar BKN/KemenPAN-RB
     */
    public function printRekap(Request $request)
    {
        $query = AnalisisJabatan::with(['jabatan', 'unitKerja', 'uraianTugas']);

        if ($request->filled('unit_kerja_id')) {
            $query->where('unit_kerja_id', $request->unit_kerja_id);
        }

        $anjabs = $query->get()->sortByDesc('hierarchy_order')->values();
        $selectedUnit = $request->filled('unit_kerja_id') ? UnitKerja::find($request->unit_kerja_id) : null;

        $pejabatService = app(\App\Services\PejabatService::class);
        $dekan = $pejabatService->getDekan();
        $kapokja = $pejabatService->getKaPokja();

        $watermarkService = app(\App\Services\DocumentWatermarkService::class);
        $verifyCode = $watermarkService->generateVerificationCode('Rekap Analisis Beban Kerja', 'ABK/' . date('Ymd'), 'Fakultas Keperawatan UNRI');
        $verifyUrl = route('verify.document', ['code' => $verifyCode]);
        $qrCodeDataUri = \App\Services\QrCodeService::generateDataUri($verifyUrl);

        return view('abk.print_rekap', compact('anjabs', 'selectedUnit', 'verifyCode', 'verifyUrl', 'qrCodeDataUri', 'dekan', 'kapokja'));
    }

    /**
     * Simulasi & Usulan Formasi CASN / PPPK Terpadu (E-Formasi & Radar Pensiun BUP)
     */
    public function simulasiFormasi(Request $request)
    {
        $query = AnalisisJabatan::with(['jabatan', 'unitKerja', 'uraianTugas']);

        if ($request->filled('unit_kerja_id')) {
            $query->where('unit_kerja_id', $request->unit_kerja_id);
        }

        $anjabs = $query->get()->sortByDesc('hierarchy_order')->values();
        $now = Carbon::now();

        // Hitung proyeksi pensiun per jabatan & simulasi usulan formasi dari query sumber tunggal AnalisisJabatan::pegawaiAktif()
        $simulationData = $anjabs->map(function ($anjab) use ($now) {
            $pegawais = $anjab->pegawaiAktif()->loadMissing(['golongan', 'unitKerja']);
            
            $pensiun1Thn = 0;
            $pensiun3Thn = 0;
            $pensiun5Thn = 0;
            $pegawaiPensiunList = [];

            foreach ($pegawais as $peg) {
                $bup = $peg->bup;
                $tglPensiun = $peg->tanggal_pensiun_calculated;

                if ($tglPensiun) {
                    $sisaBulan = $now->diffInMonths($tglPensiun, false);

                    if ($sisaBulan <= 12 && $sisaBulan >= -6) {
                        $pensiun1Thn++;
                        $pegawaiPensiunList[] = [
                            'pegawai' => $peg,
                            'sisa' => '1 Tahun (' . max(0, $sisaBulan) . ' bln)',
                            'bup' => $bup,
                            'tgl_pensiun' => $tglPensiun->format('d/m/Y'),
                        ];
                    } elseif ($sisaBulan <= 36 && $sisaBulan > 12) {
                        $pensiun3Thn++;
                    } elseif ($sisaBulan <= 60 && $sisaBulan > 36) {
                        $pensiun5Thn++;
                    }
                }
            }

            $kebutuhan = $anjab->formasi_pembulatan;
            $bezetting = $anjab->bezetting;
            $selisih = $anjab->selisih_formasi; // negatif jika kurang

            // Hitung usulan formasi CASN
            $usulanPns = 0;
            $usulanPppk = 0;

            if ($selisih < 0) {
                $defisit = abs($selisih);
                $isDosen = str_contains(strtolower($anjab->jabatan?->nama_jabatan ?? ''), 'dosen') 
                        || str_contains(strtolower($anjab->jabatan?->nama_jabatan ?? ''), 'lektor');

                if ($isDosen) {
                    $usulanPns = (int) ceil($defisit * 0.6);
                    $usulanPppk = $defisit - $usulanPns;
                } else {
                    $usulanPns = (int) floor($defisit * 0.3);
                    $usulanPppk = $defisit - $usulanPns;
                }
            } elseif ($pensiun1Thn > 0) {
                // Antisipasi kekosongan jabatan akibat BUP dalam 1 tahun ke depan
                $usulanPppk += $pensiun1Thn;
            }

            return [
                'anjab' => $anjab,
                'kebutuhan' => $kebutuhan,
                'bezetting' => $bezetting,
                'selisih' => $selisih,
                'pensiun_1_thn' => $pensiun1Thn,
                'pensiun_3_thn' => $pensiun3Thn,
                'pensiun_5_thn' => $pensiun5Thn,
                'pegawai_pensiun_list' => $pegawaiPensiunList,
                'usulan_pns' => $usulanPns,
                'usulan_pppk' => $usulanPppk,
                'total_usulan' => $usulanPns + $usulanPppk,
                'prioritas' => ($selisih < 0 || $pensiun1Thn > 0) ? ($selisih <= -2 ? 'Mendesak / Sangat Tinggi' : 'Tinggi') : 'Normal',
            ];
        });

        // Rekapitulasi Global Simulasi
        $totalKebutuhan = $simulationData->sum('kebutuhan');
        $totalBezetting = $simulationData->sum('bezetting');
        $totalDefisit = $simulationData->filter(fn($d) => $d['selisih'] < 0)->sum(fn($d) => abs($d['selisih']));
        $totalPensiun1Thn = $simulationData->sum('pensiun_1_thn');
        $totalPensiun3Thn = $simulationData->sum('pensiun_3_thn');
        $totalPensiun5Thn = $simulationData->sum('pensiun_5_thn');
        $totalUsulanPns = $simulationData->sum('usulan_pns');
        $totalUsulanPppk = $simulationData->sum('usulan_pppk');

        $unitKerjas = UnitKerja::orderBy('urutan')->get();
        $totalPegawaiAktif = Pegawai::when($request->filled('unit_kerja_id'), fn ($q) => $q->where('unit_kerja_id', $request->unit_kerja_id))
            ->where('status_pegawai', 'Aktif')
            ->count();
        $jabatanTanpaAnjab = \App\Models\Jabatan::whereDoesntHave('analisisJabatan')
            ->when($request->filled('unit_kerja_id'), fn ($q) => $q->where('unit_kerja_id', $request->unit_kerja_id))
            ->with('unitKerja')
            ->orderBy('nama_jabatan')
            ->get();

        return view('abk.simulasi_formasi', compact(
            'simulationData',
            'unitKerjas',
            'totalKebutuhan',
            'totalBezetting',
            'totalDefisit',
            'totalPensiun1Thn',
            'totalPensiun3Thn',
            'totalPensiun5Thn',
            'totalUsulanPns',
            'totalUsulanPppk',
            'totalPegawaiAktif',
            'jabatanTanpaAnjab'
        ));
    }
}
