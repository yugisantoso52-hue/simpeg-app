<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Arsip Persuratan Terpadu — SIKAP FKP UNRI</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9pt; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h2 { margin: 0; font-size: 12pt; text-transform: uppercase; }
        .header p { margin: 2px 0 0; font-size: 8.5pt; color: #475569; }
        .kpi { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .kpi td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: center; background: #f8fafc; }
        .kpi .num { font-size: 12pt; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; font-size: 8pt; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: top; }
        table.data th { background: #0f172a; color: #ffffff; text-align: left; }
        .badge-elek { color: #065f46; font-weight: bold; }
        .badge-man { color: #92400e; font-weight: bold; }
        .footer { margin-top: 14px; font-size: 7.5pt; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Buku Agenda & Rekapitulasi Arsip Persuratan Terpadu</h2>
        <p>Fakultas Keperawatan Universitas Riau — SIKAP FKP UNRI | Tahun: {{ $filters['tahun'] ?: 'Semua Tahun' }} | Modul: {{ strtoupper($filters['modul']) }}</p>
    </div>

    <table class="kpi">
        <tr>
            <td><div>Total Surat</div><div class="num">{{ $stats['total'] }}</div></td>
            <td><div>TTE & Paraf Elektronik</div><div class="num">{{ $stats['elektronik'] }} ({{ $stats['persen_elektronik'] }}%)</div></td>
            <td><div>TTD & Paraf Manual</div><div class="num">{{ $stats['manual'] }} ({{ $stats['persen_manual'] }}%)</div></td>
            <td><div>Sudah Terarsip</div><div class="num">{{ $stats['terarsip'] }}</div></td>
            <td><div>Menunggu Scan Manual</div><div class="num">{{ $stats['menunggu_scan'] }}</div></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 3%;">No</th>
                <th style="width: 14%;">Modul / Jenis</th>
                <th style="width: 18%;">Nomor Surat</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 21%;">Pegawai & NIP</th>
                <th style="width: 16%;">Metode TTD & Paraf</th>
                <th style="width: 18%;">Status Arsip</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $i => $r)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $r['modul_label'] }}</strong><br>{{ $r['judul'] }}</td>
                    <td>{{ $r['nomor_surat'] }}</td>
                    <td>{{ $r['tanggal_label'] }}</td>
                    <td><strong>{{ $r['pegawai_nama'] }}</strong><br>NIP. {{ $r['pegawai_nip'] }}</td>
                    <td>
                        @if($r['metode_ttd'] === 'manual')
                            <span class="badge-man">TTD & Paraf Manual (Basah)</span>
                        @else
                            <span class="badge-elek">TTE & Paraf Elektronik</span>
                        @endif
                    </td>
                    <td>
                        @if($r['status_arsip'] === 'terarsip')
                            Terarsip {{ $r['file_arsip_final'] ? '(Scan Basah)' : '(TTE)' }}
                            @if($r['diarsipkan_at'])<br><small>{{ $r['diarsipkan_at'] }}</small>@endif
                        @elseif($r['status_arsip'] === 'menunggu_scan_manual')
                            Menunggu Scan Manual
                        @else
                            Belum Diarsipkan
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 16px;">Tidak ada data arsip persuratan untuk filter terpilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak dari SIKAP FKP UNRI pada {{ now()->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i') }} WIB
    </div>
</body>
</html>
