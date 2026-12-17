<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengajuanCuti\ApprovePengajuanCutiRequest;
use App\Http\Requests\PengajuanCuti\StorePengajuanCutiRequest;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\User;
use App\Services\NomorSuratService;
use App\Services\PengajuanCutiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PengajuanCutiController extends Controller
{
    public function __construct(
        protected PengajuanCutiService $service
    ) {}

    /**
     * Resolusi otomatis relasi Pegawai untuk User yang sedang login
     */
    protected function resolveUserPegawai(?User $user): ?Pegawai
    {
        if (!$user) {
            return null;
        }

        if ($user->pegawai) {
            return $user->pegawai;
        }

        if ($user->pegawai_id) {
            $pegawai = Pegawai::find($user->pegawai_id);
            if ($pegawai) {
                return $pegawai;
            }
        }

        $pegawai = Pegawai::where('email', $user->email)
            ->orWhere('nip', $user->name)
            ->first();

        if ($pegawai) {
            $user->update(['pegawai_id' => $pegawai->id]);
            $user->setRelation('pegawai', $pegawai);
            return $pegawai;
        }

        return null;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $pegawai = $this->resolveUserPegawai($user);
        $isAdmin = $user->hasRole('admin');
        $isAtasan = $user->isAtasan() || $user->hasRole('pimpinan');
        $isPegawaiOnly = !$isAdmin && !$isAtasan;
        $showMine = $request->boolean('mine');
        $pegawaiId = ($isPegawaiOnly || $showMine) ? ($user->pegawai_id ?? $pegawai?->id) : null;

        if ($isPegawaiOnly && !$pegawaiId) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda belum terhubung dengan data pegawai.');
        }

        // Scoping daftar cuti berdasarkan Matriks Hierarki E-Cuti:
        $scopedPegawaiIds = null;
        if (!$isAdmin && $isAtasan && !$showMine) {
            if ($pegawai) {
                $hierarchyService = app(\App\Services\ApprovalHierarchyService::class);
                $scopedPegawaiIds = $hierarchyService->getScopedCutiPegawaiIds($pegawai);
            } else {
                $scopedPegawaiIds = $user->getBawahanIds();
            }
        }

        $search = trim((string) $request->get('search', ''));
        $jenis  = $request->get('jenis');
        $status = $request->get('status');
        $filter = strtolower(trim((string) $request->get('filter', '')));

        $data = $this->service->filter(
            $search ?: null,
            $jenis,
            $status,
            $pegawaiId,
            10,
            $scopedPegawaiIds
        );

        $statistics = $this->service->statistics($pegawaiId, $scopedPegawaiIds);

        // Pengelompokan 4 kategori ASN gaya DUK untuk tampilan Monitoring Seluruh Cuti (Admin / Pimpinan / Atasan)
        $isMonitoringMode = !$isPegawaiOnly && !$showMine;
        $dukCounts = ['total' => 0, 'dosen_pns' => 0, 'dosen_pppk' => 0, 'tendik_pns' => 0, 'tendik_pppk' => 0];
        $dosenPnsCuti = $dosenPppkCuti = $tendikPnsCuti = $tendikPppkCuti = collect();

        if ($isMonitoringMode) {
            $allQuery = PengajuanCuti::with(['pegawai.unitKerja', 'pegawai.jabatan', 'approver'])
                ->when($scopedPegawaiIds !== null, fn($q) => $q->whereIn('pegawai_id', $scopedPegawaiIds))
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('nomor_surat', 'like', "%{$search}%")
                          ->orWhere('alasan', 'like', "%{$search}%")
                          ->orWhere('jenis_cuti', 'like', "%{$search}%")
                          ->orWhereHas('pegawai', function ($p) use ($search) {
                              $p->where('nama', 'like', "%{$search}%")
                                ->orWhere('nip', 'like', "%{$search}%")
                                ->orWhere('nidn_nuptk', 'like', "%{$search}%");
                          });
                    });
                })
                ->when($jenis, function ($query) use ($jenis) {
                    if (in_array($jenis, ['Cuti Alasan Penting', 'Cuti Karena Alasan Penting'], true)) {
                        $query->whereIn('jenis_cuti', ['Cuti Alasan Penting', 'Cuti Karena Alasan Penting']);
                    } else {
                        $query->where('jenis_cuti', $jenis);
                    }
                })
                ->when($status, function ($query) use ($status) {
                    if ($status === 'Menunggu Persetujuan') {
                        $query->whereIn('status', ['Menunggu Persetujuan', 'Disetujui Atasan (Menunggu PYBMC)']);
                    } else {
                        $query->where('status', $status);
                    }
                })
                ->orderByRaw("CASE WHEN status IN ('Menunggu Persetujuan', 'Disetujui Atasan (Menunggu PYBMC)') THEN 0 ELSE 1 END")
                ->latest('created_at')
                ->get();

            $dosenPnsAll   = $allQuery->filter(fn($c) => $c->pegawai && $c->pegawai->kategori_kepegawaian === 'Dosen' && !$c->pegawai->isPppk())->values();
            $dosenPppkAll  = $allQuery->filter(fn($c) => $c->pegawai && $c->pegawai->kategori_kepegawaian === 'Dosen' && $c->pegawai->isPppk())->values();
            $tendikPnsAll  = $allQuery->filter(fn($c) => !$c->pegawai || ($c->pegawai->kategori_kepegawaian !== 'Dosen' && !$c->pegawai->isPppk()))->values();
            $tendikPppkAll = $allQuery->filter(fn($c) => $c->pegawai && $c->pegawai->kategori_kepegawaian !== 'Dosen' && $c->pegawai->isPppk())->values();

            $dukCounts = [
                'total'       => $allQuery->count(),
                'dosen_pns'   => $dosenPnsAll->count(),
                'dosen_pppk'  => $dosenPppkAll->count(),
                'tendik_pns'  => $tendikPnsAll->count(),
                'tendik_pppk' => $tendikPppkAll->count(),
            ];

            $perPage = 10;
            $paginateGroup = function ($items, string $pageName) use ($request, $perPage) {
                $collection = collect($items)->values();
                $currentPage = max(1, (int) $request->input($pageName, 1));
                $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
                    $collection->forPage($currentPage, $perPage)->values(),
                    $collection->count(),
                    $perPage,
                    $currentPage,
                    ['path' => $request->url(), 'pageName' => $pageName]
                );
                return $paginator->appends($request->except($pageName));
            };

            $dosenPnsCuti   = $paginateGroup($dosenPnsAll, 'dosen_pns_page');
            $dosenPppkCuti  = $paginateGroup($dosenPppkAll, 'dosen_pppk_page');
            $tendikPnsCuti  = $paginateGroup($tendikPnsAll, 'tendik_pns_page');
            $tendikPppkCuti = $paginateGroup($tendikPppkAll, 'tendik_pppk_page');
        }

        return view('pengajuan-cuti.index', compact(
            'data', 'statistics', 'isPegawaiOnly', 'pegawai', 'isAtasan', 'isAdmin', 'showMine',
            'isMonitoringMode', 'filter', 'dukCounts',
            'dosenPnsCuti', 'dosenPppkCuti', 'tendikPnsCuti', 'tendikPppkCuti'
        ));
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');
        $isPegawaiOnly = !$isAdmin;
        $pegawai = $this->resolveUserPegawai($user);
        $pegawaiList = $isAdmin ? $this->service->pegawaiList() : collect();

        if (!$isAdmin && !$pegawai) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda belum terhubung dengan data pegawai.');
        }

        return view('pengajuan-cuti.create', compact('isPegawaiOnly', 'pegawai', 'pegawaiList'));
    }

    public function store(StorePengajuanCutiRequest $request)
    {
        $user = $request->user();
        $pegawai = $this->resolveUserPegawai($user);
        $pegawaiId = $user->hasRole('admin') && $request->filled('pegawai_id')
            ? (int)$request->get('pegawai_id')
            : (int)($user->pegawai_id ?? $pegawai?->id);

        if (!$pegawaiId) {
            return redirect()->back()->withInput()->with('error', 'Data pegawai tidak ditemukan.');
        }

        $validated = $request->safe()->except([
            'status', 'approved_by', 'approved_at', 'pertimbangan_atasan',
            'pybmc_id', 'atasan_langsung_id', 'catatan_pimpinan', 'catatan_atasan_langsung'
        ]);

        $this->service->create(
            $validated,
            $pegawaiId,
            $request->file('file_lampiran')
        );

        return redirect()
            ->route('pengajuan-cuti.index')
            ->with('success', 'Permohonan cuti berhasil diajukan dan sedang menunggu persetujuan pimpinan.');
    }

    public function show(int $id, Request $request)
    {
        $cuti = $this->service->find($id);
        $user = $request->user();
        $this->resolveUserPegawai($user);

        $isKaPokja   = $user->isKaPokjaKepeg();
        $isKabag     = $user->isKabagUmum();
        $isWd2       = $user->isWadek2();
        $isDekan     = $user->isDekan();
        $isAdmin     = $user->isScreeningAdmin();
        $isExecutive = $user->canAccessExecutiveKepegawaianMenus();
        $isOwn       = $user->pegawai_id && (int) $user->pegawai_id === (int) $cuti->pegawai_id;

        $hierarchyService = app(\App\Services\ApprovalHierarchyService::class);
        $isAtasanLgs = $user->pegawai && $cuti->pegawai && $hierarchyService->isAtasanLangsungCuti($user->pegawai, $cuti->pegawai);
        $isPybmc     = $user->pegawai && $cuti->pegawai && $hierarchyService->isPybmcCuti($user->pegawai, $cuti->pegawai);

        if (!$isAdmin && !$isOwn && !$isAtasanLgs && !$isPybmc && !$isDekan && !$isKaPokja && !$isKabag && !$isWd2 && !$isExecutive && !$user->hasRole('pimpinan')) {
            abort(403, 'Anda tidak diizinkan melihat data permohonan cuti ini.');
        }

        // Dapatkan informasi pejabat cuti dinamis berdasarkan kategori pegawai (Dosen/Tendik/Pimpinan)
        $pejabatInfo = $hierarchyService->getPejabatCutiInfo($cuti->pegawai);
        $pejabatService = app(\App\Services\PejabatService::class);
        $kaPokjaNama = $pejabatService->getKaPokja()['nama'] ?? 'Ka Pokja Keu-Kepeg';
        $kabagNama   = $pejabatService->getKabag()['nama'] ?? 'Kepala Bagian Umum';
        $wadek2Nama  = $pejabatService->getWadek2()['nama'] ?? 'Wakil Dekan II';
        $canUploadScanManual = $isAdmin || $isExecutive;

        return view('pengajuan-cuti.show', compact(
            'cuti', 'pejabatInfo', 'isAdmin', 'isKaPokja', 'isKabag', 'isWd2', 'isDekan', 'isExecutive',
            'kaPokjaNama', 'kabagNama', 'wadek2Nama', 'canUploadScanManual'
        ));
    }

    /**
     * Preview / Unduh Scan Arsip Final Cuti (TTD & Paraf Manual Basah) Terproteksi RBAC
     * Mengizinkan Admin, Executive, Atasan Langsung, PYBMC, dan Pegawai Pemohon sendiri.
     */
    public function previewArsipFinal(int $id, Request $request)
    {
        $cuti = $this->service->find($id);
        $user = $request->user();
        if (!$user) {
            abort(401, 'Unauthenticated.');
        }

        $this->resolveUserPegawai($user);

        $isKaPokja   = $user->isKaPokjaKepeg();
        $isKabag     = $user->isKabagUmum();
        $isWd2       = $user->isWadek2();
        $isDekan     = $user->isDekan();
        $isAdmin     = $user->isScreeningAdmin() || $user->hasRole('admin');
        $isExecutive = $user->canAccessExecutiveKepegawaianMenus();
        $isOwn       = $user->pegawai_id && (int) $user->pegawai_id === (int) $cuti->pegawai_id;

        $hierarchyService = app(\App\Services\ApprovalHierarchyService::class);
        $isAtasanLgs = $user->pegawai && $cuti->pegawai && $hierarchyService->isAtasanLangsungCuti($user->pegawai, $cuti->pegawai);
        $isPybmc     = $user->pegawai && $cuti->pegawai && $hierarchyService->isPybmcCuti($user->pegawai, $cuti->pegawai);

        if (!$isAdmin && !$isOwn && !$isAtasanLgs && !$isPybmc && !$isDekan && !$isKaPokja && !$isKabag && !$isWd2 && !$isExecutive && !$user->hasRole('pimpinan')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka berkas scan arsip final cuti ini.');
        }

        $fullPath = app(\App\Services\ArsipPersuratanService::class)->resolveScanFilePath($cuti);
        if (!$fullPath || !is_file($fullPath)) {
            abort(404, 'Berkas scan arsip final (TTD & Paraf Manual) belum tersedia.');
        }

        $filename = basename($fullPath);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'application/octet-stream',
        };

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Preview / Stream Berkas Lampiran Pendukung Cuti Terproteksi RBAC
     */
    public function previewLampiran(int $id, Request $request)
    {
        $cuti = $this->service->find($id);
        $user = $request->user();
        if (!$user) {
            abort(401, 'Unauthenticated.');
        }

        $this->resolveUserPegawai($user);

        // RBAC: Hak akses membaca lampiran selaras dengan alur verifikasi & persetujuan berjenjang
        $isKaPokja   = $user->isKaPokjaKepeg();
        $isKabag     = $user->isKabagUmum();
        $isWd2       = $user->isWadek2();
        $isDekan     = $user->isDekan();
        $isAdmin     = $user->isScreeningAdmin() || $user->hasRole('admin');
        $isExecutive = $user->canAccessExecutiveKepegawaianMenus();
        $isOwn       = $user->pegawai_id && (int) $user->pegawai_id === (int) $cuti->pegawai_id;

        $hierarchyService = app(\App\Services\ApprovalHierarchyService::class);
        $isAtasanLgs = $user->pegawai && $cuti->pegawai && $hierarchyService->isAtasanLangsungCuti($user->pegawai, $cuti->pegawai);
        $isPybmc     = $user->pegawai && $cuti->pegawai && $hierarchyService->isPybmcCuti($user->pegawai, $cuti->pegawai);

        if (!$isAdmin && !$isOwn && !$isAtasanLgs && !$isPybmc && !$isDekan && !$isKaPokja && !$isKabag && !$isWd2 && !$isExecutive && !$user->hasRole('pimpinan') && !$user->isAtasan()) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka berkas lampiran cuti ini.');
        }

        if (empty($cuti->file_lampiran) || $cuti->file_lampiran === '-') {
            return response()->view('errors.document_not_found', [
                'path' => 'Lampiran Cuti #' . $cuti->id,
                'message' => 'Permohonan cuti ini tidak memiliki berkas lampiran pendukung yang diunggah.'
            ], 404);
        }

        $rawPath = trim((string) $cuti->file_lampiran);

        // Jika tersimpan sebagai tautan web eksternal (Google Drive / Cloud Direct URL)
        if (str_starts_with($rawPath, 'http://') || str_starts_with($rawPath, 'https://')) {
            return redirect()->away($rawPath);
        }

        $normalized = str_replace('\\', '/', $rawPath);
        $stripped   = preg_replace('#^(private|public|storage)/#i', '', ltrim($normalized, '/'));
        $filename   = basename($normalized);
        $extension  = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $mimeMap = [
            'pdf'  => 'application/pdf',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
        ];
        $contentType = $mimeMap[$extension] ?? 'application/octet-stream';

        // 1. Cek disk default / cloud storage (Supabase, S3, R2)
        $defaultDisk = config('filesystems.default', 'local');
        if (in_array($defaultDisk, ['supabase', 's3', 'r2'])) {
            try {
                $cloudDisk = \Illuminate\Support\Facades\Storage::disk($defaultDisk);
                if ($cloudDisk->exists($normalized) || $cloudDisk->exists($stripped)) {
                    $targetPath = $cloudDisk->exists($normalized) ? $normalized : $stripped;
                    return $cloudDisk->response($targetPath, $filename, [
                        'Content-Type' => $contentType,
                        'Content-Disposition' => "inline; filename=\"{$filename}\"",
                    ]);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Cloud storage error on cuti lampiran: ' . $e->getMessage());
            }
        }

        // 2. Cek disk lokal (private/local & public)
        foreach (['local', 'public', 'public_local', 'private'] as $diskName) {
            try {
                if (config("filesystems.disks.{$diskName}")) {
                    $disk = \Illuminate\Support\Facades\Storage::disk($diskName);
                    foreach (array_unique([$normalized, $stripped]) as $p) {
                        if ($disk->exists($p)) {
                            return response()->file($disk->path($p), [
                                'Content-Type' => $contentType,
                                'Content-Disposition' => "inline; filename=\"{$filename}\"",
                            ]);
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }

        // 3. Cek direktori fisik storage lokal
        $cleanRel = str_replace('/', DIRECTORY_SEPARATOR, $stripped);
        $physicalCandidates = [
            storage_path('app/private' . DIRECTORY_SEPARATOR . $cleanRel),
            storage_path('app/public' . DIRECTORY_SEPARATOR . $cleanRel),
            storage_path('app' . DIRECTORY_SEPARATOR . $cleanRel),
            public_path('storage' . DIRECTORY_SEPARATOR . $cleanRel),
            // Cek buffer lokal GoogleDriveGasService
            storage_path('app/private/arsip/' . $cuti->pegawai_id . DIRECTORY_SEPARATOR . $filename),
            storage_path('app/arsip/' . $cuti->pegawai_id . DIRECTORY_SEPARATOR . $filename),
        ];

        foreach ($physicalCandidates as $candidate) {
            if (file_exists($candidate) && is_file($candidate)) {
                $real = realpath($candidate);
                if ($real !== false) {
                    return response()->file($real, [
                        'Content-Type' => $contentType,
                        'Content-Disposition' => "inline; filename=\"{$filename}\"",
                    ]);
                }
            }
        }

        return response()->view('errors.document_not_found', [
            'path' => $filename,
            'message' => 'Berkas fisik lampiran pendukung belum ditemukan pada server penyimpanan. Namun demikian, riwayat pengajuan cuti tetap sah tercatat pada database sistem.'
        ], 404);
    }

    public function approve(ApprovePengajuanCutiRequest $request, int $id)
    {
        $validated = $request->validated();
        $tahunSurat = date('Y');

        $nomorSuratService = app(\App\Services\NomorSuratService::class);
        if ($request->filled('nomor_surat_input')) {
            $nomorInput = trim((string)$request->input('nomor_surat_input'));
            $validated['nomor_surat'] = $nomorSuratService->formatCuti($nomorInput, (int) $tahunSurat);
        } elseif ($request->filled('nomor_surat')) {
            $nomorRaw = trim((string)$request->input('nomor_surat'));
            $validated['nomor_surat'] = $nomorSuratService->formatCuti($nomorRaw, (int) $tahunSurat);
        }

        $this->service->approve(
            $id,
            $validated,
            (int)$request->user()->id,
            $request->file('file_arsip_final')
        );

        $status = $request->get('status');
        $msg = $status === 'Disetujui' 
            ? 'Permohonan cuti telah disetujui.' 
            : 'Permohonan cuti telah ditolak.';

        return redirect()
            ->route('pengajuan-cuti.show', $id)
            ->with('success', $msg);
    }

    public function cancel(int $id, Request $request)
    {
        $user = $request->user();
        $this->service->cancel($id, (int)$user->pegawai_id);

        return redirect()
            ->route('pengajuan-cuti.index')
            ->with('success', 'Permohonan cuti telah dibatalkan.');
    }

    /**
     * Standarisasi Verifikasi Berkas & Paraf Koordinasi Pengajuan Cuti (SOP SIKAP):
     * Tahap 1: Admin Screening Berkas Lampiran & Penomoran Resmi (verifikasi_admin)
     * Tahap 2: Paraf Koordinasi Tata Naskah & Verifikasi Kepegawaian oleh Ka Pokja Keu-Kepeg (paraf_kapokja)
     * Catatan: Kepala Bagian Umum bertindak sebagai Pejabat Penandatangan TTE pada kolom VI. Pertimbangan Atasan Langsung,
     *          sehingga di bagian Paraf Koordinasi Tata Naskah & Verifikasi Kepegawaian hanya terdapat Ka Pokja Keu-Kepeg.
     * Tahap Penolakan: Pengembalian Berkas dengan Catatan Wajib (tolak)
     */
    public function verifikasi(Request $request, int $id)
    {
        $user = $request->user();
        if (!$user) {
            abort(401);
        }

        $cuti = $this->service->find($id);
        $tahap = $request->input('tahap');
        $catatan = $request->input('catatan');
        $pejabatLogin = $this->resolveUserPegawai($user);

        $isKaPokja = $user->isKaPokjaKepeg();
        $isKabag   = $user->isKabagUmum();
        $isWd2     = $user->isWadek2();
        $isDekan   = $user->isDekan();
        $isAdmin   = $user->isScreeningAdmin();

        $hierarchyService = app(\App\Services\ApprovalHierarchyService::class);
        $isAtasanLgs = !$isAdmin && !$isKaPokja && (
            ($pejabatLogin && $cuti->pegawai && $hierarchyService->isAtasanLangsungCuti($pejabatLogin, $cuti->pegawai))
            || ($cuti->atasan_langsung_id && (int) $cuti->atasan_langsung_id === (int) $user->id)
        );
        $isPybmc = !$isAdmin && !$isKaPokja && (
            ($pejabatLogin && $cuti->pegawai && $hierarchyService->isPybmcCuti($pejabatLogin, $cuti->pegawai))
            || ($cuti->pybmc_id && (int) $cuti->pybmc_id === (int) $user->id)
            || $isWd2
            || $isDekan
        );

        if ($tahap === 'verifikasi_admin') {
            if (!$isAdmin) {
                return back()->with('error', 'Otorisasi Ditolak: Tahap 1 (Admin Screening Berkas & Penomoran) hanya berhak dilakukan oleh Admin Kepegawaian.');
            }

            $updateData = [
                'verifikasi_admin_at' => now(),
                'verifikasi_admin_by' => $user->id,
                'catatan_verifikator' => $catatan ?? 'Telah diverifikasi kelengkapan berkas fisik, lampiran, dan kuota cuti oleh Admin Kepegawaian.',
            ];

            if ($request->filled('nomor_surat_input')) {
                $inputNomor = trim((string) $request->input('nomor_surat_input'));
                $tahunSurat = $cuti->created_at ? $cuti->created_at->format('Y') : date('Y');
                $updateData['nomor_surat'] = app(NomorSuratService::class)->formatCuti($inputNomor, (int) $tahunSurat);
            }

            if ($request->filled('metode_ttd') && in_array($request->input('metode_ttd'), ['elektronik', 'manual'], true)) {
                $updateData['metode_ttd'] = $request->input('metode_ttd');
            }

            $cuti->update($updateData);

            \App\Services\ActivityLoggerService::log(
                activityType: 'VERIFY',
                description: "Tahap 1 Admin Screening E-Cuti #{$cuti->id} (metode: " . ($cuti->metode_ttd ?? 'elektronik') . ", nomor: " . ($cuti->nomor_surat ?? '-') . ").",
                subjectType: 'PengajuanCuti',
                subjectId: $cuti->id,
                changes: ['tahap' => 'verifikasi_admin', 'metode_ttd' => $cuti->metode_ttd, 'nomor_surat' => $cuti->nomor_surat],
                user: $user
            );

            return back()->with('success', '1. Verifikasi Screening Berkas Lampiran & Penomoran Cuti oleh Admin Kepegawaian berhasil.');
        } elseif ($tahap === 'paraf_kapokja') {
            if (!$isKaPokja) {
                return back()->with('error', 'Otorisasi Ditolak: Tahap 2 (Paraf Koordinasi Tata Naskah & Verifikasi Kepegawaian) hanya berhak dilakukan oleh Ka Pokja Keu-Kepeg.');
            }

            if (!$cuti->verifikasi_admin_at) {
                return back()->with('error', 'SOP Tata Naskah: Berkas cuti harus diperiksa kelengkapannya (Admin Screening Berkas) terlebih dahulu sebelum diparaf Ka Pokja Keu-Kepeg.');
            }

            $cuti->update([
                'paraf_kapokja_at'    => now(),
                'paraf_kapokja_by'    => $pejabatLogin?->id,
                'catatan_verifikator' => $catatan ?? 'Telah diperiksa status kepegawaian dan kuota cuti oleh Ka Pokja Keu-Kepeg.',
            ]);

            \App\Services\ActivityLoggerService::log(
                activityType: 'VERIFY',
                description: "Tahap 2 Paraf Koordinasi Ka Pokja Keu-Kepeg E-Cuti #{$cuti->id} (metode: " . ($cuti->metode_ttd ?? 'elektronik') . ").",
                subjectType: 'PengajuanCuti',
                subjectId: $cuti->id,
                changes: ['tahap' => 'paraf_kapokja', 'metode_ttd' => $cuti->metode_ttd],
                user: $user
            );

            return back()->with('success', '2. Paraf Koordinasi Tata Naskah & Verifikasi Kepegawaian oleh Ka Pokja Keu-Kepeg berhasil dibubuhkan.');
        } elseif ($tahap === 'paraf_kabag') {
            // Untuk Cuti, Kepala Bagian Umum memberikan pertimbangan & TTE pada kolom VI. Pertimbangan Atasan Langsung
            if (!$isKabag) {
                return back()->with('error', 'Otorisasi Ditolak: Tahap 3 (Pertimbangan & TTE Atasan Langsung) hanya berhak dilakukan oleh Kepala Bagian Umum.');
            }

            if (!$cuti->paraf_kapokja_at) {
                return back()->with('error', 'SOP Tata Naskah: Berkas cuti harus diperiksa dan diparaf terlebih dahulu oleh Ka Pokja Keu-Kepeg sebelum disetujui Kepala Bagian Umum.');
            }

            $kabagPegawai = app(\App\Services\PejabatService::class)->getKabagPegawai();
            $kabagUser = $kabagPegawai ? User::where('pegawai_id', $kabagPegawai->id)->first() : null;

            $cuti->update([
                'paraf_kabag_at'          => now(),
                'paraf_kabag_by'          => $pejabatLogin?->id ?? $kabagPegawai?->id,
                'pertimbangan_atasan'     => $cuti->pertimbangan_atasan ?: 'Disetujui',
                'pertimbangan_atasan_at'  => now(),
                'atasan_langsung_id'      => $kabagUser?->id ?? $user->id,
                'catatan_atasan_langsung' => $catatan ?? $cuti->catatan_atasan_langsung ?? 'Disetujui oleh Kepala Bagian Umum.',
                'status'                  => in_array($cuti->status, ['Disetujui', 'Ditolak']) ? $cuti->status : 'Disetujui Atasan (Menunggu PYBMC)',
            ]);

            \App\Services\ActivityLoggerService::log(
                activityType: 'VERIFY',
                description: "Tahap 3 Pertimbangan Atasan Langsung (Kabag Umum) E-Cuti #{$cuti->id}.",
                subjectType: 'PengajuanCuti',
                subjectId: $cuti->id,
                changes: ['tahap' => 'paraf_kabag', 'pertimbangan_atasan' => $cuti->pertimbangan_atasan],
                user: $user
            );

            return back()->with('success', '3. Pertimbangan Atasan Langsung (TTE Kepala Bagian Umum) berhasil disimpan.');
        } elseif ($tahap === 'tolak') {
            $canReject = false;
            if (!$cuti->verifikasi_admin_at && $isAdmin) {
                $canReject = true;
            } elseif ($cuti->verifikasi_admin_at && !$cuti->paraf_kapokja_at && $isKaPokja) {
                $canReject = true;
            } elseif ($cuti->paraf_kapokja_at && empty($cuti->pertimbangan_atasan) && ($isAtasanLgs || $isKabag)) {
                $canReject = true;
            } elseif (!empty($cuti->pertimbangan_atasan) && !in_array($cuti->status, ['Disetujui', 'Ditolak']) && $isPybmc) {
                $canReject = true;
            }

            if (!$canReject) {
                return back()->with('error', 'Otorisasi Ditolak: Anda hanya dapat menolak atau mengembalikan berkas pada tahapan verifikasi yang menjadi wewenang aktif Anda.');
            }

            $cuti->update([
                'status'              => 'Ditolak',
                'approved_by'         => $user->id,
                'approved_at'         => now(),
                'catatan_pimpinan'    => $catatan ?? 'Berkas permohonan cuti ditolak / tidak disetujui.',
                'catatan_verifikator' => $catatan ?? 'Berkas permohonan cuti ditolak / tidak disetujui.',
            ]);

            \App\Services\ActivityLoggerService::log(
                activityType: 'REJECT',
                description: "Penolakan / pengembalian berkas E-Cuti #{$cuti->id}.",
                subjectType: 'PengajuanCuti',
                subjectId: $cuti->id,
                changes: ['status' => 'Ditolak', 'catatan' => $catatan],
                user: $user
            );

            return back()->with('success', 'Permohonan cuti telah ditolak / dikembalikan.');
        }

        return back()->with('error', 'Tahapan verifikasi tidak valid.');
    }

    public function updateNomorSurat(Request $request, int $id)
    {
        $user = $request->user();
        if (!$user || !$user->isScreeningAdmin()) {
            abort(403, 'Hanya Admin Kepegawaian yang berwenang mengisi atau mengubah nomor surat.');
        }

        $cuti = $this->service->find($id);
        $nomorInput = trim((string) $request->input('nomor_surat_input', ''));
        $tahunSurat = $cuti->created_at ? $cuti->created_at->format('Y') : date('Y');

        if ($nomorInput !== '') {
            $nomorSuratFormatted = app(\App\Services\NomorSuratService::class)->formatCuti($nomorInput, (int) $tahunSurat);
        } else {
            $nomorSuratFormatted = null;
        }

        $cuti->update(['nomor_surat' => $nomorSuratFormatted]);

        return redirect()
            ->route('pengajuan-cuti.show', $id)
            ->with('success', 'Nomor surat cuti berhasil disimpan oleh Admin: ' . ($nomorSuratFormatted ?? '(Dikosongkan)'));
    }

    public function destroy(int $id, Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->hasRole('admin')) {
            abort(403, 'Hanya Administrator yang memiliki wewenang untuk menghapus pengajuan cuti.');
        }

        $this->service->delete($id);

        return redirect()
            ->route('pengajuan-cuti.index')
            ->with('success', 'Data pengajuan cuti berhasil dihapus.');
    }

    public function cetakFormPdf(int $id, Request $request)
    {
        $cuti = $this->service->find($id);
        $user = $request->user();

        if ($user->hasRole('pegawai') && !$user->hasRole(['admin', 'pimpinan'])) {
            if ($user->pegawai_id !== $cuti->pegawai_id) {
                abort(403, 'Anda tidak diizinkan mencetak formulir cuti ini.');
            }
        }

        // Format Nomor Surat: Nomor: (nomor buat diisi manual)/UN19.5.1.1.10/KP/2026
        // Pengisian nomor surat dinas hanya diakomodasi dari Admin Kepegawaian
        $isScreeningAdmin = $user->isScreeningAdmin();
        $tahunSurat = $cuti->created_at ? $cuti->created_at->format('Y') : date('Y');
        $nomorInput = $isScreeningAdmin
            ? trim((string) $request->input('nomor_surat_input', $request->input('nomor_surat', '')))
            : '';

        $nomorSuratService = app(\App\Services\NomorSuratService::class);
        if ($nomorInput !== '') {
            $nomorSuratFormatted = $nomorSuratService->formatCuti($nomorInput, (int) $tahunSurat);

            // Simpan ke database jika user adalah Admin Kepegawaian dan nomor surat belum tersimpan atau diperbarui
            if ($isScreeningAdmin && $cuti->nomor_surat !== $nomorSuratFormatted) {
                $cuti->update(['nomor_surat' => $nomorSuratFormatted]);
            }
        } elseif (!empty($cuti->nomor_surat)) {
            $nomorSuratFormatted = $nomorSuratService->formatCuti($cuti->nomor_surat, (int) $tahunSurat);
        } else {
            // Default template jika belum diisi manual oleh Admin
            $nomorSuratFormatted = $nomorSuratService->formatCuti('', (int) $tahunSurat);
        }

        $watermarkService = app(\App\Services\DocumentWatermarkService::class);
        $verifyCode = $watermarkService->generateVerificationCode('Formulir Permohonan Cuti', 'CUTI/' . $nomorSuratFormatted, $cuti->pegawai->nama_lengkap ?? $cuti->pegawai->nama);
        $verifyUrl = route('verify.document', ['code' => $verifyCode]);
        $qrCodeDataUri = \App\Services\QrCodeService::generateDataUri($verifyUrl);

        $pejabatService = app(\App\Services\PejabatService::class);
        $kabagData      = $pejabatService->getKabag();
        $kapokjaData    = $pejabatService->getKaPokja();

        $pejabatKabag   = $kabagData['pegawai'];
        $pejabatKaPokja = $kapokjaData['pegawai'];

        $sudahParafPokja = !empty($cuti->paraf_kapokja_at)
            || !empty($cuti->paraf_kabag_at)
            || in_array($cuti->status, ['Disetujui', 'Disetujui Atasan (Menunggu PYBMC)', 'Disetujui Atasan (Menunggu Keputusan Akhir)']);
        $sudahParafKabag = !empty($cuti->paraf_kabag_at);
        $parafPokjaTimestamp = $cuti->paraf_kapokja_at ?: ($cuti->verifikasi_admin_at ?: ($cuti->paraf_kabag_at ?: $cuti->updated_at));
        $parafPokjaAt    = $sudahParafPokja && $parafPokjaTimestamp ? $parafPokjaTimestamp->format('d/m/Y H:i') . ' WIB' : null;
        $parafKabagAt    = $sudahParafKabag ? $cuti->paraf_kabag_at->format('d/m/Y H:i') . ' WIB' : null;
        $kaPokjaNip      = $pejabatKaPokja?->nip ?? ($kapokjaData['nip'] ?? '197605212014092001');
        $kabagNip        = $pejabatKabag?->nip ?? ($kabagData['nip'] ?? '197507122005011002');
        $qrPokjaUri      = $sudahParafPokja ? \App\Services\QrCodeService::generateDataUri($verifyUrl . '?paraf=kapokja&nip=' . $kaPokjaNip) : null;
        $qrKabagUri      = $sudahParafKabag ? \App\Services\QrCodeService::generateDataUri($verifyUrl . '?paraf=kabag&nip=' . $kabagNip) : null;

        // Tangkap preferensi metode tanda tangan (bisa dari query url atau database)
        $metodeTtd = $request->query('metode_ttd', $cuti->metode_ttd ?? 'elektronik');
        if (!in_array($metodeTtd, ['elektronik', 'manual'], true)) {
            $metodeTtd = 'elektronik';
        }

        $pdf = Pdf::loadView('exports.pdf.formulir_cuti', compact(
            'cuti', 'verifyUrl', 'verifyCode', 'qrCodeDataUri', 'nomorSuratFormatted',
            'pejabatKabag', 'pejabatKaPokja', 'sudahParafPokja', 'sudahParafKabag',
            'parafPokjaAt', 'parafKabagAt', 'qrPokjaUri', 'qrKabagUri', 'metodeTtd'
        ))->setPaper('a4', 'portrait');

        $pdf = $watermarkService->applyWatermark($pdf);

        $filename = 'Formulir_Cuti_' . ($cuti->pegawai->nip ?? 'Pegawai') . '_' . $cuti->id . '.pdf';
        return $pdf->stream($filename);
    }

    /**
     * Rekapitulasi Kuota Cuti Tahunan (N, N-1, N-2) Khusus Admin Kepegawaian
     * Dikelompokkan gaya DUK: Dosen PNS, Dosen PPPK, Tendik PNS, Tendik PPPK
     */
    public function rekapKuotaAdmin(Request $request)
    {
        $user = $request->user();
        if (!$user->hasRole(['admin', 'pimpinan']) && !$user->canAccessExecutiveKepegawaianMenus()) {
            abort(403, 'Hanya Administrator Kepegawaian & Pimpinan yang berhak mengakses rekap kuota cuti.');
        }

        $canEditKuota = $user->hasRole('admin');

        $tahun = (int) $request->input('tahun', now()->year);
        $search = trim((string) $request->input('search', ''));
        $unitKerjaId = $request->filled('unit_kerja_id') ? (int) $request->input('unit_kerja_id') : null;
        $jenisPegawai = $request->input('jenis_pegawai');
        $statusAsn = $request->input('status_asn');
        $filter = strtolower(trim((string) $request->input('filter', '')));

        // Sinkronisasi filter kartu DUK dengan parameter lama (jenis_pegawai / status_asn) bila diisi
        if ($filter === '' && ($jenisPegawai || $statusAsn)) {
            if ($jenisPegawai === 'Dosen' && $statusAsn === 'PNS') $filter = 'dosen_pns';
            elseif ($jenisPegawai === 'Dosen' && $statusAsn === 'PPPK') $filter = 'dosen_pppk';
            elseif ($jenisPegawai === 'Tendik' && $statusAsn === 'PNS') $filter = 'tendik_pns';
            elseif ($jenisPegawai === 'Tendik' && $statusAsn === 'PPPK') $filter = 'tendik_pppk';
        }

        $baseQuery = Pegawai::with(['unitKerja', 'jabatan', 'kuotaCuti', 'pengajuanCuti'])
            ->where('status_pegawai', 'Aktif')
            ->hanyaAsn();

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('nidn_nuptk', 'like', "%{$search}%");
            });
        }

        if ($unitKerjaId) {
            $baseQuery->where('unit_kerja_id', $unitKerjaId);
        }

        $allAsn = $baseQuery->orderBy('nama')->get();

        // Pengelompokan 4 kategori ASN gaya DUK
        $dosenPnsAll   = $allAsn->filter(fn($p) => $p->kategori_kepegawaian === 'Dosen' && !$p->isPppk())->values();
        $dosenPppkAll  = $allAsn->filter(fn($p) => $p->kategori_kepegawaian === 'Dosen' && $p->isPppk())->values();
        $tendikPnsAll  = $allAsn->filter(fn($p) => $p->kategori_kepegawaian !== 'Dosen' && !$p->isPppk())->values();
        $tendikPppkAll = $allAsn->filter(fn($p) => $p->kategori_kepegawaian !== 'Dosen' && $p->isPppk())->values();

        $statistics = [
            'total_asn'   => $allAsn->count(),
            'dosen_pns'   => $dosenPnsAll->count(),
            'dosen_pppk'  => $dosenPppkAll->count(),
            'tendik_pns'  => $tendikPnsAll->count(),
            'tendik_pppk' => $tendikPppkAll->count(),
        ];

        $perPage = max(5, min(50, (int) $request->input('per_page', 10)));
        $paginateCollection = function ($items, string $pageName) use ($request, $perPage) {
            $collection = collect($items)->values();
            $currentPage = max(1, (int) $request->input($pageName, 1));
            $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
                $collection->forPage($currentPage, $perPage)->values(),
                $collection->count(),
                $perPage,
                $currentPage,
                [
                    'path'     => $request->url(),
                    'pageName' => $pageName,
                ]
            );
            return $paginator->appends($request->except($pageName));
        };

        $dosenPnsList   = $paginateCollection($dosenPnsAll, 'dosen_pns_page');
        $dosenPppkList  = $paginateCollection($dosenPppkAll, 'dosen_pppk_page');
        $tendikPnsList  = $paginateCollection($tendikPnsAll, 'tendik_pns_page');
        $tendikPppkList = $paginateCollection($tendikPppkAll, 'tendik_pppk_page');

        $unitKerjaList = \App\Models\UnitKerja::orderBy('nama_unit')->get();

        return view('pengajuan-cuti.rekap-kuota-admin', compact(
            'dosenPnsList', 'dosenPppkList', 'tendikPnsList', 'tendikPppkList',
            'statistics', 'unitKerjaList', 'tahun', 'search', 'unitKerjaId',
            'jenisPegawai', 'statusAsn', 'filter', 'canEditKuota'
        ));
    }

    /**
     * Simpan / Perbarui Saldo Kuota Cuti Pegawai (N, N-1, atau N-2) oleh Admin
     */
    public function simpanKuotaAdmin(Request $request)
    {
        $user = $request->user();
        if (!$user->hasRole('admin')) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'pegawai_id'          => 'required|exists:pegawai,id',
            'tahun'               => 'required|integer|min:2020|max:2035',
            'kuota_awal'          => 'required|integer|min:0|max:30',
            'kuota_terpakai'      => 'required|integer|min:0|max:30|lte:kuota_awal',
            'catatan_penyesuaian' => 'nullable|string|max:255',
        ], [
            'kuota_terpakai.lte'  => 'Jumlah cuti terpakai tidak boleh melebihi hak kuota awal.',
            'kuota_awal.min'      => 'Hak kuota awal minimal 0 hari.',
            'kuota_awal.max'      => 'Hak kuota awal maksimal 30 hari.',
            'kuota_terpakai.min'  => 'Cuti terpakai minimal 0 hari.',
        ]);

        $sisaKuota = max(0, $validated['kuota_awal'] - $validated['kuota_terpakai']);

        $kuota = \App\Models\KuotaCutiPegawai::updateOrCreate(
            [
                'pegawai_id' => $validated['pegawai_id'],
                'tahun'      => $validated['tahun'],
            ],
            [
                'kuota_awal'          => $validated['kuota_awal'],
                'kuota_terpakai'      => $validated['kuota_terpakai'],
                'sisa_kuota'          => $sisaKuota,
                'catatan_penyesuaian' => $validated['catatan_penyesuaian'] ?? null,
                'updated_by'          => $user->id,
            ]
        );

        \App\Services\ActivityLoggerService::log(
            activityType: 'UPDATE',
            description: "Penyesuaian saldo kuota cuti tahun {$validated['tahun']} untuk pegawai ID #{$validated['pegawai_id']} (awal={$validated['kuota_awal']}, terpakai={$validated['kuota_terpakai']}, sisa={$sisaKuota}).",
            subjectType: 'KuotaCutiPegawai',
            subjectId: $kuota->id,
            changes: $validated + ['sisa_kuota' => $sisaKuota],
            user: $user
        );

        return redirect()->back()->with('success', "Saldo kuota cuti tahun {$validated['tahun']} berhasil diperbarui.");
    }

    /**
     * Koreksi / Input Realisasi Jenis Cuti (Cuti Besar, Sakit, Melahirkan, CAP, CLTN) & Tanggal Pengajuan
     * Tersimpan langsung ke tabel `pengajuan_cuti` agar otomatis tersinkron ke Buku Cuti, Monitoring Pimpinan,
     * E-Cuti Index, Arsip Persuratan, dan Cache Dashboard.
     */
    public function koreksiJenisCutiAdmin(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->hasRole('admin')) {
            abort(403, 'Hanya Administrator Kepegawaian yang berwenang melakukan koreksi realisasi cuti.');
        }

        $validated = $request->validate([
            'pegawai_id'      => 'required|exists:pegawai,id',
            'tahun'           => 'required|integer|min:2020|max:2035',
            'pengajuan_id'    => 'nullable|integer|exists:pengajuan_cuti,id',
            'jenis_cuti'      => 'required|in:Cuti Tahunan,Cuti Besar,Cuti Sakit,Cuti Melahirkan,Cuti Alasan Penting,Cuti di Luar Tanggungan Negara,Cuti Bersama',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'jumlah_hari'     => 'required|integer|min:0|max:1095',
            'nomor_surat'     => 'nullable|string|max:100',
            'alasan'          => 'nullable|string|max:500',
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'jumlah_hari.min'                => 'Jumlah hari minimal 0 (isi 0 untuk menghapus/mengosongkan koreksi).',
        ]);

        $pegawai = Pegawai::findOrFail((int) $validated['pegawai_id']);

        // Validasi pemisahan hak PNS vs PPPK (Pasal 4 PerBKN No. 7/2022)
        if ($pegawai->isPppk() && !$pegawai->isEntitledToLeaveType($validated['jenis_cuti'])) {
            return redirect()->back()->withErrors([
                'jenis_cuti' => "Pegawai PPPK tidak berhak atas {$validated['jenis_cuti']} (Pasal 4 PerBKN No. 7 Tahun 2022).",
            ]);
        }

        $tahun = (int) $validated['tahun'];
        $jenis = $validated['jenis_cuti'];
        $jumlahHari = (int) $validated['jumlah_hari'];
        $alasan = trim((string) ($validated['alasan'] ?? '')) ?: "Koreksi Rekapitulasi {$jenis} Tahun {$tahun} oleh Admin";
        $nomorSurat = trim((string) ($validated['nomor_surat'] ?? '')) ?: null;

        \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $pegawai, $tahun, $jenis, $jumlahHari, $alasan, $nomorSurat, $user) {
            // Cari record target (prioritas pengajuan_id jika mengedit transaksi spesifik, lalu cari berdasarkan pegawai + tahun + jenis)
            $existing = null;
            if (!empty($validated['pengajuan_id'])) {
                $existing = PengajuanCuti::where('id', (int) $validated['pengajuan_id'])
                    ->where('pegawai_id', $pegawai->id)
                    ->first();
            }
            if (!$existing) {
                $jenisMatch = in_array($jenis, ['Cuti Alasan Penting', 'Cuti Karena Alasan Penting'], true)
                    ? ['Cuti Alasan Penting', 'Cuti Karena Alasan Penting']
                    : [$jenis];

                $existing = PengajuanCuti::where('pegawai_id', $pegawai->id)
                    ->whereIn('jenis_cuti', $jenisMatch)
                    ->whereIn('status', ['Disetujui', 'Selesai', 'disetujui', 'selesai'])
                    ->where(function ($q) use ($tahun) {
                        $q->whereYear('tanggal_mulai', $tahun)
                          ->orWhereYear('tanggal_selesai', $tahun);
                    })
                    ->latest('id')
                    ->first();
            }

            if ($jumlahHari === 0) {
                if ($existing) {
                    $deletedId = $existing->id;
                    $existing->delete();

                    \App\Services\ActivityLoggerService::log(
                        activityType: 'DELETE',
                        description: "Menghapus/mengosongkan koreksi {$jenis} tahun {$tahun} pegawai ID #{$pegawai->id} (PengajuanCuti #{$deletedId}).",
                        subjectType: 'PengajuanCuti',
                        subjectId: $deletedId,
                        changes: ['pegawai_id' => $pegawai->id, 'jenis_cuti' => $jenis, 'tahun' => $tahun, 'jumlah_hari' => 0],
                        user: $user
                    );
                }
            } else {
                $payload = [
                    'pegawai_id'      => $pegawai->id,
                    'jenis_cuti'      => $jenis,
                    'tanggal_mulai'   => $validated['tanggal_mulai'],
                    'tanggal_selesai' => $validated['tanggal_selesai'],
                    'jumlah_hari'     => $jumlahHari,
                    'alasan'          => $alasan,
                    'status'          => 'Disetujui',
                    'metode_ttd'      => $existing?->metode_ttd ?? 'manual',
                    'status_arsip'    => $existing?->status_arsip ?? 'menunggu_scan_manual',
                    'approved_by'     => $existing?->approved_by ?? $user->id,
                    'approved_at'     => $existing?->approved_at ?? now(),
                ];
                if ($nomorSurat !== null) {
                    $payload['nomor_surat'] = $nomorSurat;
                }

                if ($existing) {
                    $existing->update($payload);
                    $saved = $existing;
                } else {
                    $saved = PengajuanCuti::create($payload);
                }

                \App\Services\ActivityLoggerService::log(
                    activityType: $existing ? 'UPDATE' : 'CREATE',
                    description: "Koreksi rekap {$jenis} tahun {$tahun} pegawai ID #{$pegawai->id} ({$validated['tanggal_mulai']} s.d. {$validated['tanggal_selesai']}, {$jumlahHari} hari).",
                    subjectType: 'PengajuanCuti',
                    subjectId: $saved->id,
                    changes: $payload,
                    user: $user
                );
            }

            // Jika jenisnya Cuti Tahunan, sinkronkan juga kuota_cuti_pegawai tahun tersebut agar SISA & 2026 (N) selalu konsisten
            if ($jenis === 'Cuti Tahunan') {
                $totalTahunan = (int) PengajuanCuti::where('pegawai_id', $pegawai->id)
                    ->where('jenis_cuti', 'like', '%Tahunan%')
                    ->whereIn('status', ['Disetujui', 'Selesai', 'disetujui', 'selesai'])
                    ->where(function ($q) use ($tahun) {
                        $q->whereYear('tanggal_mulai', $tahun)
                          ->orWhereYear('tanggal_selesai', $tahun);
                    })
                    ->sum('jumlah_hari');

                $kuotaRec = \App\Models\KuotaCutiPegawai::where('pegawai_id', $pegawai->id)->where('tahun', $tahun)->first();
                $kuotaAwal = (int) ($kuotaRec?->kuota_awal ?? 12);
                \App\Models\KuotaCutiPegawai::updateOrCreate(
                    ['pegawai_id' => $pegawai->id, 'tahun' => $tahun],
                    [
                        'kuota_awal'          => $kuotaAwal,
                        'kuota_terpakai'      => min($kuotaAwal, $totalTahunan),
                        'sisa_kuota'          => max(0, $kuotaAwal - $totalTahunan),
                        'catatan_penyesuaian' => $kuotaRec?->catatan_penyesuaian ?? "Sinkron otomatis koreksi rekap {$tahun}",
                        'updated_by'          => $user->id,
                    ]
                );
            }
        });

        $pesan = $jumlahHari === 0
            ? "Data {$jenis} tahun {$tahun} untuk {$pegawai->nama} berhasil dikosongkan dan disinkronkan."
            : "Koreksi {$jenis} tahun {$tahun} untuk {$pegawai->nama} ({$jumlahHari} hari) berhasil disimpan dan disinkronkan ke seluruh modul.";

        return redirect()->back()->with('success', $pesan);
    }

    /**
     * Inisialisasi Massal (Bulk Seed) Kuota Awal Tahun Berjalan untuk Seluruh Pegawai ASN Aktif
     */
    public function bulkInitKuotaAdmin(Request $request)
    {
        $user = $request->user();
        if (!$user->hasRole('admin')) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'tahun'      => 'required|integer|min:2020|max:2035',
            'kuota_awal' => 'required|integer|min:1|max:30',
        ]);

        $tahun = (int) $validated['tahun'];
        $kuotaAwal = (int) $validated['kuota_awal'];

        $pegawaiAktif = Pegawai::where('status_pegawai', 'Aktif')->hanyaAsn()->get();
        $count = 0;

        foreach ($pegawaiAktif as $pegawai) {
            $exists = \App\Models\KuotaCutiPegawai::where('pegawai_id', $pegawai->id)
                ->where('tahun', $tahun)
                ->exists();

            if (!$exists) {
                \App\Models\KuotaCutiPegawai::create([
                    'pegawai_id'          => $pegawai->id,
                    'tahun'               => $tahun,
                    'kuota_awal'          => $kuotaAwal,
                    'kuota_terpakai'      => 0,
                    'sisa_kuota'          => $kuotaAwal,
                    'catatan_penyesuaian' => "Inisialisasi Otomatis Kuota Cuti Tahun {$tahun}",
                    'updated_by'          => $user->id,
                ]);
                $count++;
            }
        }

        \App\Services\ActivityLoggerService::log(
            activityType: 'CREATE',
            description: "Inisialisasi massal kuota cuti tahun {$tahun} (awal={$kuotaAwal} hari) pada {$count} pegawai ASN aktif.",
            subjectType: 'KuotaCutiPegawai',
            subjectId: null,
            changes: ['tahun' => $tahun, 'kuota_awal' => $kuotaAwal, 'affected_asn_count' => $count],
            user: $user
        );

        return redirect()->back()->with('success', "Inisialisasi kuota cuti tahun {$tahun} berhasil diterapkan pada {$count} pegawai ASN.");
    }

    /**
     * Ekspor Dokumen Resmi Rekapitulasi Kuota Cuti Tahunan (PDF)
     */
    public function exportRekapPdf(Request $request)
    {
        $user = $request->user();
        if (!$user->hasRole(['admin', 'pimpinan']) && !$user->canAccessExecutiveKepegawaianMenus()) {
            abort(403, 'Akses ditolak.');
        }

        $tahun = (int) $request->input('tahun', now()->year);
        $search = trim((string) $request->input('search', ''));
        $unitKerjaId = $request->filled('unit_kerja_id') ? (int) $request->input('unit_kerja_id') : null;
        $jenisPegawai = $request->input('jenis_pegawai');
        $statusAsn = $request->input('status_asn');
        $filter = strtolower(trim((string) $request->input('filter', '')));

        if ($filter === '' && ($jenisPegawai || $statusAsn)) {
            if ($jenisPegawai === 'Dosen' && $statusAsn === 'PNS') $filter = 'dosen_pns';
            elseif ($jenisPegawai === 'Dosen' && $statusAsn === 'PPPK') $filter = 'dosen_pppk';
            elseif ($jenisPegawai === 'Tendik' && $statusAsn === 'PNS') $filter = 'tendik_pns';
            elseif ($jenisPegawai === 'Tendik' && $statusAsn === 'PPPK') $filter = 'tendik_pppk';
        }

        $query = Pegawai::with(['unitKerja', 'jabatan', 'kuotaCuti', 'pengajuanCuti'])
            ->where('status_pegawai', 'Aktif')
            ->hanyaAsn();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('nidn_nuptk', 'like', "%{$search}%");
            });
        }

        if ($unitKerjaId) {
            $query->where('unit_kerja_id', $unitKerjaId);
        }

        $allAsn = $query->orderBy('nama')->get();

        $groups = [
            'dosen_pns'   => ['label' => 'I. DOSEN PNS', 'items' => $allAsn->filter(fn($p) => $p->kategori_kepegawaian === 'Dosen' && !$p->isPppk())->values()],
            'dosen_pppk'  => ['label' => 'II. DOSEN PPPK', 'items' => $allAsn->filter(fn($p) => $p->kategori_kepegawaian === 'Dosen' && $p->isPppk())->values()],
            'tendik_pns'  => ['label' => 'III. TENAGA KEPENDIDIKAN (TENDIK) PNS', 'items' => $allAsn->filter(fn($p) => $p->kategori_kepegawaian !== 'Dosen' && !$p->isPppk())->values()],
            'tendik_pppk' => ['label' => 'IV. TENAGA KEPENDIDIKAN (TENDIK) PPPK', 'items' => $allAsn->filter(fn($p) => $p->kategori_kepegawaian !== 'Dosen' && $p->isPppk())->values()],
        ];

        if ($filter && isset($groups[$filter])) {
            $groups = [$filter => $groups[$filter]];
        } else {
            // Hapus kelompok kosong (mis. Dosen PPPK = 0) saat mode semua agar PDF tetap ringkas
            $groups = array_filter($groups, fn($g) => $g['items']->isNotEmpty());
        }

        $pegawaiList = collect($groups)->flatMap(fn($g) => $g['items'])->values();
        $unitKerja = $unitKerjaId ? \App\Models\UnitKerja::find($unitKerjaId) : null;
        $kabagData = app(\App\Services\PejabatService::class)->getKabag();

        $pdf = Pdf::loadView('exports.pdf.rekap_kuota_cuti', compact('pegawaiList', 'groups', 'tahun', 'unitKerja', 'jenisPegawai', 'statusAsn', 'filter', 'kabagData'))
            ->setPaper('a4', 'landscape');

        $suffix = $filter ? '_' . strtoupper($filter) : '';
        return $pdf->stream("Rekap_Kuota_Cuti{$suffix}_FKP_{$tahun}.pdf");
    }

    /**
     * Buku Cuti Saya / Kartu Kendali Cuti Mandiri Pegawai (Self-Service)
     */
    public function bukuCutiSaya(Request $request)
    {
        $user = $request->user();
        $pegawai = $this->resolveUserPegawai($user);
        $canSelectPegawai = $user->hasRole('admin') || $user->hasRole('pimpinan') || $user->isAtasan();

        // Jika admin atau pimpinan ingin melihat buku cuti pegawai tertentu
        if ($canSelectPegawai && $request->filled('pegawai_id')) {
            $pegawai = Pegawai::findOrFail((int) $request->input('pegawai_id'));
        }

        // Fallback bagi akun Administrator murni yang belum memiliki pegawai_id
        if (!$pegawai && $canSelectPegawai) {
            $pegawai = Pegawai::where('status_pegawai', 'Aktif')->orderBy('nama')->first();
        }

        if (!$pegawai) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda belum terhubung dengan data pegawai.');
        }

        $tahun = (int) $request->input('tahun', now()->year);
        $catatanCuti = $pegawai->getCatatanCutiTahunan($tahun);
        $rekapBkn = $pegawai->getCutiRekapBkn($tahun);

        // Riwayat Transaksi Cuti yang telah diajukan/disetujui (sinkron dengan lintas tahun mulai/selesai)
        $riwayatCuti = PengajuanCuti::where('pegawai_id', $pegawai->id)
            ->where(function ($q) use ($tahun) {
                $q->whereYear('tanggal_mulai', $tahun)
                  ->orWhereYear('tanggal_selesai', $tahun);
            })
            ->orderBy('tanggal_mulai', 'asc')
            ->paginate(10)
            ->withQueryString();

        $pegawaiList = $canSelectPegawai
            ? Pegawai::where('status_pegawai', 'Aktif')->orderBy('nama')->get(['id', 'nama', 'nip', 'gelar_depan', 'gelar_belakang', 'status_asn', 'jenis_pegawai'])
            : collect();

        return view('pengajuan-cuti.buku-cuti', compact('pegawai', 'catatanCuti', 'rekapBkn', 'riwayatCuti', 'tahun', 'canSelectPegawai', 'pegawaiList'));
    }

    /**
     * Ekspor PDF Buku Cuti Mandiri Pegawai (Kartu Kendali Cuti)
     */
    public function exportBukuCutiPdf(Request $request)
    {
        $user = $request->user();
        $pegawai = $this->resolveUserPegawai($user);
        $canSelectPegawai = $user->hasRole('admin') || $user->hasRole('pimpinan') || $user->isAtasan();

        if ($canSelectPegawai && $request->filled('pegawai_id')) {
            $pegawai = Pegawai::findOrFail((int) $request->input('pegawai_id'));
        }

        if (!$pegawai && $canSelectPegawai) {
            $pegawai = Pegawai::where('status_pegawai', 'Aktif')->orderBy('nama')->first();
        }

        if (!$pegawai) {
            abort(404, 'Data pegawai tidak ditemukan.');
        }

        $tahun = (int) $request->input('tahun', now()->year);
        $catatanCuti = $pegawai->getCatatanCutiTahunan($tahun);

        $riwayatCuti = PengajuanCuti::where('pegawai_id', $pegawai->id)
            ->where(function ($q) use ($tahun) {
                $q->whereYear('tanggal_mulai', $tahun)
                  ->orWhereYear('tanggal_selesai', $tahun);
            })
            ->orderBy('tanggal_mulai', 'asc')
            ->get();

        $pdf = Pdf::loadView('exports.pdf.buku_cuti_pegawai', compact('pegawai', 'catatanCuti', 'riwayatCuti', 'tahun'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("Buku_Cuti_{$pegawai->nip}_{$tahun}.pdf");
    }

    /**
     * Dashboard Monitoring Eksekutif Cuti untuk Pimpinan (Dekan, Wadek II, Kabag Umum)
     */
    public function monitoringPimpinan(Request $request)
    {
        $user = $request->user();
        if (!$user->hasRole('pimpinan') && !$user->hasRole('admin') && !$user->isAtasan()) {
            abort(403, 'Menu ini khusus untuk jajaran Pimpinan & Pejabat Berwenang.');
        }

        $tahun = (int) $request->input('tahun', now()->year);

        // Statistik Utama (Sinkron penuh dengan Rekap Kuota Cuti — khusus ASN Aktif)
        $totalPegawaiAktif = Pegawai::where('status_pegawai', 'Aktif')->hanyaAsn()->count();
        $yearFilter = function ($q) use ($tahun) {
            $q->whereYear('tanggal_mulai', $tahun)
              ->orWhereYear('tanggal_selesai', $tahun);
        };

        $totalCutiTahunIni = PengajuanCuti::where($yearFilter)->count();
        $cutiDisetujui     = PengajuanCuti::where($yearFilter)->whereIn('status', ['Disetujui', 'Selesai'])->count();
        $cutiMenunggu      = PengajuanCuti::where($yearFilter)->whereIn('status', [
            'Menunggu Persetujuan',
            'Disetujui Atasan (Menunggu PYBMC)',
            'Disetujui Atasan (Menunggu Keputusan Akhir)'
        ])->count();

        // Pegawai dengan sisa cuti N-2 yang rawan hangus (jika ada sisa di N-2 > 0)
        $tahunN2 = $tahun - 2;
        $rawanHangusList = \App\Models\KuotaCutiPegawai::with(['pegawai.unitKerja', 'pegawai.jabatan'])
            ->where('tahun', $tahunN2)
            ->where('sisa_kuota', '>', 0)
            ->whereHas('pegawai', fn($q) => $q->where('status_pegawai', 'Aktif'))
            ->orderBy('sisa_kuota', 'desc')
            ->take(10)
            ->get();

        // Pengajuan cuti khusus (Cuti Melahirkan, Cuti Besar, CLTN, Cuti Sakit > 3 hari)
        $cutiKhusus = PengajuanCuti::with(['pegawai.unitKerja', 'pegawai.jabatan'])
            ->where($yearFilter)
            ->where(function ($q) {
                $q->whereIn('jenis_cuti', ['Cuti Melahirkan', 'Cuti Besar', 'Cuti di Luar Tanggungan Negara'])
                  ->orWhere(function ($sq) {
                      $sq->where('jenis_cuti', 'Cuti Sakit')->where('jumlah_hari', '>', 3);
                  });
            })
            ->latest('tanggal_mulai')
            ->take(10)
            ->get();

        // Rekap distribusi cuti per Unit Kerja
        $unitCutiStats = \App\Models\UnitKerja::withCount(['pegawai as jumlah_cuti' => function ($q) use ($yearFilter) {
            $q->whereHas('pengajuanCuti', function ($cq) use ($yearFilter) {
                $cq->where($yearFilter)->whereIn('status', ['Disetujui', 'Selesai']);
            });
        }])->get();

        return view('pengajuan-cuti.monitoring-pimpinan', compact(
            'tahun', 'totalPegawaiAktif', 'totalCutiTahunIni', 'cutiDisetujui',
            'cutiMenunggu', 'rawanHangusList', 'cutiKhusus', 'unitCutiStats'
        ));
    }
}
