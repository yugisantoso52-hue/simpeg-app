<?php

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Services\ExecutiveAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    protected ExecutiveAnalyticsService $analyticsService;

    public function __construct(ExecutiveAnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;
    }

    /**
     * Halaman Utama Executive Analytics Dashboard (Dekanat & Pimpinan)
     */
    public function index(Request $request): View
    {
        $now = Carbon::now('Asia/Jakarta');
        $month = (int) $request->get('month', $now->month);
        $year = (int) $request->get('year', $now->year);

        $kpis = $this->analyticsService->getExecutiveKpis($month, $year);
        $logbookWorkload = $this->analyticsService->getLogbookWorkloadByUnit($month, $year);
        $attendanceTrends = $this->analyticsService->getAttendanceTrends($month, $year);
        $retirementRadar = $this->analyticsService->getRetirementProjections();
        $staffComposition = $this->analyticsService->getStaffComposition();

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        return view('pimpinan.analytics', compact(
            'kpis',
            'logbookWorkload',
            'attendanceTrends',
            'retirementRadar',
            'staffComposition',
            'month',
            'year',
            'namaBulan'
        ));
    }

    /**
     * Cetak Laporan Ringkasan Eksekutif PDF
     */
    public function exportPdf(Request $request)
    {
        $now = Carbon::now('Asia/Jakarta');
        $month = (int) $request->get('month', $now->month);
        $year = (int) $request->get('year', $now->year);

        $kpis = $this->analyticsService->getExecutiveKpis($month, $year);
        $logbookWorkload = $this->analyticsService->getLogbookWorkloadByUnit($month, $year);
        $retirementRadar = $this->analyticsService->getRetirementProjections();
        $staffComposition = $this->analyticsService->getStaffComposition();

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $pdf = Pdf::loadView('exports.pdf.executive_summary', compact(
            'kpis',
            'logbookWorkload',
            'retirementRadar',
            'staffComposition',
            'month',
            'year',
            'namaBulan'
        ))->setPaper('a4', 'portrait');

        return $pdf->stream("Laporan_Eksekutif_SIKAP_FKP_{$month}_{$year}.pdf");
    }

    /**
     * Lembar Paparan Eksekutif & Bahan Presentasi Pimpinan (Executive Brief)
     */
    public function executiveBrief(Request $request): View
    {
        $now = Carbon::now('Asia/Jakarta');
        $month = (int) $request->get('month', $now->month);
        $year = (int) $request->get('year', $now->year);

        $kpis = $this->analyticsService->getExecutiveKpis($month, $year);
        $logbookWorkload = $this->analyticsService->getLogbookWorkloadByUnit($month, $year);
        $retirementRadar = $this->analyticsService->getRetirementProjections();
        $staffComposition = $this->analyticsService->getStaffComposition();

        // Anjab & ABK Kebutuhan Formasi vs Bezetting (diselaraskan dengan Dashboard & ABK)
        $allAnjabs = \App\Models\AnalisisJabatan::with(['jabatan', 'unitKerja', 'uraianTugas'])->get();
        $totalKebutuhanFormasi = $allAnjabs->sum(fn($a) => $a->formasi_pembulatan);
        $totalBezetting = $allAnjabs->sum(fn($a) => $a->bezetting);
        $defisitJabatan = $allAnjabs->filter(fn($a) => $a->is_abk_calculated && $a->selisih_formasi < 0)->values();
        $surplusJabatan = $allAnjabs->filter(fn($a) => $a->is_abk_calculated && $a->selisih_formasi > 0)->values();
        $idealJabatan = $allAnjabs->filter(fn($a) => $a->is_abk_calculated && $a->selisih_formasi === 0)->values();

        // Data Talenta (hanya ASN Aktif + batas Talent Pool terpusat)
        $tahunTalenta = (int) date('Y');
        $baseTalentQuery = fn (int $yr) => \App\Models\TalentMapping::where('tahun', $yr)
            ->whereHas('pegawai', fn ($q) => $q->where('status_pegawai', 'Aktif')->hanyaAsn());

        $talentMappings = $baseTalentQuery($tahunTalenta)->get();
        if ($talentMappings->isEmpty()) {
            $latestYear = \App\Models\TalentMapping::max('tahun') ?? $tahunTalenta;
            $tahunTalenta = (int) $latestYear;
            $talentMappings = $baseTalentQuery($tahunTalenta)->get();
        }

        $talentPoolCount = $talentMappings->whereIn('kuadran_box', \App\Services\TalentScoringService::TALENT_POOL_BOXES)->count();
        $talentMiddleCount = $talentMappings->whereIn('kuadran_box', [4, 5, 6])->count();
        $talentLowCount = $talentMappings->whereIn('kuadran_box', [1, 2, 3])->count();
        $talentTotal = $talentMappings->count();

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        return view('pimpinan.executive_brief', compact(
            'kpis',
            'logbookWorkload',
            'retirementRadar',
            'staffComposition',
            'month',
            'year',
            'namaBulan',
            'totalKebutuhanFormasi',
            'totalBezetting',
            'defisitJabatan',
            'surplusJabatan',
            'idealJabatan',
            'talentPoolCount',
            'talentMiddleCount',
            'talentLowCount',
            'talentTotal',
            'tahunTalenta'
        ));
    }
}
