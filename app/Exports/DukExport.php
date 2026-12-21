<?php

namespace App\Exports;

use App\Exports\Sheets\DukCategorySheet;
use App\Exports\Sheets\DukRekapSheet;
use App\Models\Pegawai;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DukExport implements WithMultipleSheets
{
    public const ALLOWED_SCOPES = [
        'all',
        'dosen',
        'dosen_pns',
        'dosen_pppk',
        'tendik',
        'tendik_pns',
        'tendik_pppk',
        'phl',
    ];

    protected $dosenPnsList;
    protected $dosenPppkList;
    protected $tendikPnsList;
    protected $tendikPppkList;
    protected $phlList;
    protected string $scope;

    public function __construct(?string $search = null, ?int $unitKerjaId = null, string $scope = 'all')
    {
        $this->scope = self::normalizeScope($scope);
        $dukData = app(\App\Services\PegawaiService::class)->getDukData($search, null, false, $unitKerjaId);

        $this->dosenPnsList   = $dukData['dosenPnsList'];
        $this->dosenPppkList  = $dukData['dosenPppkList'];
        $this->tendikPnsList  = $dukData['tendikPnsList'];
        $this->tendikPppkList = $dukData['tendikPppkList'];
        $this->phlList        = $dukData['phlList'];
    }

    public static function normalizeScope(?string $scope): string
    {
        $normalized = strtolower(trim((string) $scope));
        if ($normalized === '' || !in_array($normalized, self::ALLOWED_SCOPES, true)) {
            return 'all';
        }
        return $normalized;
    }

    public static function scopeLabel(string $scope): string
    {
        return match (self::normalizeScope($scope)) {
            'dosen'       => 'Dosen (PNS & PPPK)',
            'dosen_pns'   => 'Dosen PNS',
            'dosen_pppk'  => 'Dosen PPPK',
            'tendik'      => 'Tendik (PNS & PPPK)',
            'tendik_pns'  => 'Tendik PNS',
            'tendik_pppk' => 'Tendik PPPK',
            'phl'         => 'PHL & Tenaga Kontrak (ULP)',
            default       => 'Seluruh Kategori Pegawai',
        };
    }

    public static function scopeFilename(string $scope, string $ext): string
    {
        $date = date('Y-m-d');
        $prefix = match (self::normalizeScope($scope)) {
            'dosen'       => 'DUK_Dosen_',
            'dosen_pns'   => 'DUK_Dosen_PNS_',
            'dosen_pppk'  => 'DUK_Dosen_PPPK_',
            'tendik'      => 'DUK_Tendik_',
            'tendik_pns'  => 'DUK_Tendik_PNS_',
            'tendik_pppk' => 'DUK_Tendik_PPPK_',
            'phl'         => 'Daftar_PHL_Kontrak_',
            default       => 'DUK_Pegawai_Lengkap_',
        };

        return $prefix . $date . '.' . ltrim($ext, '.');
    }

    public function sheets(): array
    {
        $dosenPnsSec = [
            'title' => 'I. DAFTAR URUT KEPANGKATAN (DUK) DOSEN PNS',
            'badge' => 'Tenaga Pendidik PNS',
            'color' => '1E3A8A',
            'bg'    => 'EFF6FF',
            'type'  => 'dosen_pns',
            'rows'  => $this->dosenPnsList,
        ];
        $dosenPppkSec = [
            'title' => 'II. DAFTAR URUT KEPANGKATAN (DUK) DOSEN PPPK',
            'badge' => 'Tenaga Pendidik PPPK',
            'color' => '3730A3',
            'bg'    => 'EEF2FF',
            'type'  => 'dosen_pppk',
            'rows'  => $this->dosenPppkList,
        ];
        $tendikPnsSec = [
            'title' => 'III. DAFTAR URUT KEPANGKATAN (DUK) TENDIK PNS',
            'badge' => 'Tenaga Kependidikan PNS',
            'color' => '065F46',
            'bg'    => 'ECFDF5',
            'type'  => 'tendik_pns',
            'rows'  => $this->tendikPnsList,
        ];
        $tendikPppkSec = [
            'title' => 'IV. DAFTAR URUT KEPANGKATAN (DUK) TENDIK PPPK',
            'badge' => 'Tenaga Kependidikan PPPK',
            'color' => '115E59',
            'bg'    => 'F0FDFA',
            'type'  => 'tendik_pppk',
            'rows'  => $this->tendikPppkList,
        ];
        $phlSec = [
            'title' => 'V. DAFTAR PEGAWAI HARIAN LEPAS (PHL) & TENAGA KONTRAK (ULP)',
            'badge' => 'Non-ASN & Kontrak Kerja',
            'color' => '92400E',
            'bg'    => 'FFFBEB',
            'type'  => 'phl',
            'rows'  => $this->phlList,
        ];

        return match ($this->scope) {
            'dosen' => [
                new DukCategorySheet('DUK Dosen', 'DAFTAR URUT KEPANGKATAN (DUK) DOSEN (PNS & PPPK)', 'dosen', [$dosenPnsSec, $dosenPppkSec]),
            ],
            'dosen_pns' => [
                new DukCategorySheet('DUK Dosen PNS', 'DAFTAR URUT KEPANGKATAN (DUK) DOSEN PNS', 'dosen', [$dosenPnsSec]),
            ],
            'dosen_pppk' => [
                new DukCategorySheet('DUK Dosen PPPK', 'DAFTAR URUT KEPANGKATAN (DUK) DOSEN PPPK', 'dosen', [$dosenPppkSec]),
            ],
            'tendik' => [
                new DukCategorySheet('DUK Tendik', 'DAFTAR URUT KEPANGKATAN (DUK) TENAGA KEPENDIDIKAN (TENDIK)', 'tendik', [$tendikPnsSec, $tendikPppkSec]),
            ],
            'tendik_pns' => [
                new DukCategorySheet('DUK Tendik PNS', 'DAFTAR URUT KEPANGKATAN (DUK) TENDIK PNS', 'tendik', [$tendikPnsSec]),
            ],
            'tendik_pppk' => [
                new DukCategorySheet('DUK Tendik PPPK', 'DAFTAR URUT KEPANGKATAN (DUK) TENDIK PPPK', 'tendik', [$tendikPppkSec]),
            ],
            'phl' => [
                new DukCategorySheet('PHL & Kontrak', 'DAFTAR PEGAWAI HARIAN LEPAS (PHL) & TENAGA KONTRAK (ULP)', 'phl', [$phlSec]),
            ],
            default => [
                new DukCategorySheet('DUK Dosen', 'DAFTAR URUT KEPANGKATAN (DUK) DOSEN (PNS & PPPK)', 'dosen', [$dosenPnsSec, $dosenPppkSec]),
                new DukCategorySheet('DUK Tendik', 'DAFTAR URUT KEPANGKATAN (DUK) TENAGA KEPENDIDIKAN (TENDIK)', 'tendik', [$tendikPnsSec, $tendikPppkSec]),
                new DukCategorySheet('PHL & Kontrak', 'DAFTAR PEGAWAI HARIAN LEPAS (PHL) & TENAGA KONTRAK (ULP)', 'phl', [$phlSec]),
                new DukRekapSheet($this->rekapCounts()),
            ],
        };
    }

    /**
     * @return array<string, int>
     */
    protected function rekapCounts(): array
    {
        $ulpCount = collect($this->phlList)->filter(fn ($p) => $p->profil_kategori === 'ulp')->count();
        $phlOnlyCount = count($this->phlList) - $ulpCount;

        return [
            'dosen_pns'   => count($this->dosenPnsList),
            'dosen_pppk'  => count($this->dosenPppkList),
            'tendik_pns'  => count($this->tendikPnsList),
            'tendik_pppk' => count($this->tendikPppkList),
            'phl'         => $phlOnlyCount,
            'ulp'         => $ulpCount,
        ];
    }

    /**
     * Dipertahankan untuk kompatibilitas pengujian lama yang memeriksa collection() secara langsung.
     */
    public function collection()
    {
        $rows = collect();

        $includeDosenPns   = in_array($this->scope, ['all', 'dosen', 'dosen_pns'], true);
        $includeDosenPppk  = in_array($this->scope, ['all', 'dosen', 'dosen_pppk'], true);
        $includeTendikPns  = in_array($this->scope, ['all', 'tendik', 'tendik_pns'], true);
        $includeTendikPppk = in_array($this->scope, ['all', 'tendik', 'tendik_pppk'], true);
        $includePhl        = in_array($this->scope, ['all', 'phl'], true);

        if ($includeDosenPns) {
            $rows->push(['I. DAFTAR URUT KEPANGKATAN DOSEN PNS (' . count($this->dosenPnsList) . ' ORANG)', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
            $no = 1;
            foreach ($this->dosenPnsList as $row) {
                $rows->push($this->formatRow($no++, $row, 'Dosen PNS'));
            }
            $rows->push(array_fill(0, 17, ''));
        }

        if ($includeDosenPppk) {
            $rows->push(['II. DAFTAR URUT KEPANGKATAN DOSEN PPPK (' . count($this->dosenPppkList) . ' ORANG)', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
            $no = 1;
            foreach ($this->dosenPppkList as $row) {
                $rows->push($this->formatRow($no++, $row, 'Dosen PPPK'));
            }
            $rows->push(array_fill(0, 17, ''));
        }

        if ($includeTendikPns) {
            $rows->push(['III. DAFTAR URUT KEPANGKATAN TENAGA KEPENDIDIKAN / TENDIK PNS (' . count($this->tendikPnsList) . ' ORANG)', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
            $no = 1;
            foreach ($this->tendikPnsList as $row) {
                $rows->push($this->formatRow($no++, $row, 'Tendik PNS'));
            }
            $rows->push(array_fill(0, 17, ''));
        }

        if ($includeTendikPppk) {
            $rows->push(['IV. DAFTAR URUT KEPANGKATAN TENAGA KEPENDIDIKAN / TENDIK PPPK (' . count($this->tendikPppkList) . ' ORANG)', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
            $no = 1;
            foreach ($this->tendikPppkList as $row) {
                $rows->push($this->formatRow($no++, $row, 'Tendik PPPK'));
            }
            $rows->push(array_fill(0, 17, ''));
        }

        if ($includePhl) {
            $rows->push(['V. DAFTAR URUT PEGAWAI HARIAN LEPAS (PHL) & TENAGA KONTRAK (' . count($this->phlList) . ' ORANG)', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
            $no = 1;
            foreach ($this->phlList as $row) {
                $kategoriNonAsn = $row->profil_kategori === 'ulp' ? 'ULP' : 'PHL';
                $rows->push($this->formatRow($no++, $row, $kategoriNonAsn));
            }
            $rows->push(array_fill(0, 17, ''));
        }

        $counts = $this->rekapCounts();
        $rows->push(['REKAPITULASI TOTAL DUK PEGAWAI', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
        $rows->push(['', '1. Dosen PNS (Tenaga Pendidik PNS)', $counts['dosen_pns'] . ' Orang', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
        $rows->push(['', '2. Dosen PPPK (Tenaga Pendidik PPPK)', $counts['dosen_pppk'] . ' Orang', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
        $rows->push(['', '3. Tendik PNS (Tenaga Kependidikan PNS)', $counts['tendik_pns'] . ' Orang', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
        $rows->push(['', '4. Tendik PPPK (Tenaga Kependidikan PPPK)', $counts['tendik_pppk'] . ' Orang', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
        $rows->push(['', '5. PHL & Tenaga Kontrak (ULP)', ($counts['phl'] + $counts['ulp']) . ' Orang', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);

        $totalKeseluruhan = array_sum($counts);
        $rows->push(['', 'TOTAL KESELURUHAN PEGAWAI', $totalKeseluruhan . ' Orang', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);

        return $rows;
    }

    private function formatRow(int $no, Pegawai $row, string $kategori): array
    {
        $golongan   = $row->golongan?->nama_golongan ?? '-';
        $pangkat    = $row->golongan?->nama_pangkat ?? '';
        $golPangkat = $golongan . ($pangkat ? ' - ' . $pangkat : '');

        $tglMasuk           = $row->tanggal_masuk ? $row->tanggal_masuk->format('d/m/Y') : '-';
        $tmtSkPertama       = $row->tmt_sk_pertama ? $row->tmt_sk_pertama->format('d/m/Y') : '-';
        $tmtPangkatTerakhir = $row->tmt_pangkat_terakhir ? $row->tmt_pangkat_terakhir->format('d/m/Y') : '-';
        $tmtKgbTerakhir     = $row->tmt_kgb_terakhir ? $row->tmt_kgb_terakhir->format('d/m/Y') : '-';

        $tmtPangkatKedepan  = $row->kp_berikutnya_kalkulasi ? $row->kp_berikutnya_kalkulasi->format('d/m/Y') : '-';
        $tmtKgbKedepan      = $row->kgb_berikutnya_kalkulasi ? $row->kgb_berikutnya_kalkulasi->format('d/m/Y') : '-';

        return [
            'no'                   => $row->official_duk_rank ?? $no,
            'nama'                 => $row->nama_lengkap ?? $row->nama,
            'nip'                  => (string) ($row->nip ?? '-') . ($row->nidn_nuptk ? ' (NIDN: ' . $row->nidn_nuptk . ')' : ''),
            'gol_pangkat'          => $golPangkat,
            'jabatan'              => $row->jabatan_tampil,
            'unit_kerja'           => $row->unit_kerja_tampil,
            'pendidikan'           => $row->pendidikan_duk_tampil,
            'kategori'             => $kategori,
            'tgl_masuk'            => $tglMasuk,
            'tmt_sk_pertama'       => $tmtSkPertama,
            'tmt_pangkat_terakhir' => $tmtPangkatTerakhir,
            'tmt_pangkat_kedepan'  => $tmtPangkatKedepan,
            'tmt_kgb_terakhir'     => $tmtKgbTerakhir,
            'tmt_kgb_kedepan'      => $tmtKgbKedepan,
            'masa_kerja'           => $row->masa_kerja_formatted,
            'satyalancana'         => $row->satyalancana_tampil,
            'status'               => $row->status_pegawai ?? 'Aktif',
        ];
    }
}
