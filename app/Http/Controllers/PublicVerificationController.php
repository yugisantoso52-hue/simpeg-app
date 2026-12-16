<?php

namespace App\Http\Controllers;

use App\Services\DocumentWatermarkService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicVerificationController extends Controller
{
    protected ?DocumentWatermarkService $watermarkService;

    public function __construct(?DocumentWatermarkService $watermarkService = null)
    {
        $this->watermarkService = $watermarkService ?? app(DocumentWatermarkService::class);
    }

    /**
     * Halaman Publik Verifikasi Keaslian Dokumen Kepegawaian (Bisa diakses tanpa login)
     */
    public function verify(Request $request, string $code)
    {
        $service = $this->watermarkService ?? app(DocumentWatermarkService::class);
        $documentData = $service->verifyDocumentCode($code);

        // Ekstrak parameter tambahan (paraf / tte / ttd & nip) baik dari query string maupun suffix legacy (&paraf=...)
        $extraParams = $request->query();
        if (str_contains($code, '&')) {
            $queryPart = substr($code, strpos($code, '&') + 1);
            parse_str($queryPart, $parsedLegacy);
            $extraParams = array_merge($parsedLegacy, $extraParams);
        }

        $signerInfo = null;
        $parafType = $extraParams['paraf'] ?? null;
        $tteType   = $extraParams['tte'] ?? ($extraParams['ttd'] ?? null);
        $signerNip = preg_replace('/[^0-9]/', '', (string) ($extraParams['nip'] ?? ''));

        if ($parafType || $tteType) {
            $pegawaiSigner  = $signerNip ? \App\Models\Pegawai::where('nip', $signerNip)->first() : null;
            $pejabatService = app(\App\Services\PejabatService::class);

            if ($parafType === 'kapokja') {
                $def = $pejabatService->getKaPokja();
                $signerInfo = [
                    'jenis'   => 'Paraf Elektronik Koordinasi Tata Naskah & Verifikasi Kepegawaian',
                    'jabatan' => 'Ka Pokja Keu-Kepeg',
                    'nama'    => $pegawaiSigner?->nama_lengkap ?? ($def['nama'] ?? 'Ka Pokja Keu-Kepeg'),
                    'nip'     => $pegawaiSigner?->nip ?? ($signerNip ?: ($def['nip'] ?? '-')),
                ];
            } elseif ($parafType === 'kabag') {
                $def = $pejabatService->getKabag();
                $signerInfo = [
                    'jenis'   => 'Paraf Elektronik Koordinasi Tata Naskah',
                    'jabatan' => 'Kepala Bagian Umum',
                    'nama'    => $pegawaiSigner?->nama_lengkap ?? ($def['nama'] ?? 'Kepala Bagian Umum'),
                    'nip'     => $pegawaiSigner?->nip ?? ($signerNip ?: ($def['nip'] ?? '-')),
                ];
            } elseif ($tteType === 'atasan') {
                $def = $pejabatService->getKabag();
                $signerInfo = [
                    'jenis'   => 'Tanda Tangan Elektronik (TTE) Pertimbangan Atasan Langsung',
                    'jabatan' => $pegawaiSigner?->jabatan?->nama_jabatan ?? 'Kepala Bagian Umum',
                    'nama'    => $pegawaiSigner?->nama_lengkap ?? ($def['nama'] ?? 'Atasan Langsung'),
                    'nip'     => $pegawaiSigner?->nip ?? ($signerNip ?: ($def['nip'] ?? '-')),
                ];
            } elseif (in_array($tteType, ['pybmc', 'wd2', 'pimpinan'], true)) {
                $def = $pejabatService->getWadek2();
                $signerInfo = [
                    'jenis'   => 'Tanda Tangan Elektronik (TTE) Pejabat Yang Berwenang',
                    'jabatan' => 'a.n. Dekan Fakultas Keperawatan — Wakil Dekan II (Bid. Keuangan dan Umum)',
                    'nama'    => $pegawaiSigner?->nama_lengkap ?? ($def['nama'] ?? 'Wakil Dekan II'),
                    'nip'     => $pegawaiSigner?->nip ?? ($signerNip ?: ($def['nip'] ?? '-')),
                ];
            }
        }

        return view('public.verify-document', [
            'isValid'    => $documentData !== null,
            'document'   => $documentData,
            'code'       => preg_split('/[&?]/', trim($code), 2)[0] ?? $code,
            'signerInfo' => $signerInfo,
        ]);
    }
}
