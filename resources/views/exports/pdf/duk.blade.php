<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Urut Kepangkatan (DUK) Pegawai</title>
    <style>
        @page {
            margin: 8mm 6mm;
        }
        body { font-family: sans-serif; font-size: 7px; color: #1e293b; }
        .header { text-align: center; margin-bottom: 10px; }
        .header h2 { margin: 0; font-size: 11px; text-transform: uppercase; font-weight: bold; color: #0f172a; }
        .header h3 { margin: 2px 0 0; font-size: 8.5px; font-weight: normal; color: #334155; }

        .section-header {
            margin-top: 10px;
            margin-bottom: 3px;
            padding: 4px 6px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            border-left: 3px solid #1e3a8a;
            background-color: #eff6ff;
            color: #1e3a8a;
        }

        table { width: 100%; border-collapse: collapse; margin-top: 2px; margin-bottom: 8px; table-layout: fixed; }
        th, td { border: 0.75px solid #94a3b8; padding: 3px 2px; vertical-align: middle; word-wrap: break-word; overflow-wrap: break-word; }
        th { background-color: #1e3a8a; text-align: center; font-weight: bold; font-size: 6.3px; color: #ffffff; }
        tbody tr:nth-child(even) td { background-color: #f8fafc; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-bold { font-weight: bold; }
        .muted { color: #475569; font-size: 6px; }
        .badge-ulp { color: #1d4ed8; font-weight: bold; }
        .badge-phl { color: #b45309; font-weight: bold; }

        .rekap-container { margin-top: 12px; width: 48%; }
        .rekap-title { font-weight: bold; margin-bottom: 3px; font-size: 8px; text-transform: uppercase; color: #0f172a; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    @php
        $scope = \App\Exports\DukExport::normalizeScope($scope ?? 'all');

        if (!isset($dosenPnsList)) {
            $list = isset($pegawais) ? collect($pegawais) : collect();
            $dosenPnsList = $list->filter(fn($p) => !$p->isNonAsn() && $p->isDosen() && $p->isPns())->values();
            $dosenPppkList = $list->filter(fn($p) => !$p->isNonAsn() && $p->isDosen() && $p->isPppk())->values();
            $tendikPnsList = $list->filter(fn($p) => !$p->isNonAsn() && !$p->isDosen() && $p->isPns())->values();
            $tendikPppkList = $list->filter(fn($p) => !$p->isNonAsn() && !$p->isDosen() && $p->isPppk())->values();
            $phlList = $list->filter(fn($p) => $p->isNonAsn())->values();
        }
        $dosenPnsList   = collect($dosenPnsList ?? []);
        $dosenPppkList  = collect($dosenPppkList ?? []);
        $tendikPnsList  = collect($tendikPnsList ?? []);
        $tendikPppkList = collect($tendikPppkList ?? []);
        $phlList        = collect($phlList ?? []);

        $showDosenPns   = in_array($scope, ['all', 'dosen', 'dosen_pns'], true);
        $showDosenPppk  = in_array($scope, ['all', 'dosen', 'dosen_pppk'], true);
        $showTendikPns  = in_array($scope, ['all', 'tendik', 'tendik_pns'], true);
        $showTendikPppk = in_array($scope, ['all', 'tendik', 'tendik_pppk'], true);
        $showPhl        = in_array($scope, ['all', 'phl'], true);

        $showDosenGroup  = $showDosenPns || $showDosenPppk;
        $showTendikGroup = $showTendikPns || $showTendikPppk;

        $docTitle = match ($scope) {
            'dosen'       => 'DAFTAR URUT KEPANGKATAN (DUK) DOSEN (PNS & PPPK)',
            'dosen_pns'   => 'DAFTAR URUT KEPANGKATAN (DUK) DOSEN PNS',
            'dosen_pppk'  => 'DAFTAR URUT KEPANGKATAN (DUK) DOSEN PPPK',
            'tendik'      => 'DAFTAR URUT KEPANGKATAN (DUK) TENAGA KEPENDIDIKAN (TENDIK)',
            'tendik_pns'  => 'DAFTAR URUT KEPANGKATAN (DUK) TENDIK PNS',
            'tendik_pppk' => 'DAFTAR URUT KEPANGKATAN (DUK) TENDIK PPPK',
            'phl'         => 'DAFTAR PEGAWAI HARIAN LEPAS (PHL) & TENAGA KONTRAK (ULP)',
            default       => 'DAFTAR URUT KEPANGKATAN (DUK) PEGAWAI',
        };

        $candidatePaths = [
            public_path('images/logo-unri-bw.png'),
            public_path('images/logo-unri-bw.jpg'),
            public_path('logo-unri-bw.png'),
            public_path('images/logo-unri.png'),
            public_path('logo-unri.png'),
        ];
        $foundLogo = null;
        foreach ($candidatePaths as $path) {
            if (file_exists($path)) {
                $foundLogo = $path;
                break;
            }
        }
        $logoDataUri = null;
        if ($foundLogo) {
            $mimeType = str_ends_with(strtolower($foundLogo), '.jpg') || str_ends_with(strtolower($foundLogo), '.jpeg') ? 'image/jpeg' : 'image/png';
            $logoDataUri = 'data:' . $mimeType . ';base64,' . base64_encode(file_get_contents($foundLogo));
        }

        $resolveTmtAngkat = function ($row) {
            $d = $row->tmt_sk_pertama ?? $row->tanggal_masuk ?? $row->tanggal_kontrak_mulai;
            if ($d) {
                return $d->format('d/m/Y');
            }
            $ext = \App\Support\DukOrdering::extractTmtFromNip($row->nip, true);
            return $ext ? date('d/m/Y', strtotime($ext)) : '-';
        };

        $formatKontrak = function ($row, bool $fallbackMasuk = false) {
            $mulai = $row->tanggal_kontrak_mulai
                ? $row->tanggal_kontrak_mulai->format('d/m/Y')
                : (($fallbackMasuk && $row->tanggal_masuk) ? $row->tanggal_masuk->format('d/m/Y') : null);
            $selesai = $row->tanggal_kontrak_selesai ? $row->tanggal_kontrak_selesai->format('d/m/Y') : null;
            if ($mulai && $selesai) return "{$mulai} s/d {$selesai}";
            if ($mulai) return "{$mulai} s/d Aktif";
            if ($selesai) return "s/d {$selesai}";
            return '-';
        };

        $renderKop = function () use ($logoDataUri, $docTitle) {
            return '
            <table style="width: 100%; border-collapse: collapse; border-bottom: 2px solid #000; margin-bottom: 8px; table-layout: auto;">
                <tr>
                    <td style="width: 22mm; vertical-align: middle; border: none; background: transparent;">'
                        . ($logoDataUri ? '<img src="' . $logoDataUri . '" style="width: 20mm; height: 20mm; display: block;" alt="Logo UNRI">' : '') .
                    '</td>
                    <td style="text-align: center; vertical-align: middle; padding-left: 4px; padding-right: 22mm; font-family: \'Times New Roman\', Times, serif; border: none; background: transparent;">
                        <div style="font-size: 11.5pt; text-transform: uppercase; line-height: 1.15;">KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI</div>
                        <div style="font-size: 10.5pt; font-weight: bold; text-transform: uppercase; line-height: 1.15; margin-top: 1px;">UNIVERSITAS RIAU — FAKULTAS KEPERAWATAN</div>
                        <div style="font-size: 7.5pt; line-height: 1.2; margin-top: 2px;">
                            Kampus Bina Widya Gedung Health Studies Complex KM. 12,5 Simpang Baru 28293 &nbsp;|&nbsp; Laman : www.keperawatan.unri.ac.id &nbsp;|&nbsp; Email : keperawatan@unri.ac.id
                        </div>
                    </td>
                </tr>
            </table>
            <div class="header">
                <h2>' . e($docTitle) . '</h2>
                <h3>FAKULTAS KEPERAWATAN UNIVERSITAS RIAU &nbsp;|&nbsp; Dicetak: ' . date('d/m/Y') . '</h3>
                <div style="font-size: 6.2px; color: #475569; margin-top: 2px;">' . e(\App\Support\DukOrdering::legalBasisSummary()) . '</div>
            </div>';
        };

        $renderedGroups = 0;
    @endphp

    {{-- ========================================================================= --}}
    {{-- KELOMPOK DOSEN (PNS & PPPK)                                               --}}
    {{-- ========================================================================= --}}
    @if($showDosenGroup)
        {!! $renderKop() !!}
        @php $renderedGroups++; @endphp

        @if($showDosenPns)
            <div class="section-header">
                I. DAFTAR URUT KEPANGKATAN (DUK) DOSEN PNS ({{ count($dosenPnsList) }} ORANG)
            </div>
            <table>
                <thead>
                    <tr>
                        <th width="3%">NO</th>
                        <th width="16%">NAMA / NIP / NIDN</th>
                        <th width="8%">GOL / PANGKAT</th>
                        <th width="12%">UNIT KERJA &amp; JABATAN</th>
                        <th width="10%">LATIHAN JABATAN / DIKLAT</th>
                        <th width="7%">PENDIDIKAN (THN)</th>
                        <th width="8%">TGL LAHIR / USIA</th>
                        <th width="9%">TMT PANGKAT<br>(Lama / KP Depan)</th>
                        <th width="9%">TMT KGB<br>(Lama / Depan)</th>
                        <th width="7%">MASA KERJA</th>
                        <th width="11%">SATYALANCANA / STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dosenPnsList as $row)
                        <tr>
                            <td class="text-center">{{ $row->official_duk_rank ?? $loop->iteration }}</td>
                            <td>
                                <strong>{{ $row->nama_lengkap ?? $row->nama }}</strong><br>
                                <span class="muted">NIP. {{ $row->nip ?? '-' }}</span>
                                @if($row->nidn_nuptk)
                                    <br><span class="muted" style="color: #0369a1;">NIDN: {{ $row->nidn_nuptk }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <strong>{{ $row->golongan?->nama_golongan ?? '-' }}</strong><br>
                                <span class="muted">{{ $row->golongan?->nama_pangkat ?? '' }}</span>
                            </td>
                            <td>
                                <strong>{{ $row->unit_kerja_tampil }}</strong><br>
                                <span class="muted">{{ $row->jabatan_tampil }}</span>
                                @if($row->tmt_jabatan_tampil !== '-')
                                    <br><span class="muted">TMT Jab: {{ $row->tmt_jabatan_tampil }}</span>
                                @endif
                            </td>
                            <td>{{ $row->diklat_tampil }}</td>
                            <td class="text-center">{{ $row->pendidikan_duk_tampil }}</td>
                            <td class="text-center">{{ $row->usia_duk_tampil }}</td>
                            <td class="text-center">
                                {{ $row->tmt_pangkat_terakhir ? $row->tmt_pangkat_terakhir->format('d/m/Y') : '-' }}<br>
                                <strong>{{ $row->kp_berikutnya_kalkulasi ? $row->kp_berikutnya_kalkulasi->format('d/m/Y') : '-' }}</strong>
                            </td>
                            <td class="text-center">
                                {{ $row->tmt_kgb_terakhir ? $row->tmt_kgb_terakhir->format('d/m/Y') : '-' }}<br>
                                <strong>{{ $row->kgb_berikutnya_kalkulasi ? $row->kgb_berikutnya_kalkulasi->format('d/m/Y') : '-' }}</strong>
                            </td>
                            <td class="text-center">{{ $row->masa_kerja_formatted }}</td>
                            <td class="text-center">
                                {{ $row->satyalancana_tampil }}<br>
                                <span class="muted">({{ $row->status_pegawai ?? 'Aktif' }})</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center">Tidak ada data Dosen PNS.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        @if($showDosenPppk)
            <div class="section-header" style="border-left-color: #3730a3; background-color: #eef2ff; color: #3730a3;">
                II. DAFTAR URUT KEPANGKATAN (DUK) DOSEN PPPK ({{ count($dosenPppkList) }} ORANG) — PERPRES NO. 11/2024
            </div>
            <table>
                <thead>
                    <tr>
                        <th width="3%">NO</th>
                        <th width="16%">NAMA / NI PPPK / NIDN</th>
                        <th width="7%">GOL. PPPK</th>
                        <th width="12%">UNIT KERJA &amp; JABATAN</th>
                        <th width="10%">LATIHAN JABATAN / DIKLAT</th>
                        <th width="7%">PENDIDIKAN (THN)</th>
                        <th width="8%">TGL LAHIR / USIA</th>
                        <th width="7%">TMT ANGKAT</th>
                        <th width="12%">MASA PERJANJIAN KERJA</th>
                        <th width="9%">TMT KGB<br>(Lama / Depan)</th>
                        <th width="9%">MASA KERJA / STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dosenPppkList as $row)
                        <tr>
                            <td class="text-center">{{ $row->official_duk_rank ?? $loop->iteration }}</td>
                            <td>
                                <strong>{{ $row->nama_lengkap ?? $row->nama }}</strong><br>
                                <span class="muted">NI PPPK. {{ $row->nip ?? '-' }}</span>
                                @if($row->nidn_nuptk)
                                    <br><span class="muted" style="color: #3730a3;">NIDN: {{ $row->nidn_nuptk }}</span>
                                @endif
                            </td>
                            <td class="text-center"><strong>{{ $row->golongan?->nama_golongan ? 'Gol. ' . $row->golongan->nama_golongan : '-' }}</strong></td>
                            <td>
                                <strong>{{ $row->unit_kerja_tampil }}</strong><br>
                                <span class="muted">{{ $row->jabatan_tampil }}</span>
                                @if($row->tmt_jabatan_tampil !== '-')
                                    <br><span class="muted">TMT Jab: {{ $row->tmt_jabatan_tampil }}</span>
                                @endif
                            </td>
                            <td>{{ $row->diklat_tampil }}</td>
                            <td class="text-center">{{ $row->pendidikan_duk_tampil }}</td>
                            <td class="text-center">{{ $row->usia_duk_tampil }}</td>
                            <td class="text-center">{{ $resolveTmtAngkat($row) }}</td>
                            <td class="text-center">{{ $formatKontrak($row) }}</td>
                            <td class="text-center">
                                {{ $row->tmt_kgb_terakhir ? $row->tmt_kgb_terakhir->format('d/m/Y') : '-' }}<br>
                                <strong>{{ $row->kgb_berikutnya_kalkulasi ? $row->kgb_berikutnya_kalkulasi->format('d/m/Y') : '-' }}</strong>
                            </td>
                            <td class="text-center">
                                {{ $row->masa_kerja_formatted }}<br>
                                <span class="muted">({{ $row->status_pegawai ?? 'Aktif' }})</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center">Tidak ada data Dosen PPPK.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    @endif

    {{-- ========================================================================= --}}
    {{-- KELOMPOK TENDIK (PNS & PPPK)                                              --}}
    {{-- ========================================================================= --}}
    @if($showTendikGroup)
        @if($renderedGroups > 0)
            <div class="page-break"></div>
        @endif
        {!! $renderKop() !!}
        @php $renderedGroups++; @endphp

        @if($showTendikPns)
            <div class="section-header" style="border-left-color: #065f46; background-color: #ecfdf5; color: #065f46;">
                III. DAFTAR URUT KEPANGKATAN (DUK) TENAGA KEPENDIDIKAN / TENDIK PNS ({{ count($tendikPnsList) }} ORANG)
            </div>
            <table>
                <thead>
                    <tr>
                        <th width="3%">NO</th>
                        <th width="16%">NAMA / NIP</th>
                        <th width="8%">GOL / PANGKAT</th>
                        <th width="12%">UNIT KERJA &amp; JABATAN</th>
                        <th width="10%">LATIHAN JABATAN / DIKLAT</th>
                        <th width="7%">PENDIDIKAN (THN)</th>
                        <th width="8%">TGL LAHIR / USIA</th>
                        <th width="9%">TMT PANGKAT<br>(Lama / KP Depan)</th>
                        <th width="9%">TMT KGB<br>(Lama / Depan)</th>
                        <th width="7%">MASA KERJA</th>
                        <th width="11%">SATYALANCANA / STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tendikPnsList as $row)
                        <tr>
                            <td class="text-center">{{ $row->official_duk_rank ?? $loop->iteration }}</td>
                            <td>
                                <strong>{{ $row->nama_lengkap ?? $row->nama }}</strong><br>
                                <span class="muted">NIP. {{ $row->nip ?? '-' }}</span>
                            </td>
                            <td class="text-center">
                                <strong>{{ $row->golongan?->nama_golongan ?? '-' }}</strong><br>
                                <span class="muted">{{ $row->golongan?->nama_pangkat ?? '' }}</span>
                            </td>
                            <td>
                                <strong>{{ $row->unit_kerja_tampil }}</strong><br>
                                <span class="muted">{{ $row->jabatan_tampil }}</span>
                                @if($row->tmt_jabatan_tampil !== '-')
                                    <br><span class="muted">TMT Jab: {{ $row->tmt_jabatan_tampil }}</span>
                                @endif
                            </td>
                            <td>{{ $row->diklat_tampil }}</td>
                            <td class="text-center">{{ $row->pendidikan_duk_tampil }}</td>
                            <td class="text-center">{{ $row->usia_duk_tampil }}</td>
                            <td class="text-center">
                                {{ $row->tmt_pangkat_terakhir ? $row->tmt_pangkat_terakhir->format('d/m/Y') : '-' }}<br>
                                <strong>{{ $row->kp_berikutnya_kalkulasi ? $row->kp_berikutnya_kalkulasi->format('d/m/Y') : '-' }}</strong>
                            </td>
                            <td class="text-center">
                                {{ $row->tmt_kgb_terakhir ? $row->tmt_kgb_terakhir->format('d/m/Y') : '-' }}<br>
                                <strong>{{ $row->kgb_berikutnya_kalkulasi ? $row->kgb_berikutnya_kalkulasi->format('d/m/Y') : '-' }}</strong>
                            </td>
                            <td class="text-center">{{ $row->masa_kerja_formatted }}</td>
                            <td class="text-center">
                                {{ $row->satyalancana_tampil }}<br>
                                <span class="muted">({{ $row->status_pegawai ?? 'Aktif' }})</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center">Tidak ada data Tendik PNS.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        @if($showTendikPppk)
            <div class="section-header" style="border-left-color: #115e59; background-color: #f0fdfa; color: #115e59;">
                IV. DAFTAR URUT KEPANGKATAN (DUK) TENAGA KEPENDIDIKAN / TENDIK PPPK ({{ count($tendikPppkList) }} ORANG) — PERPRES NO. 11/2024
            </div>
            <table>
                <thead>
                    <tr>
                        <th width="3%">NO</th>
                        <th width="16%">NAMA / NI PPPK</th>
                        <th width="7%">GOL. PPPK</th>
                        <th width="12%">UNIT KERJA &amp; JABATAN</th>
                        <th width="10%">LATIHAN JABATAN / DIKLAT</th>
                        <th width="7%">PENDIDIKAN (THN)</th>
                        <th width="8%">TGL LAHIR / USIA</th>
                        <th width="7%">TMT ANGKAT</th>
                        <th width="12%">MASA PERJANJIAN KERJA</th>
                        <th width="9%">TMT KGB<br>(Lama / Depan)</th>
                        <th width="9%">MASA KERJA / STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tendikPppkList as $row)
                        <tr>
                            <td class="text-center">{{ $row->official_duk_rank ?? $loop->iteration }}</td>
                            <td>
                                <strong>{{ $row->nama_lengkap ?? $row->nama }}</strong><br>
                                <span class="muted">NI PPPK. {{ $row->nip ?? '-' }}</span>
                            </td>
                            <td class="text-center"><strong>{{ $row->golongan?->nama_golongan ? 'Gol. ' . $row->golongan->nama_golongan : '-' }}</strong></td>
                            <td>
                                <strong>{{ $row->unit_kerja_tampil }}</strong><br>
                                <span class="muted">{{ $row->jabatan_tampil }}</span>
                                @if($row->tmt_jabatan_tampil !== '-')
                                    <br><span class="muted">TMT Jab: {{ $row->tmt_jabatan_tampil }}</span>
                                @endif
                            </td>
                            <td>{{ $row->diklat_tampil }}</td>
                            <td class="text-center">{{ $row->pendidikan_duk_tampil }}</td>
                            <td class="text-center">{{ $row->usia_duk_tampil }}</td>
                            <td class="text-center">{{ $resolveTmtAngkat($row) }}</td>
                            <td class="text-center">{{ $formatKontrak($row) }}</td>
                            <td class="text-center">
                                {{ $row->tmt_kgb_terakhir ? $row->tmt_kgb_terakhir->format('d/m/Y') : '-' }}<br>
                                <strong>{{ $row->kgb_berikutnya_kalkulasi ? $row->kgb_berikutnya_kalkulasi->format('d/m/Y') : '-' }}</strong>
                            </td>
                            <td class="text-center">
                                {{ $row->masa_kerja_formatted }}<br>
                                <span class="muted">({{ $row->status_pegawai ?? 'Aktif' }})</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center">Tidak ada data Tendik PPPK.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    @endif

    {{-- ========================================================================= --}}
    {{-- KELOMPOK PHL & TENAGA KONTRAK (ULP)                                       --}}
    {{-- ========================================================================= --}}
    @if($showPhl)
        @if($renderedGroups > 0)
            <div class="page-break"></div>
        @endif
        {!! $renderKop() !!}
        @php $renderedGroups++; @endphp

        <div class="section-header" style="border-left-color: #92400e; background-color: #fffbeb; color: #92400e;">
            V. DAFTAR PEGAWAI HARIAN LEPAS (PHL) &amp; TENAGA KONTRAK (ULP) ({{ count($phlList) }} ORANG)
        </div>
        <table>
            <thead>
                <tr>
                    <th width="4%">NO</th>
                    <th width="19%">NAMA / ID PEGAWAI</th>
                    <th width="7%">KATEGORI</th>
                    <th width="17%">JENIS KONTRAK / JABATAN</th>
                    <th width="16%">UNIT KERJA</th>
                    <th width="8%">PENDIDIKAN</th>
                    <th width="15%">PERIODE KONTRAK</th>
                    <th width="8%">MASA KERJA</th>
                    <th width="6%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @forelse($phlList as $row)
                    @php $isUlp = $row->profil_kategori === 'ulp'; @endphp
                    <tr>
                        <td class="text-center">{{ $row->official_duk_rank ?? $loop->iteration }}</td>
                        <td>
                            <strong>{{ $row->nama_lengkap ?? $row->nama }}</strong><br>
                            <span class="muted">ID: {{ $row->nip ?? '-' }}</span>
                        </td>
                        <td class="text-center">
                            <span class="{{ $isUlp ? 'badge-ulp' : 'badge-phl' }}">{{ $isUlp ? 'ULP' : 'PHL' }}</span>
                        </td>
                        <td>
                            <strong>{{ $row->jabatan?->nama_jabatan ?? ($isUlp ? 'Tenaga ULP' : 'Tenaga Penunjang / PHL') }}</strong><br>
                            <span class="muted" style="color: #92400e;">{{ $row->jenis_kontrak ?? ($isUlp ? 'Kontrak ULP' : 'Kontrak Kerja') }}</span>
                        </td>
                        <td>{{ $row->unit_kerja_tampil }}</td>
                        <td class="text-center">{{ $row->pendidikan_tampil }}</td>
                        <td class="text-center">{{ $formatKontrak($row, true) }}</td>
                        <td class="text-center">{{ $row->masa_kerja_formatted }}</td>
                        <td class="text-center">{{ $row->status_pegawai ?? 'Aktif' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center">Tidak ada data PHL / ULP.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    {{-- REKAPITULASI (Terscope sesuai kategori yang dicetak) --}}
    @php
        $ulpCount = $phlList->filter(fn ($p) => $p->profil_kategori === 'ulp')->count();
        $phlOnlyCount = $phlList->count() - $ulpCount;
        $rekapRows = [];
        if ($showDosenPns)   $rekapRows[] = ['Dosen PNS (Tenaga Pendidik PNS)', count($dosenPnsList)];
        if ($showDosenPppk)  $rekapRows[] = ['Dosen PPPK (Tenaga Pendidik PPPK)', count($dosenPppkList)];
        if ($showTendikPns)  $rekapRows[] = ['Tendik PNS (Tenaga Kependidikan PNS)', count($tendikPnsList)];
        if ($showTendikPppk) $rekapRows[] = ['Tendik PPPK (Tenaga Kependidikan PPPK)', count($tendikPppkList)];
        if ($showPhl) {
            $rekapRows[] = ['Pegawai Harian Lepas (PHL)', $phlOnlyCount];
            $rekapRows[] = ['Tenaga Kontrak / ULP', $ulpCount];
        }
        $totalRekap = array_sum(array_column($rekapRows, 1));
    @endphp
    <div class="rekap-container">
        <div class="rekap-title">REKAPITULASI {{ $scope === 'all' ? 'DUK PEGAWAI' : strtoupper(\App\Exports\DukExport::scopeLabel($scope)) }}:</div>
        <table style="table-layout: auto;">
            <thead>
                <tr>
                    <th>KATEGORI PEGAWAI</th>
                    <th width="28%">JUMLAH</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rekapRows as [$label, $val])
                    <tr>
                        <td>{{ $label }}</td>
                        <td class="text-center text-bold">{{ $val }} Orang</td>
                    </tr>
                @endforeach
                <tr style="background-color: #dbeafe; font-weight: bold;">
                    <td>TOTAL</td>
                    <td class="text-center">{{ $totalRekap }} Orang</td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
