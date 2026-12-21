<?php

namespace App\Exports\Sheets;

use App\Models\Pegawai;
use App\Support\DukOrdering;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class DukCategorySheet extends DefaultValueBinder implements FromArray, WithTitle, WithColumnWidths, WithCustomValueBinder, WithEvents
{
    protected string $sheetTitle;
    protected string $kopSubtitle;
    protected string $schema; // 'dosen' | 'tendik' | 'phl'
    /** @var array<int, array{title: string, badge: string, color: string, bg: string, type: string, rows: Collection}> */
    protected array $sections;

    /** @var array<int, array{banner: int, header: int, data_start: int, data_end: int, empty: bool}> */
    protected array $layoutMeta = [];

    /**
     * @param  array<int, array{title: string, badge: string, color: string, bg: string, type: string, rows: Collection}>  $sections
     */
    public function __construct(string $sheetTitle, string $kopSubtitle, string $schema, array $sections)
    {
        $this->sheetTitle = mb_substr($sheetTitle, 0, 31);
        $this->kopSubtitle = $kopSubtitle;
        $this->schema = $schema;
        $this->sections = $sections;
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function columnWidths(): array
    {
        return match ($this->schema) {
            'dosen' => [
                'A' => 6,   // NO
                'B' => 30,  // NAMA LENGKAP
                'C' => 22,  // NIP / NI PPPK
                'D' => 15,  // NIDN / NUPTK
                'E' => 20,  // GOL / PANGKAT
                'F' => 26,  // JABATAN
                'G' => 13,  // TMT JABATAN
                'H' => 24,  // UNIT KERJA
                'I' => 24,  // LATIHAN JABATAN / DIKLAT
                'J' => 17,  // PENDIDIKAN (THN LULUS)
                'K' => 19,  // TGL LAHIR / USIA
                'L' => 20,  // TMT PANGKAT/KP | TMT PENGANGKATAN
                'M' => 22,  // TMT KGB | MASA PERJANJIAN KERJA
                'N' => 20,  // MASA KERJA | TMT KGB
                'O' => 21,  // SATYALANCANA/STATUS | MASA KERJA/STATUS
            ],
            'tendik' => [
                'A' => 6,   // NO
                'B' => 30,  // NAMA LENGKAP
                'C' => 22,  // NIP / NI PPPK
                'D' => 20,  // GOL / PANGKAT
                'E' => 26,  // JABATAN
                'F' => 13,  // TMT JABATAN
                'G' => 24,  // UNIT KERJA
                'H' => 24,  // LATIHAN JABATAN / DIKLAT
                'I' => 17,  // PENDIDIKAN (THN LULUS)
                'J' => 19,  // TGL LAHIR / USIA
                'K' => 20,  // TMT PANGKAT/KP | TMT PENGANGKATAN
                'L' => 22,  // TMT KGB | MASA PERJANJIAN KERJA
                'M' => 20,  // MASA KERJA | TMT KGB
                'N' => 21,  // SATYALANCANA/STATUS | MASA KERJA/STATUS
            ],
            default => [ // 'phl'
                'A' => 6,   // NO
                'B' => 30,  // NAMA LENGKAP
                'C' => 20,  // ID / KODE PEGAWAI
                'D' => 13,  // KATEGORI (PHL / ULP)
                'E' => 25,  // JABATAN
                'F' => 22,  // JENIS KONTRAK
                'G' => 24,  // UNIT KERJA
                'H' => 16,  // PENDIDIKAN
                'I' => 26,  // PERIODE KONTRAK
                'J' => 19,  // MASA KERJA / STATUS
            ],
        };
    }

    public function bindValue(Cell $cell, $value)
    {
        $col = $cell->getColumn();
        $stringCols = $this->schema === 'dosen' ? ['C', 'D'] : ['C'];

        if (in_array($col, $stringCols, true) && $value !== null && $value !== '') {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);
            return true;
        }

        if (is_string($value) && strlen($value) >= 8 && ctype_digit($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function array(): array
    {
        $colCount = count($this->columnWidths());
        $blankRow = array_fill(0, $colCount, '');
        $data = [];
        $this->layoutMeta = [];

        // Kop Instansi Resmi (Rows 1-4) + Spacer (Row 5)
        $data[] = array_replace($blankRow, [0 => 'KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI']);
        $data[] = array_replace($blankRow, [0 => 'UNIVERSITAS RIAU — FAKULTAS KEPERAWATAN']);
        $data[] = array_replace($blankRow, [0 => $this->kopSubtitle]);
        $data[] = array_replace($blankRow, [0 => 'Dasar Hukum: ' . DukOrdering::legalBasisSummary() . '  |  Dicetak: ' . date('d/m/Y')]);
        $data[] = $blankRow;

        $currentRow = 6;

        foreach ($this->sections as $idx => $section) {
            if ($idx > 0) {
                $data[] = $blankRow;
                $currentRow++;
            }

            $rows = $section['rows'];
            $count = count($rows);

            $bannerRow = $currentRow;
            $data[] = array_replace($blankRow, [0 => $section['title'] . " ({$count} ORANG) — {$section['badge']}"]);
            $currentRow++;

            $headerRow = $currentRow;
            $data[] = $this->headingsFor($section['type']);
            $currentRow++;

            $dataStart = $currentRow;
            if ($count === 0) {
                $data[] = array_replace($blankRow, [0 => 'Tidak ada data pegawai pada kategori ini.']);
                $dataEnd = $currentRow;
                $currentRow++;
                $this->layoutMeta[] = [
                    'banner' => $bannerRow,
                    'header' => $headerRow,
                    'data_start' => $dataStart,
                    'data_end' => $dataEnd,
                    'empty' => true,
                    'color' => $section['color'],
                    'bg' => $section['bg'],
                    'type' => $section['type'],
                ];
                continue;
            }

            $seq = 1;
            foreach ($rows as $row) {
                $data[] = $this->formatRow($seq++, $row, $section['type']);
                $currentRow++;
            }
            $dataEnd = $currentRow - 1;

            $this->layoutMeta[] = [
                'banner' => $bannerRow,
                'header' => $headerRow,
                'data_start' => $dataStart,
                'data_end' => $dataEnd,
                'empty' => false,
                'color' => $section['color'],
                'bg' => $section['bg'],
                'type' => $section['type'],
            ];
        }

        // Footer Catatan
        $data[] = $blankRow;
        $data[] = array_replace($blankRow, [0 => 'Catatan: Kolom NIP / NI PPPK / NIDN disimpan sebagai teks murni tanpa tanda petik. Urutan DUK dihitung otomatis sesuai regulasi ASN yang berlaku.']);

        return $data;
    }

    protected function headingsFor(string $type): array
    {
        return match ($type) {
            'dosen_pns' => [
                'NO',
                'NAMA LENGKAP',
                'NIP',
                'NIDN / NUPTK',
                'GOL / PANGKAT',
                'JABATAN',
                'TMT JABATAN',
                'UNIT KERJA',
                'LATIHAN JABATAN / DIKLAT',
                'PENDIDIKAN (THN LULUS)',
                'TGL LAHIR / USIA',
                "TMT PANGKAT\n(LAMA / KP DEPAN)",
                "TMT KGB\n(LAMA / DEPAN)",
                'MASA KERJA',
                "SATYALANCANA /\nSTATUS",
            ],
            'dosen_pppk' => [
                'NO',
                'NAMA LENGKAP',
                'NI PPPK',
                'NIDN / NUPTK',
                'GOLONGAN PPPK',
                'JABATAN',
                'TMT JABATAN',
                'UNIT KERJA',
                'LATIHAN JABATAN / DIKLAT',
                'PENDIDIKAN (THN LULUS)',
                'TGL LAHIR / USIA',
                "TMT\nPENGANGKATAN",
                "MASA PERJANJIAN\nKERJA",
                "TMT KGB\n(LAMA / DEPAN)",
                "MASA KERJA /\nSTATUS",
            ],
            'tendik_pns' => [
                'NO',
                'NAMA LENGKAP',
                'NIP',
                'GOL / PANGKAT',
                'JABATAN',
                'TMT JABATAN',
                'UNIT KERJA',
                'LATIHAN JABATAN / DIKLAT',
                'PENDIDIKAN (THN LULUS)',
                'TGL LAHIR / USIA',
                "TMT PANGKAT\n(LAMA / KP DEPAN)",
                "TMT KGB\n(LAMA / DEPAN)",
                'MASA KERJA',
                "SATYALANCANA /\nSTATUS",
            ],
            'tendik_pppk' => [
                'NO',
                'NAMA LENGKAP',
                'NI PPPK',
                'GOLONGAN PPPK',
                'JABATAN',
                'TMT JABATAN',
                'UNIT KERJA',
                'LATIHAN JABATAN / DIKLAT',
                'PENDIDIKAN (THN LULUS)',
                'TGL LAHIR / USIA',
                "TMT\nPENGANGKATAN",
                "MASA PERJANJIAN\nKERJA",
                "TMT KGB\n(LAMA / DEPAN)",
                "MASA KERJA /\nSTATUS",
            ],
            default => [ // 'phl'
                'NO',
                'NAMA LENGKAP',
                'ID / KODE PEGAWAI',
                'KATEGORI',
                'JABATAN',
                'JENIS KONTRAK',
                'UNIT KERJA',
                'PENDIDIKAN',
                'PERIODE KONTRAK',
                "MASA KERJA /\nSTATUS",
            ],
        };
    }

    protected function formatRow(int $seq, Pegawai $row, string $type): array
    {
        $rank = $row->official_duk_rank ?? $seq;
        $nama = (string) ($row->nama_lengkap ?? $row->nama ?? '-');
        $nip = $this->cleanText($row->nip);
        $nidn = $this->cleanText($row->nidn_nuptk);
        $gol = (string) ($row->golongan?->nama_golongan ?? '-');
        $pangkat = (string) ($row->golongan?->nama_pangkat ?? '');
        $golPangkat = $gol . ($pangkat !== '' ? "\n" . $pangkat : '');
        $golPppk = $gol !== '-' ? ('Gol. ' . $gol) : '-';
        $jabatan = (string) ($row->jabatan_tampil ?? '-');
        $tmtJabatan = (string) ($row->tmt_jabatan_tampil ?? '-');
        $unitKerja = (string) ($row->unit_kerja_tampil ?? '-');
        $diklat = (string) ($row->diklat_tampil ?? '-');
        $pendidikan = (string) ($row->pendidikan_duk_tampil ?? '-');
        $usia = (string) ($row->usia_duk_tampil ?? '-');
        $masaKerja = (string) ($row->masa_kerja_formatted ?? '0 Thn 0 Bln');
        $status = (string) ($row->status_pegawai ?? 'Aktif');

        $tmtKgbLama = $row->tmt_kgb_terakhir ? $row->tmt_kgb_terakhir->format('d/m/Y') : '-';
        $tmtKgbDepan = $row->kgb_berikutnya_kalkulasi ? $row->kgb_berikutnya_kalkulasi->format('d/m/Y') : '-';
        $kgbPair = "Lama: {$tmtKgbLama}\nDepan: {$tmtKgbDepan}";

        if ($type === 'dosen_pns') {
            $tmtPangkatLama = $row->tmt_pangkat_terakhir ? $row->tmt_pangkat_terakhir->format('d/m/Y') : '-';
            $tmtPangkatDepan = $row->kp_berikutnya_kalkulasi ? $row->kp_berikutnya_kalkulasi->format('d/m/Y') : '-';
            $satya = (string) ($row->satyalancana_tampil ?? '-');

            return [
                $rank,
                $nama,
                $nip,
                $nidn,
                $golPangkat,
                $jabatan,
                $tmtJabatan,
                $unitKerja,
                $diklat,
                $pendidikan,
                $usia,
                "Lama: {$tmtPangkatLama}\nKP: {$tmtPangkatDepan}",
                $kgbPair,
                $masaKerja,
                "{$satya}\n({$status})",
            ];
        }

        if ($type === 'dosen_pppk') {
            $tmtAngkat = $this->resolveTmtPengangkatan($row);
            $perjanjian = $this->formatPeriodeKontrak($row);

            return [
                $rank,
                $nama,
                $nip,
                $nidn,
                $golPppk,
                $jabatan,
                $tmtJabatan,
                $unitKerja,
                $diklat,
                $pendidikan,
                $usia,
                $tmtAngkat,
                $perjanjian,
                $kgbPair,
                "{$masaKerja}\n({$status})",
            ];
        }

        if ($type === 'tendik_pns') {
            $tmtPangkatLama = $row->tmt_pangkat_terakhir ? $row->tmt_pangkat_terakhir->format('d/m/Y') : '-';
            $tmtPangkatDepan = $row->kp_berikutnya_kalkulasi ? $row->kp_berikutnya_kalkulasi->format('d/m/Y') : '-';
            $satya = (string) ($row->satyalancana_tampil ?? '-');

            return [
                $rank,
                $nama,
                $nip,
                $golPangkat,
                $jabatan,
                $tmtJabatan,
                $unitKerja,
                $diklat,
                $pendidikan,
                $usia,
                "Lama: {$tmtPangkatLama}\nKP: {$tmtPangkatDepan}",
                $kgbPair,
                $masaKerja,
                "{$satya}\n({$status})",
            ];
        }

        if ($type === 'tendik_pppk') {
            $tmtAngkat = $this->resolveTmtPengangkatan($row);
            $perjanjian = $this->formatPeriodeKontrak($row);

            return [
                $rank,
                $nama,
                $nip,
                $golPppk,
                $jabatan,
                $tmtJabatan,
                $unitKerja,
                $diklat,
                $pendidikan,
                $usia,
                $tmtAngkat,
                $perjanjian,
                $kgbPair,
                "{$masaKerja}\n({$status})",
            ];
        }

        // PHL / ULP
        $kategoriNonAsn = $row->profil_kategori === 'ulp' ? 'ULP' : 'PHL';
        $jabatanNonAsn = (string) ($row->jabatan?->nama_jabatan ?? ($kategoriNonAsn === 'ULP' ? 'Tenaga ULP' : 'Tenaga Penunjang / PHL'));
        $jenisKontrak = (string) ($row->jenis_kontrak ?: ($kategoriNonAsn === 'ULP' ? 'Kontrak ULP' : 'Kontrak Harian / Tahunan'));
        $periode = $this->formatPeriodeKontrak($row, true);

        return [
            $rank,
            $nama,
            $nip,
            $kategoriNonAsn,
            $jabatanNonAsn,
            $jenisKontrak,
            $unitKerja,
            (string) ($row->pendidikan_tampil ?? '-'),
            $periode,
            "{$masaKerja}\n({$status})",
        ];
    }

    protected function resolveTmtPengangkatan(Pegawai $row): string
    {
        $date = $row->tmt_sk_pertama ?? $row->tanggal_masuk ?? $row->tanggal_kontrak_mulai;
        if ($date) {
            return $date->format('d/m/Y');
        }
        $extracted = DukOrdering::extractTmtFromNip($row->nip, true);
        return $extracted ? date('d/m/Y', strtotime($extracted)) : '-';
    }

    protected function formatPeriodeKontrak(Pegawai $row, bool $fallbackTanggalMasuk = false): string
    {
        $mulai = $row->tanggal_kontrak_mulai
            ? $row->tanggal_kontrak_mulai->format('d/m/Y')
            : (($fallbackTanggalMasuk && $row->tanggal_masuk) ? $row->tanggal_masuk->format('d/m/Y') : null);
        $selesai = $row->tanggal_kontrak_selesai ? $row->tanggal_kontrak_selesai->format('d/m/Y') : null;

        if ($mulai && $selesai) {
            return "{$mulai} s/d {$selesai}";
        }
        if ($mulai) {
            return "{$mulai} s/d Aktif";
        }
        if ($selesai) {
            return "s/d {$selesai}";
        }
        return '-';
    }

    protected function cleanText(?string $value): string
    {
        $trimmed = ltrim(trim((string) $value), "'");
        return $trimmed === '' ? '-' : $trimmed;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $widths = $this->columnWidths();
                $colCount = count($widths);
                $lastCol = Coordinate::stringFromColumnIndex($colCount);
                $highestRow = $sheet->getHighestRow();

                // Pastikan autoSize mati pada semua kolom agar tidak melar oleh teks judul
                foreach ($widths as $colLetter => $width) {
                    $sheet->getColumnDimension($colLetter)->setAutoSize(false);
                    $sheet->getColumnDimension($colLetter)->setWidth($width);
                }

                // Font default sheet
                $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(9);

                // Merge & style Kop Instansi (Rows 1-4)
                foreach ([1, 2, 3, 4] as $r) {
                    $sheet->mergeCells("A{$r}:{$lastCol}{$r}");
                    $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER)
                        ->setWrapText(true);
                }
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('0F172A');
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('1E3A8A');
                $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('1E293B');
                $sheet->getStyle('A4')->getFont()->setItalic(true)->setSize(8.5)->getColor()->setRGB('475569');
                $sheet->getStyle("A4:{$lastCol}4")->getBorders()->getBottom()
                    ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('1E3A8A');

                $sheet->getRowDimension(1)->setRowHeight(18);
                $sheet->getRowDimension(2)->setRowHeight(21);
                $sheet->getRowDimension(3)->setRowHeight(18);
                $sheet->getRowDimension(4)->setRowHeight(18);
                $sheet->getRowDimension(5)->setRowHeight(8);

                // Format masing-masing section
                $centerCols = match ($this->schema) {
                    'dosen' => ['A', 'C', 'D', 'E', 'G', 'J', 'K', 'L', 'M', 'N', 'O'],
                    'tendik' => ['A', 'C', 'D', 'F', 'I', 'J', 'K', 'L', 'M', 'N'],
                    default => ['A', 'C', 'D', 'H', 'I', 'J'],
                };

                foreach ($this->layoutMeta as $meta) {
                    $banner = $meta['banner'];
                    $header = $meta['header'];
                    $start = $meta['data_start'];
                    $end = $meta['data_end'];
                    $color = $meta['color'];
                    $bg = $meta['bg'];

                    // Banner Section
                    $sheet->mergeCells("A{$banner}:{$lastCol}{$banner}");
                    $sheet->getStyle("A{$banner}:{$lastCol}{$banner}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => $color]],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_LEFT,
                            'vertical' => Alignment::VERTICAL_CENTER,
                            'indent' => 1,
                        ],
                        'borders' => [
                            'left' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => $color]],
                            'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                            'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                            'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                        ],
                    ]);
                    $sheet->getRowDimension($banner)->setRowHeight(22);

                    // Header Tabel
                    $sheet->getStyle("A{$header}:{$lastCol}{$header}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => 'FFFFFF']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical' => Alignment::VERTICAL_CENTER,
                            'wrapText' => true,
                        ],
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1E3A8A']],
                        ],
                    ]);
                    $sheet->getRowDimension($header)->setRowHeight(28);

                    if ($meta['empty']) {
                        $sheet->mergeCells("A{$start}:{$lastCol}{$start}");
                        $sheet->getStyle("A{$start}:{$lastCol}{$start}")->applyFromArray([
                            'font' => ['italic' => true, 'color' => ['rgb' => '64748B']],
                            'alignment' => [
                                'horizontal' => Alignment::HORIZONTAL_CENTER,
                                'vertical' => Alignment::VERTICAL_CENTER,
                            ],
                            'borders' => [
                                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                            ],
                        ]);
                        $sheet->getRowDimension($start)->setRowHeight(22);
                        continue;
                    }

                    // Data Rows
                    $sheet->getStyle("A{$start}:{$lastCol}{$end}")->applyFromArray([
                        'font' => ['size' => 8.5, 'color' => ['rgb' => '0F172A']],
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_CENTER,
                            'wrapText' => true,
                        ],
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                        ],
                    ]);

                    // Alignment per kolom
                    foreach ($widths as $colLetter => $_w) {
                        $hAlign = in_array($colLetter, $centerCols, true)
                            ? Alignment::HORIZONTAL_CENTER
                            : Alignment::HORIZONTAL_LEFT;
                        $sheet->getStyle("{$colLetter}{$start}:{$colLetter}{$end}")
                            ->getAlignment()->setHorizontal($hAlign);
                    }

                    // Zebra striping + dynamic row height agar teks multi-baris tidak terpotong
                    $colWidthsNumeric = array_values($widths);
                    for ($r = $start; $r <= $end; $r++) {
                        if (($r - $start) % 2 === 1) {
                            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }

                        $maxLines = 1;
                        for ($c = 1; $c <= $colCount; $c++) {
                            $val = (string) ($sheet->getCell(Coordinate::stringFromColumnIndex($c) . $r)->getValue() ?? '');
                            if ($val === '') {
                                continue;
                            }
                            $w = max(6, (int) ($colWidthsNumeric[$c - 1] ?? 14));
                            $parts = explode("\n", $val);
                            $lines = 0;
                            foreach ($parts as $p) {
                                $len = mb_strlen($p);
                                $lines += max(1, (int) ceil($len / max(4, $w - 1)));
                            }
                            if ($lines > $maxLines) {
                                $maxLines = $lines;
                            }
                        }

                        $sheet->getRowDimension($r)->setRowHeight(max(22, min(72, $maxLines * 13 + 7)));
                    }

                    // Format text explicit di kolom ID/NIP agar Excel tidak mengubah saat diedit
                    $stringCols = $this->schema === 'dosen' ? ['C', 'D'] : ['C'];
                    foreach ($stringCols as $sc) {
                        $sheet->getStyle("{$sc}{$start}:{$sc}{$end}")
                            ->getNumberFormat()->setFormatCode('@');
                    }
                }

                // Catatan footer
                $sheet->mergeCells("A{$highestRow}:{$lastCol}{$highestRow}");
                $sheet->getStyle("A{$highestRow}:{$lastCol}{$highestRow}")->getFont()
                    ->setItalic(true)->setSize(8)->getColor()->setRGB('64748B');
                $sheet->getStyle("A{$highestRow}:{$lastCol}{$highestRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);
                $sheet->getRowDimension($highestRow)->setRowHeight(18);

                // Freeze Pane
                $sheet->freezePane(count($this->layoutMeta) === 1 ? 'A8' : 'A6');

                // Page Setup: A4 Landscape, Fit to 1 page wide
                $setup = $sheet->getPageSetup();
                $setup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $setup->setPaperSize(PageSetup::PAPERSIZE_A4);
                $setup->setFitToPage(true);
                $setup->setFitToWidth(1);
                $setup->setFitToHeight(0);
                $setup->setHorizontalCentered(true);
                $setup->setPrintArea("A1:{$lastCol}{$highestRow}");
                $setup->setRowsToRepeatAtTopByStartAndEnd(1, 4);

                $margins = $sheet->getPageMargins();
                $margins->setTop(0.35)->setBottom(0.35)->setLeft(0.3)->setRight(0.3)->setHeader(0.15)->setFooter(0.15);

                $sheet->setShowGridlines(true);
                $sheet->getHeaderFooter()->setOddFooter('&LSIKAP FKp UNRI — ' . $this->sheetTitle . '&RHalaman &P dari &N');
            },
        ];
    }
}
