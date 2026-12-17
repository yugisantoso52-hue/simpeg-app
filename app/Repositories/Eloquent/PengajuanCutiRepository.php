<?php

namespace App\Repositories\Eloquent;

use App\Models\PengajuanCuti;
use App\Repositories\Contracts\PengajuanCutiRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class PengajuanCutiRepository extends BaseRepository implements PengajuanCutiRepositoryInterface
{
    public function __construct(PengajuanCuti $model)
    {
        parent::__construct($model);
    }

    public function filter(?string $search, ?string $jenis, ?string $status, ?int $pegawaiId = null, int $perPage = 10, ?array $bawahanIds = null): LengthAwarePaginator
    {
        return $this->model->with(['pegawai.unitKerja', 'pegawai.jabatan', 'approver'])
            ->when($pegawaiId, function ($query) use ($pegawaiId) {
                $query->where('pegawai_id', $pegawaiId);
            })
            ->when($bawahanIds !== null, function ($query) use ($bawahanIds) {
                $query->whereIn('pegawai_id', $bawahanIds);
            })
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_surat', 'like', "%{$search}%")
                        ->orWhere('alasan', 'like', "%{$search}%")
                        ->orWhere('jenis_cuti', 'like', "%{$search}%")
                        ->orWhereHas('pegawai', function ($p) use ($search) {
                            $p->where('nama', 'like', "%{$search}%")
                                ->orWhere('nip', 'like', "%{$search}%");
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
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getStatistics(?int $pegawaiId = null, ?array $bawahanIds = null): array
    {
        $today = Carbon::today()->toDateString();
        $stats = $this->model->when($pegawaiId, function ($q) use ($pegawaiId) {
            $q->where('pegawai_id', $pegawaiId);
        })->when($bawahanIds !== null, function ($q) use ($bawahanIds) {
            $q->whereIn('pegawai_id', $bawahanIds);
        })->selectRaw("
            COUNT(*) as total,
            COALESCE(SUM(CASE WHEN status IN ('Menunggu Persetujuan', 'Disetujui Atasan (Menunggu PYBMC)') THEN 1 ELSE 0 END), 0) as menunggu,
            COALESCE(SUM(CASE WHEN status = 'Disetujui' THEN 1 ELSE 0 END), 0) as disetujui,
            COALESCE(SUM(CASE WHEN status = 'Ditolak' THEN 1 ELSE 0 END), 0) as ditolak,
            COALESCE(SUM(CASE WHEN status = 'Disetujui' AND tanggal_mulai <= ? AND tanggal_selesai >= ? THEN 1 ELSE 0 END), 0) as hari_ini
        ", [$today, $today])->first();

        return [
            'total'     => (int)($stats->total ?? 0),
            'menunggu'  => (int)($stats->menunggu ?? 0),
            'disetujui' => (int)($stats->disetujui ?? 0),
            'ditolak'   => (int)($stats->ditolak ?? 0),
            'hari_ini'  => (int)($stats->hari_ini ?? 0),
        ];
    }

    public function getByPegawai(int $pegawaiId): Collection
    {
        return $this->model->with(['approver'])
            ->where('pegawai_id', $pegawaiId)
            ->latest('created_at')
            ->get();
    }

    public function getPendingCount(?array $bawahanIds = null): int
    {
        return $this->model->whereIn('status', ['Menunggu Persetujuan', 'Disetujui Atasan (Menunggu PYBMC)'])
            ->when($bawahanIds !== null, function ($q) use ($bawahanIds) {
                $q->whereIn('pegawai_id', $bawahanIds);
            })
            ->count();
    }
}
