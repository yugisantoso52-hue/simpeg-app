<?php

namespace App\Http\Controllers;

use App\Services\ArsipPersuratanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ArsipPersuratanController extends Controller
{
    public function __construct(protected ArsipPersuratanService $service)
    {
    }

    /**
     * Halaman Pusat Arsip & Rekapitulasi Persuratan Terpadu (TTE Elektronik + TTD Manual).
     */
    public function index(Request $request)
    {
        $filters = [
            'tahun'        => $request->query('tahun', date('Y')),
            'modul'        => $request->query('modul', 'semua'),
            'metode_ttd'   => $request->query('metode_ttd', 'semua'),
            'status_arsip' => $request->query('status_arsip', 'semua'),
            'scope'        => $request->query('scope', 'final'),
            'search'       => $request->query('search', ''),
        ];

        $result = $this->service->getUnifiedRecords($filters);
        $records = $result['records'];
        $stats   = $result['stats'];

        $currentYear = (int) date('Y');
        $availableYears = range($currentYear + 1, max(2024, $currentYear - 3));

        return view('arsip-persuratan.index', compact('records', 'stats', 'filters', 'availableYears'));
    }

    /**
     * Upload / ganti file scan PDF berkas final bertanda tangan & paraf manual basah.
     */
    public function uploadScan(Request $request, string $modul, int $id)
    {
        $request->validate([
            'file_arsip_final' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ], [
            'file_arsip_final.required' => 'Silakan pilih file scan berkas final (PDF/JPG/PNG).',
            'file_arsip_final.mimes'    => 'Format file harus PDF, JPG, atau PNG.',
            'file_arsip_final.max'      => 'Ukuran file maksimal 10 MB.',
        ]);

        $this->service->uploadScanManual(
            $modul,
            $id,
            $request->file('file_arsip_final'),
            (int) auth()->id()
        );

        return back()->with('success', 'Scan berkas final (TTD & Paraf Manual) berhasil diunggah dan tercatat di Pusat Arsip Terpadu.');
    }

    /**
     * Ubah metode TTD & Paraf (elektronik / manual) suatu surat.
     */
    public function updateMetode(Request $request, string $modul, int $id)
    {
        $request->validate([
            'metode_ttd' => 'required|in:elektronik,manual',
        ]);

        $this->service->updateMetodeTtd($modul, $id, $request->input('metode_ttd'), (int) auth()->id());

        $label = $request->input('metode_ttd') === 'manual' ? 'TTD & Paraf Manual (Basah)' : 'TTE & Paraf Elektronik';
        return back()->with('success', "Metode pengesahan dokumen berhasil diubah menjadi {$label}.");
    }

    /**
     * Preview / unduh file scan final manual yang tersimpan.
     */
    public function previewScan(string $modul, int $id)
    {
        $model = $this->service->resolveModel($modul, $id);
        if (empty($model->file_arsip_final) || !Storage::disk('public')->exists($model->file_arsip_final)) {
            abort(404, 'Berkas scan arsip final belum tersedia.');
        }

        $fullPath = Storage::disk('public')->path($model->file_arsip_final);
        return response()->file($fullPath);
    }

    /**
     * Ekspor Rekapitulasi Buku Agenda Persuratan Terpadu ke PDF.
     */
    public function exportPdf(Request $request)
    {
        $filters = [
            'tahun'        => $request->query('tahun', date('Y')),
            'modul'        => $request->query('modul', 'semua'),
            'metode_ttd'   => $request->query('metode_ttd', 'semua'),
            'status_arsip' => $request->query('status_arsip', 'semua'),
            'scope'        => $request->query('scope', 'final'),
            'search'       => $request->query('search', ''),
        ];

        $result  = $this->service->getUnifiedRecords($filters);
        $records = $result['records'];
        $stats   = $result['stats'];

        $pdf = Pdf::loadView('arsip-persuratan.rekap_pdf', compact('records', 'stats', 'filters'))
            ->setPaper('a4', 'landscape');

        $filename = 'Rekap_Arsip_Persuratan_SIKAP_' . ($filters['tahun'] ?: 'Semua') . '_' . date('Ymd') . '.pdf';
        return $pdf->stream($filename);
    }

    /**
     * Ekspor Rekapitulasi Buku Agenda Persuratan Terpadu ke Excel (CSV UTF-8 BOM).
     */
    public function exportExcel(Request $request)
    {
        $filters = [
            'tahun'        => $request->query('tahun', date('Y')),
            'modul'        => $request->query('modul', 'semua'),
            'metode_ttd'   => $request->query('metode_ttd', 'semua'),
            'status_arsip' => $request->query('status_arsip', 'semua'),
            'scope'        => $request->query('scope', 'final'),
            'search'       => $request->query('search', ''),
        ];

        $result  = $this->service->getUnifiedRecords($filters);
        $records = $result['records'];

        $filename = 'Rekap_Arsip_Persuratan_SIKAP_' . ($filters['tahun'] ?: 'Semua') . '_' . date('Ymd') . '.csv';

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar karakter dan kolom langsung rapi di Excel Windows
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'No', 'Modul', 'Jenis Surat / Dokumen', 'Nomor Surat',
                'Nama Pegawai', 'NIP', 'Unit Kerja', 'Tanggal Terbit',
                'Metode Pengesahan', 'Status Dokumen', 'Status Arsip', 'Tanggal Diarsipkan',
            ]);

            foreach ($records as $idx => $r) {
                fputcsv($out, [
                    $idx + 1,
                    $r['modul_label'],
                    $r['judul'],
                    $r['nomor_surat'],
                    $r['pegawai_nama'],
                    "'" . $r['pegawai_nip'],
                    $r['unit_kerja'],
                    $r['tanggal_label'],
                    $r['metode_ttd'] === 'manual' ? 'TTD & Paraf Manual (Basah)' : 'TTE & Paraf Elektronik',
                    $r['status'],
                    $r['status_arsip'],
                    $r['diarsipkan_at'] ?? '-',
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
