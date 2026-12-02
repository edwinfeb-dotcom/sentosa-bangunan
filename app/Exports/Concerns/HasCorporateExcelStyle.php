<?php

namespace App\Exports\Concerns;

use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

trait HasCorporateExcelStyle
{
    protected function excelHeaderRow(): int
    {
        return 1;
    }

    /** @return list<string> */
    protected function excelCurrencyColumns(): array
    {
        return [];
    }

    /** @return list<string> */
    protected function excelNumericColumns(): array
    {
        return [];
    }

    /** @return list<string> */
    protected function excelPercentColumns(): array
    {
        return [];
    }

    /** @return list<string> */
    protected function excelCenterColumns(): array
    {
        return [];
    }

    protected function excelHasSummaryRow(): bool
    {
        return false;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $highestRow = max(1, $sheet->getHighestRow());
                $highestCol = $sheet->getHighestColumn();
                $headerRow = $this->excelHeaderRow();
                $hasSummary = $this->excelHasSummaryRow() && $highestRow > $headerRow + 1;

                // Header utama (dan baris petunjuk di atasnya bila headerRow > 1)
                if ($headerRow > 1) {
                    $sheet->getStyle("A1:{$highestCol}1")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => '78350F']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEF3C7']],
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_CENTER,
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'wrapText' => true,
                        ],
                    ]);
                    $sheet->getRowDimension(1)->setRowHeight(26);
                }

                $sheet->getStyle("A{$headerRow}:{$highestCol}{$headerRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '18181B']],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'wrapText' => true,
                    ],
                ]);
                $sheet->getRowDimension($headerRow)->setRowHeight(26);

                // Border seluruh tabel
                $sheet->getStyle("A1:{$highestCol}{$highestRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'D4D4D8'],
                        ],
                    ],
                ]);

                // Isi data: zebra stripe & vertical alignment
                $dataStart = $headerRow + 1;
                $dataEnd = $hasSummary ? $highestRow - 1 : $highestRow;
                for ($r = $dataStart; $r <= $dataEnd; $r++) {
                    if (($r - $dataStart) % 2 === 1) {
                        $sheet->getStyle("A{$r}:{$highestCol}{$r}")->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FAF9F6']],
                        ]);
                    }
                    $sheet->getStyle("A{$r}:{$highestCol}{$r}")
                        ->getAlignment()
                        ->setVertical(Alignment::VERTICAL_CENTER)
                        ->setWrapText(true);
                }

                // Format angka & perataan per kolom
                if ($highestRow >= $dataStart) {
                    foreach ($this->excelCurrencyColumns() as $col) {
                        $sheet->getStyle("{$col}{$dataStart}:{$col}{$highestRow}")
                            ->getNumberFormat()->setFormatCode('#,##0');
                        $sheet->getStyle("{$col}{$dataStart}:{$col}{$highestRow}")
                            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    }
                    foreach ($this->excelNumericColumns() as $col) {
                        $sheet->getStyle("{$col}{$dataStart}:{$col}{$highestRow}")
                            ->getNumberFormat()->setFormatCode('#,##0');
                        $sheet->getStyle("{$col}{$dataStart}:{$col}{$highestRow}")
                            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                    foreach ($this->excelPercentColumns() as $col) {
                        $sheet->getStyle("{$col}{$dataStart}:{$col}{$highestRow}")
                            ->getNumberFormat()->setFormatCode('0.0"%"');
                        $sheet->getStyle("{$col}{$dataStart}:{$col}{$highestRow}")
                            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    }
                    foreach ($this->excelCenterColumns() as $col) {
                        $sheet->getStyle("{$col}{$dataStart}:{$col}{$highestRow}")
                            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                }

                // Baris ringkasan total di paling bawah
                if ($hasSummary) {
                    $sheet->getStyle("A{$highestRow}:{$highestCol}{$highestRow}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '18181B']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F4F4F5']],
                        'borders' => [
                            'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '18181B']],
                        ],
                    ]);
                    $sheet->getRowDimension($highestRow)->setRowHeight(24);
                }

                // Auto-fit lebar kolom dengan batas aman agar kolom catatan tidak terlalu lebar
                $highestColIndex = Coordinate::columnIndexFromString($highestCol);
                for ($c = 1; $c <= $highestColIndex; $c++) {
                    $colLetter = Coordinate::stringFromColumnIndex($c);
                    $dim = $sheet->getColumnDimension($colLetter);
                    $dim->setAutoSize(false);

                    $maxLen = 10;
                    for ($r = 1; $r <= min($highestRow, 200); $r++) {
                        $val = (string) ($sheet->getCell("{$colLetter}{$r}")->getValue() ?? '');
                        $len = mb_strlen($val);
                        if ($len > $maxLen) {
                            $maxLen = $len;
                        }
                    }
                    $width = min(max($maxLen + 4, 11), 42);
                    $dim->setWidth($width);
                }

                $sheet->freezePane('A' . ($headerRow + 1));
                if ($highestRow >= $headerRow) {
                    $sheet->setAutoFilter("A{$headerRow}:{$highestCol}" . ($hasSummary ? $highestRow - 1 : $highestRow));
                }

                // Pengaturan cetak rapi 1 halaman melebar (Landscape)
                $pageSetup = $sheet->getPageSetup();
                $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
                $pageSetup->setFitToWidth(1);
                $pageSetup->setFitToHeight(0);
            },
        ];
    }
}
