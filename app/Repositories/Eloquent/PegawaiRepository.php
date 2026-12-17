<?php

namespace App\Repositories\Eloquent;

use App\Models\Pegawai;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Repositories\Contracts\PegawaiRepositoryInterface;

class PegawaiRepository extends BaseRepository implements PegawaiRepositoryInterface
{
    public function __construct(Pegawai $model)
    {
        parent::__construct($model);
    }

    /**
     * Pencarian pegawai
     */
    public function search(?string $search, int $perPage = 10): LengthAwarePaginator
    {
        return $this->searchFiltered($search, null, $perPage);
    }

    /**
     * Pencarian pegawai dengan filter kategori (Dosen, PNS, PPPK, PHL, Aktif)
     */
    public function searchFiltered(?string $search, ?string $filter = null, int $perPage = 10): LengthAwarePaginator
    {
        return $this->model
            ->with([
                'unitKerja',
                'jabatan',
                'golongan',
                'riwayatJabatan.unitKerja',
                'riwayatJabatan.jabatan',
                'riwayatPangkat.golongan',
            ])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nip', 'like', "%{$search}%")
                      ->orWhere('nama', 'like', "%{$search}%")
                      ->orWhere('nidn_nuptk', 'like', "%{$search}%");
                });
            })
            ->when($filter, function ($query) use ($filter) {
                switch (strtolower($filter)) {
                    case 'dosen':
                        $query->dosen();
                        break;
                    case 'dosen_pns':
                        $query->dosenPns();
                        break;
                    case 'dosen_pppk':
                        $query->dosenPppk();
                        break;
                    case 'tendik':
                        $query->tendik();
                        break;
                    case 'tendik_pns':
                        $query->tendikPns();
                        break;
                    case 'tendik_pppk':
                        $query->tendikPppk();
                        break;
                    case 'pns':
                        $query->pns();
                        break;
                    case 'pppk':
                        $query->pppk();
                        break;
                    case 'asn':
                        $query->hanyaAsn();
                        break;
                    case 'non_asn':
                    case 'phl':
                    case 'honorer':
                        $query->phl();
                        break;
                    case 'ulp':
                        $query->where('jenis_pegawai', 'ULP');
                        break;
                    case 'aktif':
                        $query->aktif();
                        break;
                    case 'pensiun':
                        $query->where('status_pegawai', 'Pensiun');
                        break;
                }
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Jumlah Pegawai Aktif
     */
    public function getAktif(): int
    {
        return $this->model->aktif()->count();
    }

    /**
     * Jumlah Pegawai Pensiun
     */
    public function getPensiun(): int
    {
        return $this->model
            ->where('status_pegawai', Pegawai::STATUS_PENSIUN)
            ->count();
    }

    /**
     * Jumlah Pegawai yang KGB bulan ini
     */
    public function getKGBBulanIni(): int
    {
        return $this->model
            ->newQuery()
            ->hanyaAsn()
            ->whereMonth('kgb_berikutnya', Carbon::now()->month)
            ->whereYear('kgb_berikutnya', Carbon::now()->year)
            ->count();
    }

    /**
     * Jumlah Pegawai yang KP bulan ini
     */
    public function getKPBulanIni(): int
    {
        return $this->model
            ->newQuery()
            ->pns()
            ->whereMonth('kp_berikutnya', Carbon::now()->month)
            ->whereYear('kp_berikutnya', Carbon::now()->year)
            ->count();
    }

    /**
     * Statistik Pegawai
     */
    public function getStatistics(): array
    {
        $dosenPns  = Pegawai::dosenPns()->count();
        $dosenPppk = Pegawai::dosenPppk()->count();
        $tendikPns = Pegawai::tendikPns()->count();
        $tendikPppk = Pegawai::tendikPppk()->count();
        $nonAsn    = Pegawai::phl()->count();

        return [
            'total'       => Pegawai::count(),
            'aktif'       => Pegawai::aktif()->count(),
            'pensiun'     => Pegawai::where('status_pegawai', 'Pensiun')->count(),
            'asn'         => Pegawai::hanyaAsn()->count(),
            'non_asn'     => $nonAsn,
            'pns'         => Pegawai::pns()->count(),
            'pppk'        => Pegawai::pppk()->count(),
            'dosen'       => Pegawai::dosen()->count(),
            'dosen_pns'   => $dosenPns,
            'dosen_pppk'  => $dosenPppk,
            'tendik'      => Pegawai::tendik()->count(),
            'tendik_pns'  => $tendikPns,
            'tendik_pppk' => $tendikPppk,
            'phl'         => $nonAsn,
            'honorer'     => $nonAsn,
        ];
    }
}