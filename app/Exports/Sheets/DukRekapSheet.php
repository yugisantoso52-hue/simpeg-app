<?php

namespace App\Exports\Sheets;

use App\Support\DukOrdering;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class DukRekapSheet implements FromArray, WithTitle, WithColumnWidths, WithEvents
{
    /** @var array<string, int> */
    protected array $counts;

    /**
     * @param  array<string, int>  $counts
     */
    public function __construct(array $counts)
    {
        $this->counts = $counts;
    }

    public function title(): string
    {
        return 'Rekapitulasi';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 38,
            'C' => 24,
            'D' => 14,
            'E' => 14,
        ];
    }

    public function array(): array
    {
        $dosenPns = (int) ($this->counts['dosen_pns'] ?? 0);
        $dosenPppk = (int) ($this->counts['dosen_pppk'] ?? 0);
        $tendikPns = (int) ($this->counts['tendik_pns'] ?? 0);
        $tendikPppk = (int) ($this->counts['tendik_pppk'] ?? 0);
        $phl = (int) ($this->counts['phl'] ?? 0);
        $ulp = (int) ($this->counts['ulp'] ?? 0);
        $total = $dosenPns + $dosenPppk + $tendikPns + $tendikPppk + $phl + $ulp;

        $pct = static fn (int $v): string => $total > 0 ? number_format(($v / $total) * 100, 1) . '%' : '0.0%';

        return [
            ['KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI', '', '', '', ''],
            ['UNIVERSITAS RIAU — FAKULTAS KEPERAWATAN', '', '', '', ''],
            ['REKAPITULASI DAFTAR URUT KEPANGKATAN (DUK) PEGAWAI', '', '', '', ''],
            ['Dicetak: ' . date('d/m/Y') . '  |  ' . DukOrdering::legalBasisSummary(), '', '', '', ''],
            ['', '', '', '', ''],
            ['NO', 'KATEGORI KEPEGAWAIAN', 'STATUS / JENIS', 'JUMLAH', 'PERSENTASE'],
            [1, 'Dosen PNS (Tenaga Pendidik)', 'PNS', $dosenPns, $pct($dosenPns)],
            [2, 'Dosen PPPK (Tenaga Pendidik)', 'PPPK', $dosenPppk, $pct($dosenPppk)],
            [3, 'Tendik PNS (Tenaga Kependidikan)', 'PNS', $tendikPns, $pct($tendikPns)],
            [4, 'Tendik PPPK (Tenaga Kependidikan)', 'PPPK', $tendikPppk, $pct($tendikPppk)],
            [5, 'Pegawai Harian Lepas (PHL)', 'Non-ASN (PHL)', $phl, $pct($phl)],
            [6, 'Tenaga Kontrak / ULP', 'Non-ASN (ULP)', $ulp, $pct($ulp)],
            ['', 'TOTAL KESELURUHAN PEGAWAI', 'Semua Kategori', $total, '100.0%'],
            ['', '', '', '', ''],
            ['RINGKASAN PER KELOMPOK BESAR', '', '', '', ''],
            ['NO', 'KELOMPOK', 'RINCIAN', 'JUMLAH', 'PERSENTASE'],
            [1, 'Total Dosen (ASN)', 'Dosen PNS + Dosen PPPK', $dosenPns + $dosenPppk, $pct($dosenPns + $dosenPppk)],
            [2, 'Total Tendik (ASN)', 'Tendik PNS + Tendik PPPK', $tendikPns + $tendikPppk, $pct($tendikPns + $tendikPppk)],
            [3, 'Total Non-ASN (PHL & ULP)', 'PHL + Tenaga Kontrak / ULP', $phl + $ulp, $pct($phl + $ulp)],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                foreach ($this->columnWidths() as $col => $w) {
                    $sheet->getColumnDimension($col)->setAutoSize(false);
                    $sheet->getColumnDimension($col)->setWidth($w);
                }

                $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(9.5);

                foreach ([1, 2, 3, 4] as $r) {
                    $sheet->mergeCells("A{$r}:E{$r}");
                    $sheet->getStyle("A{$r}:E{$r}")->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER)
                        ->setWrapText(true);
                }
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('0F172A');
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('1E3A8A');
                $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('1E293B');
                $sheet->getStyle('A4')->getFont()->setItalic(true)->setSize(8.5)->getColor()->setRGB('475569');
                $sheet->getStyle('A4:E4')->getBorders()->getBottom()
                    ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('1E3A8A');

                $sheet->getRowDimension(1)->setRowHeight(18);
                $sheet->getRowDimension(2)->setRowHeight(21);
                $sheet->getRowDimension(3)->setRowHeight(18);
                $sheet->getRowDimension(4)->setRowHeight(22);
                $sheet->getRowDimension(5)->setRowHeight(10);

                // Header tabel utama (row 6)
                $sheet->getStyle('A6:E6')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1E3A8A']]],
                ]);
                $sheet->getRowDimension(6)->setRowHeight(24);

                // Data rows 7-12
                $sheet->getStyle('A7:E12')->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A7:A12')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('C7:E12')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('D7:D12')->getNumberFormat()->setFormatCode('#,##0');
                for ($r = 7; $r <= 12; $r++) {
                    if ($r % 2 === 0) {
                        $sheet->getStyle("A{$r}:E{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
                    }
                    $sheet->getRowDimension($r)->setRowHeight(21);
                }

                // Total row 13
                $sheet->getStyle('A13:E13')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '1E3A8A']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '93C5FD']]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('C13:E13')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('D13')->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getRowDimension(13)->setRowHeight(23);

                // Sub-ringkasan rows 15-19
                $sheet->getRowDimension(14)->setRowHeight(12);
                $sheet->mergeCells('A15:E15');
                $sheet->getStyle('A15:E15')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '0F172A']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
                ]);
                $sheet->getRowDimension(15)->setRowHeight(22);

                $sheet->getStyle('A16:E16')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '334155']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '334155']]],
                ]);
                $sheet->getRowDimension(16)->setRowHeight(22);

                $sheet->getStyle('A17:E19')->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A17:A19')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('D17:E19')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('D17:D19')->getNumberFormat()->setFormatCode('#,##0');
                for ($r = 17; $r <= 19; $r++) {
                    $sheet->getRowDimension($r)->setRowHeight(21);
                }

                $sheet->freezePane('A7');
                $setup = $sheet->getPageSetup();
                $setup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $setup->setPaperSize(PageSetup::PAPERSIZE_A4);
                $setup->setFitToPage(true);
                $setup->setFitToWidth(1);
                $setup->setFitToHeight(1);
                $setup->setHorizontalCentered(true);
                $setup->setPrintArea('A1:E19');
            },
        ];
    }
}
