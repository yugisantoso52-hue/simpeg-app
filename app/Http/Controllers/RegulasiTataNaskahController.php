<?php

namespace App\Http\Controllers;

use App\Services\DocumentWatermarkService;
use App\Services\PejabatService;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegulasiTataNaskahController extends Controller
{
    /**
     * Tampilkan Halaman Edukasi & Landasan Hukum Regulasi Tata Naskah Dinas SIKAP
     */
    public function index()
    {
        $user = Auth::user();

        // Pejabat Struktural Terkait (Dinamis via PejabatService)
        $pejabatService = app(PejabatService::class);
        $pejabatDekan   = $pejabatService->getDekan()['pegawai'] ?? null;
        $pejabatWd2     = $pejabatService->getWadek2()['pegawai'] ?? null;
        $pejabatKabag   = $pejabatService->getKabag()['pegawai'] ?? null;
        $pejabatKaPokja = $pejabatService->getKaPokja()['pegawai'] ?? null;

        return view('regulasi.index', compact(
            'user',
            'pejabatDekan',
            'pejabatWd2',
            'pejabatKabag',
            'pejabatKaPokja'
        ));
    }

    /**
     * Unduh Dokumen Resmi Buku Panduan Regulasi Tata Naskah Dinas (PDF)
     */
    public function exportPdf()
    {
        $pejabatService = app(PejabatService::class);
        $pejabatDekan   = $pejabatService->getDekan()['pegawai'] ?? null;
        $pejabatWd2     = $pejabatService->getWadek2()['pegawai'] ?? null;
        $pejabatKabag   = $pejabatService->getKabag()['pegawai'] ?? null;
        $pejabatKaPokja = $pejabatService->getKaPokja()['pegawai'] ?? null;

        $watermarkService = app(DocumentWatermarkService::class);
        $verifyCode = $watermarkService->generateVerificationCode(
            'Buku Panduan Regulasi Tata Naskah Dinas',
            'PANDUAN/TND/FKP/' . date('Y'),
            'Fakultas Keperawatan Universitas Riau'
        );
        $verifyUrl = route('verify.document', ['code' => $verifyCode]);
        $qrCodeDataUri = QrCodeService::generateDataUri($verifyUrl);

        $pdf = Pdf::loadView('regulasi.panduan_pdf', compact(
            'pejabatDekan',
            'pejabatWd2',
            'pejabatKabag',
            'pejabatKaPokja',
            'verifyCode',
            'verifyUrl',
            'qrCodeDataUri'
        ))->setPaper('a4', 'portrait');

        $pdf = $watermarkService->applyWatermark($pdf);

        return $pdf->stream('Buku_Panduan_Regulasi_Tata_Naskah_SIKAP_UNRI.pdf');
    }
}
