<?php

namespace App\Repositories\Eloquent;

use App\Models\Pegawai;
use App\Repositories\Contracts\DashboardRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardRepository implements DashboardRepositoryInterface
{
    /**
     * Mengambil Statistik Utama Pegawai (Dioptimasi 1 Query Cepat)
     */
    public function getStatistics(): array
    {
        $dosenPns    = Pegawai::dosenPns()->count();
        $dosenPppk   = Pegawai::dosenPppk()->count();
        $tendikPns   = Pegawai::tendikPns()->count();
        $tendikPppk  = Pegawai::tendikPppk()->count();
        $dosenTotal  = Pegawai::dosen()->count();
        $tendikTotal = Pegawai::tendik()->count();
        $nonAsn      = Pegawai::nonAsn()->count();

        return [
            'total'        => Pegawai::count(),
            'asn'          => Pegawai::hanyaAsn()->count(),
            'non_asn'      => $nonAsn,
            'aktif'        => Pegawai::aktif()->count(),
            'pensiun'      => Pegawai::where('status_pegawai', 'Pensiun')->count(),
            'dosen'        => $dosenTotal,
            'dosen_total'  => $dosenTotal,
            'dosen_pns'    => $dosenPns,
            'dosen_pppk'   => $dosenPppk,
            'tendik_total' => $tendikTotal,
            'tendik_pns'   => $tendikPns,
            'tendik_pppk'  => $tendikPppk,
            'pns'          => $dosenPns + $tendikPns,
            'pppk'         => $dosenPppk + $tendikPppk,
            'phl'          => $nonAsn,
        ];
    }

    /**
     * Mengambil Jumlah Pegawai Berdasarkan Golongan
     */
    public function getPegawaiPerGolongan()
    {
        return Pegawai::select('golongan_id', DB::raw('count(*) as total'))
            ->whereNotNull('golongan_id')
            ->groupBy('golongan_id')
            ->with('golongan')
            ->get()
            ->map(function ($item) {
                return [
                    'golongan' => $item->golongan->nama_golongan ?? $item->golongan->nama ?? 'Tanpa Golongan',
                    'total'    => $item->total
                ];
            });
    }

    /**
     * Mengambil Jumlah Pegawai Berdasarkan Tingkat Pendidikan
     */
    public function getPegawaiPerPendidikan()
    {
        return Pegawai::select('pendidikan_terakhir', DB::raw('count(*) as total'))
            ->whereNotNull('pendidikan_terakhir')
            ->where('pendidikan_terakhir', '!=', '')
            ->groupBy('pendidikan_terakhir')
            ->orderBy('pendidikan_terakhir')
            ->get()
            ->map(function ($item) {
                return (object) [
                    'pendidikan_terakhir' => (string) $item->pendidikan_terakhir,
                    'total'               => (int) $item->total,
                ];
            })
            ->values();
    }

    /**
     * Mengambil Jumlah Pegawai per Unit Kerja
     */
    public function getPegawaiPerUnit()
    {
        return Pegawai::select('unit_kerja_id', DB::raw('count(*) as total'))
            ->whereNotNull('unit_kerja_id')
            ->groupBy('unit_kerja_id')
            ->with('unitKerja')
            ->get()
            ->map(function ($item) {
                return [
                    'unit'  => $item->unitKerja->nama_unit ?? $item->unitKerja->nama_unit_kerja ?? $item->unitKerja->nama ?? 'Tanpa Unit Kerja',
                    'total' => $item->total
                ];
            });
    }

    /**
     * Mengambil Daftar Pegawai yang Baru Bergabung
     */
    public function getPegawaiBaru(int $limit = 10)
    {
        return Pegawai::with(['unitKerja', 'jabatan'])
            ->latest()
            ->take($limit)
            ->get();
    }

    /**
     * Mengambil Data Pengingat (Reminder) Jatuh Tempo (KGB, KP, Satyalancana: H-3 Bulan; Pensiun: H-1 Tahun)
     */
    public function getReminder(): array
    {
        $now              = Carbon::now('Asia/Jakarta');
        $nowStart         = $now->copy()->startOfDay();
        $hariIni          = $nowStart->toDateTimeString();
        $hariTargetEnd    = $now->copy()->addMonths(3)->endOfDay();
        $hariTarget       = $hariTargetEnd->toDateTimeString();
        $hariTarget1Tahun = $now->copy()->addYear()->endOfDay();

        $kgbService = app(\App\Services\KgbService::class);
        $kpService  = app(\App\Services\KpService::class);

        // 1. KGB (Khusus ASN PNS/PPPK — Single Source of Truth = KgbService, 3 Bulan ke Depan)
        $kgb = Pegawai::hanyaAsn()
            ->with(['unitKerja', 'jabatan', 'golongan'])
            ->where('status_pegawai', 'Aktif')
            ->get()
            ->map(function ($pegawai) use ($kgbService) {
                $tgl = $kgbService->resolveTanggalKgbBerikutnya($pegawai);
                return $tgl ? [
                    'pegawai' => $pegawai,
                    'tgl'     => $tgl,
                ] : null;
            })
            ->filter(fn ($row) => $row && $row['tgl']->betweenIncluded($nowStart, $hariTargetEnd))
            ->sortBy(fn ($row) => $row['tgl']->format('Y-m-d'))
            ->take(20)
            ->map(function ($row) {
                $pegawai = $row['pegawai'];
                return (object) [
                    'id'               => (int) $pegawai->id,
                    'nama'             => (string) $pegawai->nama,
                    'nama_lengkap'     => (string) ($pegawai->nama_lengkap ?? $pegawai->nama),
                    'nip'              => (string) ($pegawai->nip ?? '-'),
                    'unit_kerja_nama'  => (string) ($pegawai->unitKerja->nama_unit ?? '-'),
                    'jabatan_nama'     => (string) ($pegawai->jabatan->nama_jabatan ?? '-'),
                    'golongan_nama'    => (string) ($pegawai->golongan->nama_golongan ?? '-'),
                    'status_pegawai'   => (string) ($pegawai->status_pegawai ?? 'Aktif'),
                    'tanggal_kegiatan' => $row['tgl']->format('d-m-Y'),
                ];
            })
            ->values();

        // 2. Kenaikan Pangkat (KP - Khusus PNS — Single Source of Truth = KpService, 3 Bulan ke Depan)
        $kp = Pegawai::pns()
            ->with(['unitKerja', 'jabatan', 'golongan'])
            ->where('status_pegawai', 'Aktif')
            ->get()
            ->map(function ($pegawai) use ($kpService) {
                $tgl = $kpService->resolveTanggalKpBerikutnya($pegawai);
                return $tgl ? [
                    'pegawai' => $pegawai,
                    'tgl'     => $tgl,
                ] : null;
            })
            ->filter(fn ($row) => $row && $row['tgl']->betweenIncluded($nowStart, $hariTargetEnd))
            ->sortBy(fn ($row) => $row['tgl']->format('Y-m-d'))
            ->take(20)
            ->map(function ($row) {
                $pegawai = $row['pegawai'];
                return (object) [
                    'id'               => (int) $pegawai->id,
                    'nama'             => (string) $pegawai->nama,
                    'nama_lengkap'     => (string) ($pegawai->nama_lengkap ?? $pegawai->nama),
                    'nip'              => (string) ($pegawai->nip ?? '-'),
                    'unit_kerja_nama'  => (string) ($pegawai->unitKerja->nama_unit ?? '-'),
                    'jabatan_nama'     => (string) ($pegawai->jabatan->nama_jabatan ?? '-'),
                    'golongan_nama'    => (string) ($pegawai->golongan->nama_golongan ?? '-'),
                    'status_pegawai'   => (string) ($pegawai->status_pegawai ?? 'Aktif'),
                    'tanggal_kegiatan' => $row['tgl']->format('d-m-Y'),
                ];
            })
            ->values();

        // 3. Pensiun (Khusus ASN - BUP Dinamis 58/60/65/70 Tahun sesuai Jabatan & Kategori ASN - Radar 1 Tahun ke Depan)
        $analyticsService = app(\App\Services\ExecutiveAnalyticsService::class);

        $pensiun = Pegawai::hanyaAsn()
            ->with(['unitKerja', 'jabatan', 'golongan'])
            ->where('status_pegawai', 'Aktif')
            ->where(function ($q) {
                $q->whereNotNull('tanggal_lahir')->orWhereNotNull('tanggal_pensiun');
            })
            ->get()
            ->map(function ($pegawai) use ($analyticsService) {
                $bup = $pegawai->batas_usia_pensiun ?: $analyticsService->hitungBup($pegawai);
                $tglPensiun = $pegawai->tanggal_pensiun
                    ? Carbon::parse($pegawai->tanggal_pensiun)->startOfDay()
                    : Carbon::parse($pegawai->tanggal_lahir)->addYears($bup)->startOfDay();

                return [
                    'tgl_pensiun_carbon' => $tglPensiun,
                    'item'               => (object) [
                        'id'               => (int) $pegawai->id,
                        'nama'             => (string) $pegawai->nama,
                        'nama_lengkap'     => (string) ($pegawai->nama_lengkap ?? $pegawai->nama),
                        'nip'              => (string) ($pegawai->nip ?? '-'),
                        'unit_kerja_nama'  => (string) ($pegawai->unitKerja->nama_unit ?? '-'),
                        'jabatan_nama'     => (string) ($pegawai->jabatan->nama_jabatan ?? '-'),
                        'golongan_nama'    => (string) ($pegawai->golongan->nama_golongan ?? '-'),
                        'status_pegawai'   => (string) ($pegawai->status_pegawai ?? 'Aktif'),
                        'bup'              => (int) $bup,
                        'tgl_pensiun_sort' => $tglPensiun->format('Y-m-d'),
                        'tanggal_kegiatan' => $tglPensiun->format('d-m-Y'),
                    ],
                ];
            })
            ->filter(fn ($row) => $row['tgl_pensiun_carbon']->betweenIncluded($nowStart, $hariTarget1Tahun))
            ->sortBy(fn ($row) => $row['item']->tgl_pensiun_sort)
            ->take(20)
            ->map(fn ($row) => $row['item'])
            ->values();

        // 4. Satyalancana (Khusus PNS - Filter SQL Direct)
        $satyalancana = Pegawai::pns()
            ->with(['unitKerja', 'jabatan', 'golongan'])
            ->where('status_pegawai', 'Aktif')
            ->whereBetween('satyalancana_berikutnya', [$hariIni, $hariTarget])
            ->orderBy('satyalancana_berikutnya', 'asc')
            ->take(20)
            ->get()
            ->map(function ($pegawai) {
                return (object) [
                    'id'               => (int) $pegawai->id,
                    'nama'             => (string) $pegawai->nama,
                    'nama_lengkap'     => (string) ($pegawai->nama_lengkap ?? $pegawai->nama),
                    'nip'              => (string) ($pegawai->nip ?? '-'),
                    'unit_kerja_nama'  => (string) ($pegawai->unitKerja->nama_unit ?? '-'),
                    'jabatan_nama'     => (string) ($pegawai->jabatan->nama_jabatan ?? '-'),
                    'golongan_nama'    => (string) ($pegawai->golongan->nama_golongan ?? '-'),
                    'status_pegawai'   => (string) ($pegawai->status_pegawai ?? 'Aktif'),
                    'tanggal_kegiatan' => $pegawai->satyalancana_berikutnya ? Carbon::parse($pegawai->satyalancana_berikutnya)->format('d-m-Y') : '-',
                ];
            })
            ->values();

        // 5. Legalitas Profesi (STR & SIP - Radar 6 Bulan ke Depan, Khusus Pegawai Aktif)
        $strSip = collect();
        try {
            $hariTarget6Bulan = $now->copy()->addMonths(6)->endOfDay()->toDateTimeString();
            $strSip = \App\Models\RiwayatStrSip::with(['pegawai'])
                ->where('is_seumur_hidup', false)
                ->whereNotNull('tanggal_berakhir')
                ->whereBetween('tanggal_berakhir', [$hariIni, $hariTarget6Bulan])
                ->whereHas('pegawai', fn ($q) => $q->where('status_pegawai', 'Aktif'))
                ->orderBy('tanggal_berakhir', 'asc')
                ->take(20)
                ->get()
                ->map(function ($item) {
                    $nama = (string) ($item->pegawai->nama_lengkap ?? $item->pegawai->nama ?? '-');
                    return (object) [
                        'id'               => (int) $item->id,
                        'pegawai_id'       => (int) $item->pegawai_id,
                        'nama'             => $nama,
                        'nama_lengkap'     => $nama,
                        'jenis_dokumen'    => (string) ($item->jenis_dokumen ?? 'STR/SIP'),
                        'tanggal_kegiatan' => $item->tanggal_berakhir ? Carbon::parse($item->tanggal_berakhir)->format('d-m-Y') : '-',
                    ];
                })
                ->values();
        } catch (\Throwable $e) {
            // Silently fallback if table doesn't exist
            $strSip = collect();
        }

        return [
            'kgb'          => $kgb,
            'kp'           => $kp,
            'pensiun'      => $pensiun,
            'satyalancana' => $satyalancana,
            'str_sip'      => $strSip,
        ];
    }
}