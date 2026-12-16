<?php

namespace App\Services;

use App\Models\ArsipDokumen;
use App\Models\LayananSurat;
use App\Models\PengajuanCuti;
use App\Models\PengajuanKarir;
use App\Models\UsulanSatyalancana;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ArsipPersuratanService
{
    public const STATUS_BELUM = 'belum_diarsipkan';
    public const STATUS_MENUNGGU_SCAN = 'menunggu_scan_manual';
    public const STATUS_TERARSIP = 'terarsip';

    /**
     * Resolve model berdasarkan kode modul dan ID.
     */
    public function resolveModel(string $modul, int $id): Model
    {
        return match ($modul) {
            'surat' => LayananSurat::with('pegawai.unitKerja')->findOrFail($id),
            'karir' => PengajuanKarir::with('pegawai.unitKerja')->findOrFail($id),
            'satya' => UsulanSatyalancana::with('pegawai.unitKerja')->findOrFail($id),
            'cuti'  => PengajuanCuti::with('pegawai.unitKerja')->findOrFail($id),
            default => abort(404, 'Modul persuratan tidak dikenali.'),
        };
    }

    /**
     * Sinkronisasi status pengarsipan otomatis tepat setelah dokumen disahkan/disetujui.
     */
    public function syncAfterApproval(Model $model, string $modul, ?int $actorUserId = null): void
    {
        $metode = ($model->metode_ttd ?: 'elektronik') === 'manual' ? 'manual' : 'elektronik';

        if ($metode === 'manual') {
            if (empty($model->file_arsip_final)) {
                $model->update([
                    'status_arsip' => self::STATUS_MENUNGGU_SCAN,
                ]);
            } else {
                $model->update([
                    'status_arsip'  => self::STATUS_TERARSIP,
                    'diarsipkan_at' => $model->diarsipkan_at ?? now(),
                    'diarsipkan_by' => $model->diarsipkan_by ?? $actorUserId,
                ]);
            }
            return;
        }

        // Jalur Elektronik (TTE & Paraf Elektronik) -> otomatis Terarsip
        $model->update([
            'status_arsip'  => self::STATUS_TERARSIP,
            'diarsipkan_at' => $model->diarsipkan_at ?? now(),
            'diarsipkan_by' => $model->diarsipkan_by ?? $actorUserId,
        ]);

        $this->recordToArsipDokumen($model, $modul, 'elektronik', null, $actorUserId);
    }

    /**
     * Unggah scan berkas final (TTD & Paraf Manual basah + stempel) ke disk privat (local)
     * dan padukan ke ArsipDokumen. Wajib berstatus final (Disetujui / Selesai).
     */
    public function uploadScanManual(string $modul, int $id, UploadedFile $file, int $actorUserId): Model
    {
        $model = $this->resolveModel($modul, $id);

        if (!$this->isFinalStatus($model, $modul)) {
            throw ValidationException::withMessages([
                'file_arsip_final' => 'Scan arsip final (TTD & Paraf Manual) hanya dapat diunggah setelah dokumen berstatus final (Disetujui / Selesai).',
            ]);
        }

        $tahun = ($model->created_at ? $model->created_at->format('Y') : date('Y'));
        $nip   = preg_replace('/[^0-9A-Za-z_-]/', '', (string) ($model->pegawai?->nip ?? 'NO_NIP'));
        $ext   = strtolower($file->getClientOriginalExtension() ?: 'pdf');
        $safeName = sprintf('ARSIP_%s_%d_%s_%s.%s', strtoupper($modul), $model->id, $nip, now()->format('YmdHis'), $ext);

        $dir = "arsip_final/{$tahun}/{$modul}";
        $storedPath = $file->storeAs($dir, $safeName, 'local');

        // Hapus file scan lama jika diganti (baik dari disk privat local maupun legacy public)
        if (!empty($model->file_arsip_final) && $model->file_arsip_final !== $storedPath) {
            foreach (['local', 'public'] as $diskName) {
                if (Storage::disk($diskName)->exists($model->file_arsip_final)) {
                    Storage::disk($diskName)->delete($model->file_arsip_final);
                }
            }
        }

        $model->update([
            'metode_ttd'       => 'manual',
            'file_arsip_final' => $storedPath,
            'status_arsip'     => self::STATUS_TERARSIP,
            'diarsipkan_at'    => now(),
            'diarsipkan_by'    => $actorUserId,
        ]);

        $this->recordToArsipDokumen($model, $modul, 'manual', [
            'path'          => $storedPath,
            'nama_asli'     => $file->getClientOriginalName(),
            'nama_sistem'   => $safeName,
            'mime_type'     => $file->getMimeType() ?: 'application/pdf',
            'ukuran_file'   => $file->getSize() ?: 0,
            'checksum'      => @hash_file('sha256', $file->getRealPath()) ?: null,
        ], $actorUserId);

        ActivityLoggerService::log(
            activityType: 'UPLOAD',
            description: "Mengunggah scan arsip final manual ({$modul} #{$model->id}): {$safeName}",
            subjectType: class_basename($model),
            subjectId: $model->id,
            changes: [
                'modul'            => $modul,
                'metode_ttd'       => 'manual',
                'status_arsip'     => self::STATUS_TERARSIP,
                'file_arsip_final' => $storedPath,
            ]
        );

        return $model->fresh(['pegawai.unitKerja']);
    }

    /**
     * Resolve path fisik file scan final (prioritas disk privat local, fallback legacy public).
     */
    public function resolveScanFilePath(Model $model): ?string
    {
        $path = trim((string) ($model->file_arsip_final ?? ''));
        if ($path === '') {
            return null;
        }

        foreach (['local', 'public'] as $diskName) {
            if (Storage::disk($diskName)->exists($path)) {
                return Storage::disk($diskName)->path($path);
            }
        }

        return null;
    }

    /**
     * Ubah metode TTD & Paraf (elektronik / manual) sejak tahap Screening Admin maupun sesudahnya.
     */
    public function updateMetodeTtd(string $modul, int $id, string $metodeTtd, ?int $actorUserId = null): Model
    {
        $metode = $metodeTtd === 'manual' ? 'manual' : 'elektronik';
        $model = $this->resolveModel($modul, $id);

        $update = ['metode_ttd' => $metode];
        if ($this->isFinalStatus($model, $modul)) {
            if ($metode === 'elektronik') {
                $update['status_arsip']  = self::STATUS_TERARSIP;
                $update['diarsipkan_at'] = $model->diarsipkan_at ?? now();
                $update['diarsipkan_by'] = $model->diarsipkan_by ?? $actorUserId;
            } else {
                $update['status_arsip'] = !empty($model->file_arsip_final)
                    ? self::STATUS_TERARSIP
                    : self::STATUS_MENUNGGU_SCAN;
            }
        }

        $model->update($update);

        if ($this->isFinalStatus($model, $modul) && $metode === 'elektronik') {
            $this->recordToArsipDokumen($model, $modul, 'elektronik', null, $actorUserId);
        }

        return $model;
    }

    /**
     * Cek apakah dokumen pada modul tertentu sudah berstatus final / disetujui.
     */
    public function isFinalStatus(Model $model, string $modul): bool
    {
        $status = strtolower((string) $model->status);
        return match ($modul) {
            'surat' => in_array($status, ['selesai', 'disetujui'], true),
            'karir' => in_array($status, ['disetujui', 'selesai', 'disetujui_dekan', 'disetujui_wd2'], true),
            'satya' => in_array($status, ['disetujui_wd2', 'selesai', 'disetujui'], true),
            'cuti'  => in_array($status, ['disetujui', 'selesai'], true),
            default => false,
        };
    }

    /**
     * Catat atau perbarui metadata arsip surat keluar final ke tabel polimorfik `arsip_dokumen`.
     */
    protected function recordToArsipDokumen(Model $model, string $modul, string $metode, ?array $fileMeta, ?int $actorUserId): void
    {
        try {
            $jenisLabel = match ($modul) {
                'surat' => 'E-SURAT AKTIF / LAYANAN SURAT',
                'karir' => 'USULAN ' . strtoupper((string) ($model->jenis_pengajuan ?? 'KARIR')),
                'satya' => 'USULAN SATYALANCANA',
                'cuti'  => 'SURAT IZIN CUTI',
                default => 'SURAT KELUAR',
            };

            $nomorSurat = match ($modul) {
                'satya' => $model->nomor_surat_usulan ?? null,
                default => $model->nomor_surat ?? null,
            };

            $tanggalDok = match ($modul) {
                'surat' => $model->ttd_pimpinan_at ?? $model->tanggal_surat ?? $model->updated_at,
                'karir' => $model->ttd_dekan_at ?? $model->paraf_wd2_at ?? $model->updated_at,
                'satya' => $model->ttd_wd2_at ?? $model->updated_at,
                'cuti'  => $model->approved_at ?? $model->updated_at,
                default => $model->updated_at,
            };

            $namaSistem = $fileMeta['nama_sistem']
                ?? sprintf('TTE_%s_%d_%s.pdf', strtoupper($modul), $model->id, now()->format('Ymd'));
            $namaAsli = $fileMeta['nama_asli'] ?? $namaSistem;

            $ketMetode = $metode === 'manual'
                ? 'Arsip Final [TTD & Paraf Manual - Scan Basah]'
                : 'Arsip Final [TTE & Paraf Elektronik]';

            $pegawaiSyncUuid = $model->pegawai?->sync_uuid ?: (string) Str::uuid();
            $checksum = $fileMeta['checksum']
                ?? hash('sha256', get_class($model) . ':' . $model->id . ':' . ($nomorSurat ?? '') . ':' . $metode);

            ArsipDokumen::updateOrCreate(
                [
                    'documentable_type' => get_class($model),
                    'documentable_id'   => $model->id,
                    'kategori'          => 'SURAT_KELUAR_FINAL',
                ],
                [
                    'sync_uuid'              => (string) Str::uuid(),
                    'pegawai_sync_uuid'      => $pegawaiSyncUuid,
                    'pegawai_id'             => $model->pegawai_id,
                    'documentable_sync_uuid' => $model->sync_uuid ?? null,
                    'jenis_dokumen'          => $jenisLabel,
                    'nama_file_sistem'       => $namaSistem,
                    'nama_file_asli'         => $namaAsli,
                    'mime_type'              => $fileMeta['mime_type'] ?? 'application/pdf',
                    'ukuran_file'            => $fileMeta['ukuran_file'] ?? 0,
                    'checksum'               => $checksum,
                    'storage_driver'         => $metode === 'manual' ? 'local' : 'virtual_tte',
                    'status_sync'            => 'LOCAL_ONLY',
                    'tanggal_dokumen'        => $tanggalDok ? Carbon::parse($tanggalDok)->toDateString() : now()->toDateString(),
                    'nomor_dokumen'          => $nomorSurat,
                    'keterangan'             => $ketMetode,
                    'created_by'             => $actorUserId,
                    'is_active'              => true,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Gagal menyinkronkan arsip surat keluar final ke arsip_dokumen: ' . $e->getMessage());
        }
    }

    /**
     * Ambil seluruh rekapitulasi surat keluar & pengajuan lintas 4 modul (TTE Elektronik + TTD Manual).
     */
    public function getUnifiedRecords(array $filters = []): array
    {
        $tahunFilter  = $filters['tahun'] ?? '';
        $modulFilter  = $filters['modul'] ?? 'semua';
        $metodeFilter = $filters['metode_ttd'] ?? 'semua';
        $arsipFilter  = $filters['status_arsip'] ?? 'semua';
        $scopeFilter  = $filters['scope'] ?? 'final'; // 'final' (selesai/disetujui) atau 'semua'
        $search       = strtolower(trim((string) ($filters['search'] ?? '')));

        $formatNama = function ($pegawai): string {
            if (!$pegawai) return '-';
            return trim(($pegawai->gelar_depan ? $pegawai->gelar_depan . ' ' : '')
                . $pegawai->nama
                . ($pegawai->gelar_belakang ? ', ' . $pegawai->gelar_belakang : ''));
        };

        $items = collect();

        // 1. E-Surat Aktif / Layanan Surat
        if ($modulFilter === 'semua' || $modulFilter === 'surat') {
            $q = LayananSurat::with(['pegawai.unitKerja']);
            if ($scopeFilter === 'final') {
                $q->whereIn('status', ['selesai', 'disetujui']);
            } else {
                $q->whereNotIn('status', ['ditolak', 'dibatalkan']);
            }
            foreach ($q->latest('id')->get() as $s) {
                $metode = ($s->metode_ttd ?: 'elektronik') === 'manual' ? 'manual' : 'elektronik';
                $isFinal = $this->isFinalStatus($s, 'surat');
                $statusArsip = $this->resolveEffectiveArsipStatus($s, $metode, $isFinal);
                $tgl = $s->ttd_pimpinan_at ?? $s->tanggal_surat ?? $s->created_at;

                $items->push([
                    'id'                 => $s->id,
                    'modul'              => 'surat',
                    'modul_label'        => 'E-Surat Aktif',
                    'judul'              => ucwords(str_replace('_', ' ', $s->jenis_surat ?? 'Surat Keterangan Aktif')),
                    'nomor_surat'        => $s->nomor_surat ?: 'Belum bernomor',
                    'pegawai_nama'       => $formatNama($s->pegawai),
                    'pegawai_nip'        => $s->pegawai?->nip ?? '-',
                    'unit_kerja'         => $s->pegawai?->unitKerja?->nama_unit ?? 'Fakultas Keperawatan',
                    'tanggal_raw'        => $tgl ? Carbon::parse($tgl) : $s->created_at,
                    'tanggal_label'      => $tgl ? Carbon::parse($tgl)->translatedFormat('d M Y') : '-',
                    'tahun'              => $tgl ? Carbon::parse($tgl)->format('Y') : date('Y'),
                    'metode_ttd'         => $metode,
                    'status'             => $s->status,
                    'is_final'           => $isFinal,
                    'status_arsip'       => $statusArsip,
                    'file_arsip_final'   => $s->file_arsip_final,
                    'diarsipkan_at'      => $s->diarsipkan_at ? $s->diarsipkan_at->translatedFormat('d M Y H:i') : null,
                    'url_detail'         => route('layanan-surat.index', ['search' => $s->pegawai?->nip ?: $s->pegawai?->nama]),
                    'url_cetak_tte'      => route('layanan-surat.surat-aktif.cetak', ['id' => $s->id, 'metode_ttd' => 'elektronik']),
                    'url_cetak_manual'   => route('layanan-surat.surat-aktif.cetak', ['id' => $s->id, 'metode_ttd' => 'manual']),
                    'url_scan_final'     => $s->file_arsip_final ? route('arsip-persuratan.preview-scan', ['modul' => 'surat', 'id' => $s->id]) : null,
                ]);
            }
        }

        // 2. Pengajuan Karir (KGB & KP)
        if ($modulFilter === 'semua' || $modulFilter === 'karir') {
            $q = PengajuanKarir::with(['pegawai.unitKerja']);
            if ($scopeFilter === 'final') {
                $q->whereIn('status', ['disetujui', 'selesai', 'disetujui_dekan', 'disetujui_wd2']);
            } else {
                $q->whereNotIn('status', ['ditolak', 'dibatalkan']);
            }
            foreach ($q->latest('id')->get() as $k) {
                $metode = ($k->metode_ttd ?: 'elektronik') === 'manual' ? 'manual' : 'elektronik';
                $isFinal = $this->isFinalStatus($k, 'karir');
                $statusArsip = $this->resolveEffectiveArsipStatus($k, $metode, $isFinal);
                $tgl = $k->ttd_dekan_at ?? $k->paraf_wd2_at ?? $k->created_at;
                $isKgb = strtoupper((string) $k->jenis_pengajuan) === 'KGB';
                $cetakRoute = $isKgb ? 'reports.kgb.pdf' : 'reports.kp.pdf';

                $items->push([
                    'id'                 => $k->id,
                    'modul'              => 'karir',
                    'modul_label'        => $isKgb ? 'Usulan KGB' : 'Usulan KP',
                    'judul'              => $isKgb ? 'Kenaikan Gaji Berkala (KGB)' : 'Usulan Kenaikan Pangkat (KP)',
                    'nomor_surat'        => $k->nomor_surat ?: 'Belum bernomor',
                    'pegawai_nama'       => $formatNama($k->pegawai),
                    'pegawai_nip'        => $k->pegawai?->nip ?? '-',
                    'unit_kerja'         => $k->pegawai?->unitKerja?->nama_unit ?? 'Fakultas Keperawatan',
                    'tanggal_raw'        => $tgl ? Carbon::parse($tgl) : $k->created_at,
                    'tanggal_label'      => $tgl ? Carbon::parse($tgl)->translatedFormat('d M Y') : '-',
                    'tahun'              => $tgl ? Carbon::parse($tgl)->format('Y') : date('Y'),
                    'metode_ttd'         => $metode,
                    'status'             => $k->status,
                    'is_final'           => $isFinal,
                    'status_arsip'       => $statusArsip,
                    'file_arsip_final'   => $k->file_arsip_final,
                    'diarsipkan_at'      => $k->diarsipkan_at ? $k->diarsipkan_at->translatedFormat('d M Y H:i') : null,
                    'url_detail'         => route('pengajuan-karir.show', $k->id),
                    'url_cetak_tte'      => route($cetakRoute, ['id' => $k->id, 'metode_ttd' => 'elektronik']),
                    'url_cetak_manual'   => route($cetakRoute, ['id' => $k->id, 'metode_ttd' => 'manual']),
                    'url_scan_final'     => $k->file_arsip_final ? route('arsip-persuratan.preview-scan', ['modul' => 'karir', 'id' => $k->id]) : null,
                ]);
            }
        }

        // 3. Usulan Satyalancana
        if ($modulFilter === 'semua' || $modulFilter === 'satya') {
            $q = UsulanSatyalancana::with(['pegawai.unitKerja']);
            if ($scopeFilter === 'final') {
                $q->whereIn('status', ['disetujui_wd2', 'selesai', 'disetujui']);
            } else {
                $q->whereNotIn('status', ['ditolak', 'dibatalkan']);
            }
            foreach ($q->latest('id')->get() as $st) {
                $metode = ($st->metode_ttd ?: 'elektronik') === 'manual' ? 'manual' : 'elektronik';
                $isFinal = $this->isFinalStatus($st, 'satya');
                $statusArsip = $this->resolveEffectiveArsipStatus($st, $metode, $isFinal);
                $tgl = $st->ttd_wd2_at ?? $st->created_at;

                $items->push([
                    'id'                 => $st->id,
                    'modul'              => 'satya',
                    'modul_label'        => 'Satyalancana',
                    'judul'              => 'Satyalancana Karya Satya ' . ($st->kategori ?: ''),
                    'nomor_surat'        => $st->nomor_surat_usulan ?: 'Belum bernomor',
                    'pegawai_nama'       => $formatNama($st->pegawai),
                    'pegawai_nip'        => $st->pegawai?->nip ?? '-',
                    'unit_kerja'         => $st->pegawai?->unitKerja?->nama_unit ?? 'Fakultas Keperawatan',
                    'tanggal_raw'        => $tgl ? Carbon::parse($tgl) : $st->created_at,
                    'tanggal_label'      => $tgl ? Carbon::parse($tgl)->translatedFormat('d M Y') : '-',
                    'tahun'              => $tgl ? Carbon::parse($tgl)->format('Y') : date('Y'),
                    'metode_ttd'         => $metode,
                    'status'             => $st->status,
                    'is_final'           => $isFinal,
                    'status_arsip'       => $statusArsip,
                    'file_arsip_final'   => $st->file_arsip_final,
                    'diarsipkan_at'      => $st->diarsipkan_at ? $st->diarsipkan_at->translatedFormat('d M Y H:i') : null,
                    'url_detail'         => route('satyalancana.show', $st->id),
                    'url_cetak_tte'      => route('satyalancana.cetak-pdf', ['id' => $st->id, 'metode_ttd' => 'elektronik']),
                    'url_cetak_manual'   => route('satyalancana.cetak-pdf', ['id' => $st->id, 'metode_ttd' => 'manual']),
                    'url_scan_final'     => $st->file_arsip_final ? route('arsip-persuratan.preview-scan', ['modul' => 'satya', 'id' => $st->id]) : null,
                ]);
            }
        }

        // 4. E-Cuti Pegawai
        if ($modulFilter === 'semua' || $modulFilter === 'cuti') {
            $q = PengajuanCuti::with(['pegawai.unitKerja']);
            if ($scopeFilter === 'final') {
                $q->whereIn('status', ['Disetujui', 'disetujui', 'Selesai', 'selesai']);
            } else {
                $q->whereNotIn('status', ['Ditolak', 'Dibatalkan', 'ditolak', 'dibatalkan']);
            }
            foreach ($q->latest('id')->get() as $c) {
                $metode = ($c->metode_ttd ?: 'elektronik') === 'manual' ? 'manual' : 'elektronik';
                $isFinal = $this->isFinalStatus($c, 'cuti');
                $statusArsip = $this->resolveEffectiveArsipStatus($c, $metode, $isFinal);
                $tgl = $c->approved_at ?? $c->tanggal_mulai ?? $c->created_at;

                $items->push([
                    'id'                 => $c->id,
                    'modul'              => 'cuti',
                    'modul_label'        => 'E-Cuti Pegawai',
                    'judul'              => ($c->jenis_cuti ?: 'Cuti') . ' (' . ($c->jumlah_hari ?: 1) . ' Hari)',
                    'nomor_surat'        => $c->nomor_surat ?: 'Belum bernomor',
                    'pegawai_nama'       => $formatNama($c->pegawai),
                    'pegawai_nip'        => $c->pegawai?->nip ?? '-',
                    'unit_kerja'         => $c->pegawai?->unitKerja?->nama_unit ?? 'Fakultas Keperawatan',
                    'tanggal_raw'        => $tgl ? Carbon::parse($tgl) : $c->created_at,
                    'tanggal_label'      => $tgl ? Carbon::parse($tgl)->translatedFormat('d M Y') : '-',
                    'tahun'              => $tgl ? Carbon::parse($tgl)->format('Y') : date('Y'),
                    'metode_ttd'         => $metode,
                    'status'             => $c->status,
                    'is_final'           => $isFinal,
                    'status_arsip'       => $statusArsip,
                    'file_arsip_final'   => $c->file_arsip_final,
                    'diarsipkan_at'      => $c->diarsipkan_at ? $c->diarsipkan_at->translatedFormat('d M Y H:i') : null,
                    'url_detail'         => route('pengajuan-cuti.show', $c->id),
                    'url_cetak_tte'      => route('pengajuan-cuti.cetak-pdf', ['id' => $c->id, 'metode_ttd' => 'elektronik']),
                    'url_cetak_manual'   => route('pengajuan-cuti.cetak-pdf', ['id' => $c->id, 'metode_ttd' => 'manual']),
                    'url_scan_final'     => $c->file_arsip_final ? route('arsip-persuratan.preview-scan', ['modul' => 'cuti', 'id' => $c->id]) : null,
                ]);
            }
        }

        // Hitung statistik sebelum filter metode/arsip agar KPI tetap informatif untuk tahun/modul terpilih
        $byYear = $tahunFilter
            ? $items->filter(fn ($i) => (string) $i['tahun'] === (string) $tahunFilter)
            : $items;

        $totalAll    = $byYear->count();
        $totalElek   = $byYear->where('metode_ttd', 'elektronik')->count();
        $totalManual = $byYear->where('metode_ttd', 'manual')->count();
        $totalArsip  = $byYear->where('status_arsip', self::STATUS_TERARSIP)->count();
        $totalWait   = $byYear->where('status_arsip', self::STATUS_MENUNGGU_SCAN)->count();

        $stats = [
            'total'             => $totalAll,
            'elektronik'        => $totalElek,
            'manual'            => $totalManual,
            'terarsip'          => $totalArsip,
            'menunggu_scan'     => $totalWait,
            'persen_elektronik' => $totalAll > 0 ? round(($totalElek / $totalAll) * 100, 1) : 0,
            'persen_manual'     => $totalAll > 0 ? round(($totalManual / $totalAll) * 100, 1) : 0,
        ];

        // Terapkan filter metode, status arsip, dan pencarian
        $filtered = $byYear
            ->when($metodeFilter !== 'semua', fn (Collection $c) => $c->where('metode_ttd', $metodeFilter))
            ->when($arsipFilter !== 'semua', fn (Collection $c) => $c->where('status_arsip', $arsipFilter))
            ->when($search !== '', function (Collection $c) use ($search) {
                return $c->filter(function ($i) use ($search) {
                    return str_contains(strtolower($i['nomor_surat']), $search)
                        || str_contains(strtolower($i['pegawai_nama']), $search)
                        || str_contains(strtolower($i['pegawai_nip']), $search)
                        || str_contains(strtolower($i['judul']), $search);
                });
            })
            ->sortByDesc(fn ($i) => $i['tanggal_raw'] ? $i['tanggal_raw']->timestamp : 0)
            ->values();

        return [
            'records' => $filtered,
            'stats'   => $stats,
        ];
    }

    protected function resolveEffectiveArsipStatus(Model $model, string $metode, bool $isFinal): string
    {
        if (!empty($model->status_arsip) && $model->status_arsip !== self::STATUS_BELUM) {
            return $model->status_arsip;
        }
        if (!$isFinal) {
            return self::STATUS_BELUM;
        }
        if ($metode === 'manual') {
            return !empty($model->file_arsip_final) ? self::STATUS_TERARSIP : self::STATUS_MENUNGGU_SCAN;
        }
        return self::STATUS_TERARSIP;
    }
}
