<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Kuota Cuti Pegawai Tahun {{ $tahun }}</title>
    <style>
        @page {
            margin: 10mm;
            size: a4 landscape;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 8.5pt;
            color: #000;
            line-height: 1.2;
        }
        .header {
            text-align: center;
            margin-bottom: 12px;
        }
        .header h3 {
            margin: 0;
            font-size: 11pt;
            text-transform: uppercase;
        }
        .header h4 {
            margin: 2px 0;
            font-size: 9.5pt;
            font-weight: normal;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        th, td {
            border: 1px solid #000;
            padding: 3px 5px;
            vertical-align: middle;
        }
        th {
            background-color: #f0f0f0;
            text-align: center;
            font-weight: bold;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
    </style>
</head>
<body>

    <div class="header">
        <h3>REKAPITULASI REALISASI & KUOTA CUTI PEGAWAI</h3>
        <h4>FAKULTAS KEPERAWATAN UNIVERSITAS RIAU — TAHUN ANGGARAN {{ $tahun }}</h4>
        <div style="font-size: 8pt; color: #444; margin-top: 2px;">
            Dasar Hukum: UU No. 20/2023 tentang ASN, PP No. 11/2017 jo. 17/2020 &amp; PerBKN No. 24/2017 jo. 7/2021 (PNS), serta PP No. 49/2018, PerBKN No. 7/2022 &amp; SE MenPANRB No. 14/2023 (PPPK)
            @if($unitKerja) | Unit Kerja: {{ $unitKerja->nama_unit }} @endif
            @if($jenisPegawai) | Kategori: {{ $jenisPegawai }} @endif
            @if(!empty($statusAsn)) | Status ASN: {{ $statusAsn }} @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width: 3%;">NO</th>
                <th rowspan="2" style="width: 18%;">NAMA PEGAWAI &amp; NIP</th>
                <th rowspan="2" style="width: 15%;">JABATAN &amp; UNIT KERJA</th>
                <th colspan="9" style="background-color: #e6edf5;">JENIS CUTI (PERATURAN BKN NO. 7 TAHUN 2022)</th>
                <th rowspan="2" style="width: 18%;">TGL PENGAJUAN &amp; PELAKSANAAN</th>
            </tr>
            <tr>
                <th style="width: 5%;">{{ $tahun - 2 }}<br>(N-2)</th>
                <th style="width: 5%;">{{ $tahun - 1 }}<br>(N-1)</th>
                <th style="width: 5%;">{{ $tahun }}<br>(N)</th>
                <th style="width: 5%; background-color: #e0f2fe; font-weight: bold;">SISA</th>
                <th style="width: 5%;">BESAR<br><span style="font-size: 6.5pt; font-weight: normal;">(PNS)</span></th>
                <th style="width: 5%;">SAKIT</th>
                <th style="width: 6%;">LAHIR</th>
                <th style="width: 4%;">CAP<br><span style="font-size: 6.5pt; font-weight: normal;">(PNS)</span></th>
                <th style="width: 4%;">CLTN<br><span style="font-size: 6.5pt; font-weight: normal;">(PNS)</span></th>
            </tr>
        </thead>
        <tbody>
            @if(!empty($groups))
                @foreach($groups as $g)
                    <tr>
                        <td colspan="13" style="background-color: #e2e8f0; font-weight: bold; font-size: 8.5pt; padding: 4px 6px;">
                            {{ $g['label'] }} ({{ count($g['items']) }} Orang)
                        </td>
                    </tr>
                    @foreach($g['items'] as $p)
                        @php
                            $rekap = $p->getCutiRekapBkn($tahun);
                            $isPppkPdf = $rekap['is_pppk'];
                        @endphp
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>
                                <strong>{{ $p->nama_lengkap ?? $p->nama }}</strong><br>
                                <span style="font-size: 7.5pt; color: #444;">NIP. {{ $p->nip ?? '-' }}</span>
                            </td>
                            <td style="font-size: 7.5pt;">
                                {{ $p->jabatan_tampil }}<br>
                                <span style="color: #555;">{{ $p->unit_kerja_tampil }}</span>
                            </td>
                            <td class="text-center">{{ $rekap['n2'] ?? '-' }}</td>
                            <td class="text-center">{{ $rekap['n1'] ?? '-' }}</td>
                            <td class="text-center font-bold">{{ $rekap['n_terpakai'] ?? '-' }}</td>
                            <td class="text-center font-bold" style="background-color: #f0f9ff;">{{ $rekap['sisa'] }}</td>
                            <td class="text-center" style="{{ $isPppkPdf ? 'color: #888; font-size: 6.5pt;' : '' }}">
                                {{ $rekap['cuti_besar'] ?? ($isPppkPdf ? 'Tdk Berlaku' : '-') }}
                            </td>
                            <td class="text-center">{{ $rekap['cuti_sakit'] ?? '-' }}</td>
                            <td class="text-center font-bold">{{ $rekap['cuti_melahirkan'] ? $rekap['cuti_melahirkan'] . ' Bln' : '-' }}</td>
                            <td class="text-center" style="{{ $isPppkPdf ? 'color: #888; font-size: 6.5pt;' : '' }}">
                                {{ $rekap['cuti_cap'] ?? ($isPppkPdf ? 'Tdk Berlaku' : '-') }}
                            </td>
                            <td class="text-center" style="{{ $isPppkPdf ? 'color: #888; font-size: 6.5pt;' : '' }}">
                                {{ $rekap['cuti_cltn'] ?? ($isPppkPdf ? 'Tdk Berlaku' : '-') }}
                            </td>
                            <td style="font-size: 7pt; line-height: 1.3;">
                                @if(!empty($rekap['daftar_transaksi']))
                                    @if(count($rekap['daftar_transaksi']) > 1)
                                        <div style="font-weight: bold; color: #3730a3; margin-bottom: 2px;">{{ count($rekap['daftar_transaksi']) }}x Cuti Tahun {{ $tahun }}</div>
                                    @endif
                                    @foreach($rekap['daftar_transaksi'] as $tx)
                                        <div style="margin-bottom: 2px; border-bottom: {{ !$loop->last ? '0.5pt dotted #ccc' : 'none' }}; padding-bottom: 1px;">
                                            <strong>@if(count($rekap['daftar_transaksi']) > 1){{ $tx['urutan'] }}. @endif{{ $tx['jenis_cuti_label'] ?? $tx['jenis_cuti'] }}</strong>
                                            <span style="color: #555;">({{ $tx['metode_ttd'] === 'manual' ? 'Manual' : 'TTE' }})</span><br>
                                            Ajuan: {{ $tx['tgl_pengajuan_singkat'] }}<br>
                                            Pelaks: {{ $tx['tgl_pelaksanaan_label'] }} ({{ $tx['jumlah_hari'] }} hk)
                                        </div>
                                    @endforeach
                                @elseif(!empty($rekap['catatan_penyesuaian']) && ($rekap['n_terpakai'] ?? 0) > 0)
                                    <span style="font-size: 6.5pt; color: #92400e;">Penyesuaian: {{ $rekap['catatan_penyesuaian'] }}</span>
                                @else
                                    {{ $rekap['tgl_pengajuan'] }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            @else
                <tr>
                    <td colspan="13" class="text-center">Tidak ada data pegawai.</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div style="font-size: 7.5pt; color: #333; margin-top: 6px;">
        <strong>Keterangan Pemisahan Hak Cuti (UU No. 20/2023, PerBKN No. 24/2017 jo. 7/2021 &amp; PerBKN No. 7/2022):</strong>
        <strong>[PNS]</strong> Berhak atas 7 jenis cuti (Tahunan, Besar, Sakit, Melahirkan, CAP, CLTN, Bersama). |
        <strong>[PPPK]</strong> Berdasarkan Pasal 4 PerBKN No. 7 Tahun 2022 &amp; SE MenPANRB No. 14/2023 hanya berhak atas 4 jenis cuti (Tahunan, Sakit, Melahirkan, Bersama); kolom bertanda <strong>Tdk Berlaku</strong> tidak berlaku bagi PPPK (alasan penting bagi PPPK mengikuti ketentuan Cuti Tahunan Pasal 9 maks. 6 hari kerja).
    </div>

    @php
        $kabagInfo = $kabagData ?? app(\App\Services\PejabatService::class)->getKabag();
    @endphp
    <table style="border: none; margin-top: 20px;">
        <tr style="border: none;">
            <td style="border: none; width: 65%;"></td>
            <td style="border: none; width: 35%; text-align: center;">
                Pekanbaru, {{ now()->translatedFormat('d F Y') }}<br>
                {{ $kabagInfo['jabatan'] ?? 'Kepala Bagian Umum' }},<br><br><br><br>
                <strong>{{ $kabagInfo['nama'] ?? 'Kepala Bagian Umum' }}</strong><br>
                NIP. {{ $kabagInfo['nip'] ?? '-' }}
            </td>
        </tr>
    </table>

</body>
</html>
