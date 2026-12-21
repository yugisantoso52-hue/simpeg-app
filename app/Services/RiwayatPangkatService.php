<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\Golongan;
use App\Repositories\Contracts\RiwayatPangkatRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class RiwayatPangkatService
{
    public function __construct(
        protected RiwayatPangkatRepositoryInterface $repository
    ) {
    }

    /**
     * Search
     */
    public function search(
        ?string $search,
        int $perPage = 10
    ) {
        return $this->repository->search(
            $search,
            $perPage
        );
    }

    /**
     * Filter
     */
    public function filter(
        ?string $search,
        ?string $status,
        int $perPage = 10,
        ?int $pegawaiId = null
    ) {
        return $this->repository->filter(
            $search,
            $status,
            $perPage,
            $pegawaiId
        );
    }

    /**
     * Detail
     */
    public function find(
        int $id
    ) {
        return $this->repository->findOrFail($id);
    }

    /**
     * Data Pegawai
     */
    public function pegawai(?int $pegawaiId = null)
    {
        return \App\Support\DukOrdering::sort(
            Pegawai::with(\App\Support\DukOrdering::LIGHT_RELATIONS)
                ->when($pegawaiId, fn($q) => $q->where('id', $pegawaiId))
                ->get(),
            true
        );
    }

    /**
     * Data Golongan
     */
    public function golongan()
    {
        return Golongan::pns()->ordered()->get();
    }

    /**
     * Simpan Riwayat Pangkat
     */
    public function create(
        array $data,
        $file = null
    ) {
        return DB::transaction(function () use ($data, $file) {

            if ($file) {
                $data['file_sk'] = PegawaiStorageService::store(
                    $file,
                    $data['pegawai_id'] ?? null,
                    'sk_pangkat'
                );
            }

            $data['status'] = 'aktif';

            // 1. Nonaktifkan pangkat sebelumnya
            $this->repository->nonaktifkanRiwayatAktif(
                $data['pegawai_id']
            );

            // 2. Buat record riwayat pangkat baru
            $riwayat = $this->repository->createRiwayat($data);

            // 3. Update data pangkat aktif terbaru di tabel Pegawai (Gunakan null-check Carbon)
            $updatePegawai = [
                'golongan_id'                 => $data['golongan_id'],
                'tmt_pangkat_terakhir'        => $data['tmt'] ?? null,
                'nomor_sk_pangkat_terakhir'   => $data['nomor_sk'] ?? null,
                'tanggal_sk_pangkat_terakhir' => $data['tanggal_sk'] ?? null,
                'kp_berikutnya'               => !empty($data['tmt']) ? Carbon::parse($data['tmt'])->addYears(4) : null,
            ];
            if (!empty($riwayat->file_sk)) {
                $updatePegawai['file_sk_pangkat_terakhir'] = $riwayat->file_sk;
            }
            $pegawai = Pegawai::find($data['pegawai_id']);
            if ($pegawai) {
                $pegawai->update($updatePegawai);
                app(PegawaiService::class)->syncPegawaiFromHistories($pegawai);
            }

            return $riwayat;
        });
    }

    /**
     * Update Riwayat Pangkat
     */
    public function update(
        int $id,
        array $data,
        $file = null
    ) {
        return DB::transaction(function () use ($id, $data, $file) {

            $riwayat = $this->repository->findOrFail($id);

            if ($file) {
                if ($riwayat->file_sk) {
                    PegawaiStorageService::delete($riwayat->file_sk);
                }

                $pegawaiTarget = $data['pegawai_id'] ?? $riwayat->pegawai_id;
                $data['file_sk'] = PegawaiStorageService::store(
                    $file,
                    $pegawaiTarget,
                    'sk_pangkat'
                );
            }

            // Set status menjadi aktif saat diperbarui
            $data['status'] = 'aktif';

            // 1. Nonaktifkan riwayat pangkat lainnya milik pegawai ini terlebih dahulu
            $this->repository->nonaktifkanRiwayatAktif(
                $riwayat->pegawai_id
            );

            // 2. Update record riwayat pangkat ini
            $riwayatUpdated = $this->repository->updateRiwayat(
                $id,
                $data
            );

            // 3. Guard Carbon::parse(null) agar tidak crash jika tmt null
            $kpBerikutnya = !empty($riwayatUpdated->tmt) 
                ? Carbon::parse($riwayatUpdated->tmt)->addYears(4) 
                : null;

            $updatePegawai = [
                'golongan_id'                 => $riwayatUpdated->golongan_id,
                'tmt_pangkat_terakhir'        => $riwayatUpdated->tmt,
                'nomor_sk_pangkat_terakhir'   => $riwayatUpdated->nomor_sk ?? null,
                'tanggal_sk_pangkat_terakhir' => $riwayatUpdated->tanggal_sk ?? null,
                'kp_berikutnya'               => $kpBerikutnya,
            ];
            if (!empty($riwayatUpdated->file_sk)) {
                $updatePegawai['file_sk_pangkat_terakhir'] = $riwayatUpdated->file_sk;
            }
            $pegawai = Pegawai::find($riwayatUpdated->pegawai_id);
            if ($pegawai) {
                $pegawai->update($updatePegawai);
                app(PegawaiService::class)->syncPegawaiFromHistories($pegawai);
            }

            return $riwayatUpdated;
        });
    }

    /**
     * Hapus Riwayat Pangkat
     */
    public function delete(
        int $id
    ) {
        return DB::transaction(function () use ($id) {

            $riwayat = $this->repository->findOrFail($id);

            if ($riwayat->file_sk) {
                PegawaiStorageService::delete($riwayat->file_sk);
            }

            // Ambil info pegawai sebelum riwayat dihapus
            $pegawaiId = $riwayat->pegawai_id;

            // Hapus riwayat pangkat
            $deleted = $this->repository->deleteRiwayat($id);

            // Ambil riwayat pangkat terbaru yang masih ada (jika ada)
            $pangkatTerbaru = \App\Models\RiwayatPangkat::where('pegawai_id', $pegawaiId)
                ->orderBy('tmt', 'desc')
                ->first();

            if ($pangkatTerbaru) {
                // Aktifkan kembali pangkat terakhir yang tersisa
                $pangkatTerbaru->update(['status' => 'aktif']);
            }

            $pegawai = Pegawai::find($pegawaiId);
            if ($pegawai) {
                app(PegawaiService::class)->syncPegawaiFromHistories($pegawai);
            }

            return $deleted;
        });
    }

    /**
     * Riwayat berdasarkan Pegawai
     */
    public function getByPegawai(
        int $pegawaiId
    ) {
        return $this->repository->getByPegawai($pegawaiId);
    }

    /**
     * Pangkat Aktif
     */
    public function getAktif(
        int $pegawaiId
    ) {
        return $this->repository->getAktif($pegawaiId);
    }

    /**
     * Statistik Riwayat Pangkat
     */
    public function getStatistics(?int $pegawaiId = null): array
    {
        return $this->repository->getStatistics($pegawaiId);
    }
}