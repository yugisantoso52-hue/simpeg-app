<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\TugasBelajar;
use App\Repositories\Contracts\TugasBelajarRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TugasBelajarService
{
    public function __construct(
        protected TugasBelajarRepositoryInterface $repository
    ) {}

    public function filter(?string $search, ?string $jenjang, ?string $status, ?int $pegawaiId = null, int $perPage = 10)
    {
        return $this->repository->filter($search, $jenjang, $status, $pegawaiId, $perPage);
    }

    public function statistics(?int $pegawaiId = null): array
    {
        return $this->repository->getStatistics($pegawaiId);
    }

    public function find(int $id): TugasBelajar
    {
        return $this->repository->findOrFail($id);
    }

    public function pegawaiList()
    {
        return \App\Support\DukOrdering::sort(
            Pegawai::with(\App\Support\DukOrdering::LIGHT_RELATIONS)->get(),
            true
        );
    }

    public function create(array $data, ?UploadedFile $fileSk = null, ?UploadedFile $fileProgress = null): TugasBelajar
    {
        return DB::transaction(function () use ($data, $fileSk, $fileProgress) {
            $pegawaiId = $data['pegawai_id'] ?? null;
            $jenisPengembangan = $data['jenis_pengembangan'] ?? 'Tugas Belajar';
            $data['jenis_pengembangan'] = $jenisPengembangan;

            if ($fileSk) {
                $data['file_sk'] = PegawaiStorageService::store(
                    $fileSk,
                    $pegawaiId,
                    'tugas_belajar',
                    'sk_' . $jenisPengembangan
                );
            }

            if ($fileProgress) {
                $data['file_laporan_progress'] = PegawaiStorageService::store(
                    $fileProgress,
                    $pegawaiId,
                    'tugas_belajar',
                    'progress_' . $jenisPengembangan
                );
            }

            $tugasBelajar = $this->repository->create($data);

            // Sinkronisasi status_pegawai
            $this->syncPegawaiStatus((int)$data['pegawai_id']);

            if (!empty($data['pegawai_id'])) {
                $pegawai = Pegawai::find($data['pegawai_id']);
                if ($pegawai) {
                    $jenisFormat = strtoupper(str_replace(' ', '_', $jenisPengembangan));
                    $driveService = app(GoogleDriveGasService::class);
                    if ($fileSk) {
                        $driveService->uploadDokumen($pegawai, $fileSk, "SK_{$jenisFormat}", '03_PENDIDIKAN_DIKLAT', "SK {$jenisPengembangan}");
                    }
                    if ($fileProgress) {
                        $driveService->uploadDokumen($pegawai, $fileProgress, "KHS_LAPORAN_PROGRESS", '03_PENDIDIKAN_DIKLAT', "Laporan Progress KHS {$jenisPengembangan}");
                    }
                }
            }

            return $tugasBelajar;
        });
    }

    public function update(int $id, array $data, ?UploadedFile $fileSk = null, ?UploadedFile $fileProgress = null): TugasBelajar
    {
        return DB::transaction(function () use ($id, $data, $fileSk, $fileProgress) {
            $existing = $this->repository->findOrFail($id);
            $pegawaiId = $data['pegawai_id'] ?? $existing->pegawai_id;
            $jenisPengembangan = $data['jenis_pengembangan'] ?? $existing->jenis_pengembangan ?? 'tubel';

            if ($fileSk) {
                if ($existing->file_sk) {
                    PegawaiStorageService::delete($existing->file_sk);
                }
                $data['file_sk'] = PegawaiStorageService::store(
                    $fileSk,
                    $pegawaiId,
                    'tugas_belajar',
                    'sk_' . $jenisPengembangan
                );
            }

            if ($fileProgress) {
                if ($existing->file_laporan_progress) {
                    PegawaiStorageService::delete($existing->file_laporan_progress);
                }
                $data['file_laporan_progress'] = PegawaiStorageService::store(
                    $fileProgress,
                    $pegawaiId,
                    'tugas_belajar',
                    'progress_' . $jenisPengembangan
                );
            }

            $tugasBelajar = $this->repository->update($id, $data);

            // Sinkronisasi status_pegawai
            $this->syncPegawaiStatus((int)($data['pegawai_id'] ?? $pegawaiId));

            $pegawai = Pegawai::find($pegawaiId);
            if ($pegawai) {
                $jenisFormat = strtoupper(str_replace(' ', '_', $jenisPengembangan));
                $driveService = app(GoogleDriveGasService::class);
                if ($fileSk) {
                    $driveService->uploadDokumen($pegawai, $fileSk, "SK_{$jenisFormat}", '03_PENDIDIKAN_DIKLAT', "Update SK {$jenisPengembangan}");
                }
                if ($fileProgress) {
                    $driveService->uploadDokumen($pegawai, $fileProgress, "KHS_LAPORAN_PROGRESS", '03_PENDIDIKAN_DIKLAT', "Update Laporan Progress KHS");
                }
            }

            return $tugasBelajar;
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $existing = $this->repository->findOrFail($id);
            $pegawaiId = $existing->pegawai_id;

            if ($existing->file_sk) {
                PegawaiStorageService::delete($existing->file_sk);
            }
            if ($existing->file_laporan_progress) {
                PegawaiStorageService::delete($existing->file_laporan_progress);
            }

            $deleted = $this->repository->delete($id);

            // Sinkronisasi status_pegawai setelah penghapusan
            $this->syncPegawaiStatus($pegawaiId);

            return $deleted;
        });
    }

    /**
     * Sinkronisasi Status Pegawai di Tabel Master Pegawai
     */
    protected function syncPegawaiStatus(int $pegawaiId): void
    {
        $pegawai = Pegawai::find($pegawaiId);
        if (!$pegawai) {
            return;
        }

        // Cek apakah ada tugas belajar aktif (Sedang Studi / Perpanjangan / Aktif)
        $hasActiveTubel = TugasBelajar::where('pegawai_id', $pegawaiId)
            ->whereIn('jenis_pengembangan', ['Tugas Belajar', 'tubel', 'TUGAS BELAJAR'])
            ->whereIn('status_studi', ['Sedang Studi', 'Perpanjangan', 'Aktif', 'aktif'])
            ->exists();

        if ($hasActiveTubel) {
            $pegawai->update(['status_pegawai' => Pegawai::STATUS_TUGAS_BELAJAR]);
        } else {
            // Jika sebelumnya Tugas Belajar dan sekarang sudah tidak ada tubel aktif, kembalikan ke Aktif
            if ($pegawai->status_pegawai === Pegawai::STATUS_TUGAS_BELAJAR) {
                $pegawai->update(['status_pegawai' => Pegawai::STATUS_AKTIF]);
            }
        }

        \Illuminate\Support\Facades\Cache::forget('dashboard_abk_summary_v2');
        \Illuminate\Support\Facades\Cache::forget('dashboard_statistics');
        \Illuminate\Support\Facades\Cache::forget('dashboard_akademik_stats');
    }
}
