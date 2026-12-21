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

    public function filter(
        ?string $search,
        ?string $jenis,
        ?string $status,
        ?int $pegawaiId = null,
        int $perPage = 10,
        ?array $bawahanIds = null,
        ?int $tahun = null,
        ?int $unitKerjaId = null,
        bool $hariIni = false,
        bool $cutiKhusus = false,
        ?string $metodeTtd = null,
        ?string $statusArsip = null
    ): LengthAwarePaginator {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $pendingQuoted = implode(', ', array_map(fn ($s) => "'{$s}'", PengajuanCuti::PENDING_STATUSES));

        return $this->model->with(['pegawai.unitKerja', 'pegawai.jabatan', 'approver'])
            ->when($pegawaiId, function ($query) use ($pegawaiId) {
                $query->where('pegawai_id', $pegawaiId);
            })
            ->when($bawahanIds !== null, function ($query) use ($bawahanIds) {
                $query->whereIn('pegawai_id', $bawahanIds);
            })
            ->when($tahun, function ($query) use ($tahun) {
                $query->where(function ($yq) use ($tahun) {
                    $yq->whereYear('tanggal_mulai', $tahun)
                       ->orWhereYear('tanggal_selesai', $tahun);
                });
            })
            ->when($unitKerjaId, function ($query) use ($unitKerjaId) {
                $query->whereHas('pegawai', fn ($p) => $p->where('unit_kerja_id', $unitKerjaId));
            })
            ->when($hariIni, function ($query) use ($today) {
                $query->whereIn('status', PengajuanCuti::APPROVED_STATUSES)
                      ->whereDate('tanggal_mulai', '<=', $today)
                      ->whereDate('tanggal_selesai', '>=', $today);
            })
            ->when($cutiKhusus, function ($query) {
                $query->where(function ($ck) {
                    $ck->whereIn('jenis_cuti', ['Cuti Melahirkan', 'Cuti Besar', 'Cuti di Luar Tanggungan Negara'])
                       ->orWhere(function ($sq) {
                           $sq->where('jenis_cuti', 'Cuti Sakit')->where('jumlah_hari', '>', 3);
                       });
                });
            })
            ->when($search, function ($query) use ($search) {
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
                    $query->whereIn('status', PengajuanCuti::PENDING_STATUSES);
                } elseif ($status === 'Disetujui') {
                    $query->whereIn('status', PengajuanCuti::APPROVED_STATUSES);
                } else {
                    $query->where('status', $status);
                }
            })
            ->when($metodeTtd, function ($query) use ($metodeTtd) {
                if ($metodeTtd === 'manual') {
                    $query->where('metode_ttd', 'manual');
                } elseif ($metodeTtd === 'elektronik') {
                    $query->where(function ($mq) {
                        $mq->whereNull('metode_ttd')
                           ->orWhere('metode_ttd', 'elektronik');
                    });
                }
            })
            ->when($statusArsip, function ($query) use ($statusArsip) {
                if ($statusArsip === 'terarsip') {
                    $query->where(function ($aq) {
                        $aq->where('status_arsip', 'terarsip')
                           ->orWhere(function ($fq) {
                               $fq->whereNotNull('file_arsip_final')
                                  ->where('file_arsip_final', '!=', '')
                                  ->where('file_arsip_final', '!=', '-');
                           });
                    });
                } elseif ($statusArsip === 'belum_scan') {
                    $query->whereIn('status', PengajuanCuti::APPROVED_STATUSES)
                          ->where('metode_ttd', 'manual')
                          ->where(function ($fq) {
                              $fq->whereNull('file_arsip_final')
                                 ->orWhere('file_arsip_final', '')
                                 ->orWhere('file_arsip_final', '-');
                          });
                }
            })
            ->orderByRaw("CASE WHEN status IN ({$pendingQuoted}) THEN 0 ELSE 1 END")
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getStatistics(?int $pegawaiId = null, ?array $bawahanIds = null): array
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $pendingQuoted = implode(', ', array_map(fn ($s) => "'{$s}'", PengajuanCuti::PENDING_STATUSES));
        $approvedQuoted = implode(', ', array_map(fn ($s) => "'{$s}'", PengajuanCuti::APPROVED_STATUSES));

        $stats = $this->model->when($pegawaiId, function ($q) use ($pegawaiId) {
            $q->where('pegawai_id', $pegawaiId);
        })->when($bawahanIds !== null, function ($q) use ($bawahanIds) {
            $q->whereIn('pegawai_id', $bawahanIds);
        })->selectRaw("
            COUNT(*) as total,
            COALESCE(SUM(CASE WHEN status IN ({$pendingQuoted}) THEN 1 ELSE 0 END), 0) as menunggu,
            COALESCE(SUM(CASE WHEN status IN ({$approvedQuoted}) THEN 1 ELSE 0 END), 0) as disetujui,
            COALESCE(SUM(CASE WHEN status = 'Ditolak' THEN 1 ELSE 0 END), 0) as ditolak,
            COALESCE(SUM(CASE WHEN status IN ({$approvedQuoted}) AND DATE(tanggal_mulai) <= ? AND DATE(tanggal_selesai) >= ? THEN 1 ELSE 0 END), 0) as hari_ini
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
        return $this->model->whereIn('status', PengajuanCuti::PENDING_STATUSES)
            ->when($bawahanIds !== null, function ($q) use ($bawahanIds) {
                $q->whereIn('pegawai_id', $bawahanIds);
            })
            ->count();
    }
}
