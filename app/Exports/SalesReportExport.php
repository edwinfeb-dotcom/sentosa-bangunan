<?php

namespace App\Exports;

use App\Exports\Concerns\HasCorporateExcelStyle;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class SalesReportExport implements FromArray, WithHeadings, WithEvents, WithTitle
{
    use HasCorporateExcelStyle;

    public function __construct(
        private Collection $byProduct,
        private array $summary,
        private bool $hideFinancialProfit = false
    ) {
    }

    public function title(): string
    {
        return 'Laporan Penjualan';
    }

    public function headings(): array
    {
        if ($this->hideFinancialProfit) {
            return [
                'Nama Produk',
                'Kategori',
                'Satuan',
                'Qty Terjual',
                'Omzet (Rp)',
            ];
        }

        return [
            'Nama Produk',
            'Kategori',
            'Satuan',
            'Qty Terjual',
            'Omzet (Rp)',
            'HPP Modal (Rp)',
            'Laba Kotor (Rp)',
            'Margin (%)',
        ];
    }

    protected function excelNumericColumns(): array
    {
        return ['D'];
    }

    protected function excelCurrencyColumns(): array
    {
        return $this->hideFinancialProfit ? ['E'] : ['E', 'F', 'G'];
    }

    protected function excelPercentColumns(): array
    {
        return $this->hideFinancialProfit ? [] : ['H'];
    }

    protected function excelCenterColumns(): array
    {
        return ['C'];
    }

    protected function excelHasSummaryRow(): bool
    {
        return $this->byProduct->isNotEmpty();
    }

    public function array(): array
    {
        $rows = [];
        foreach ($this->byProduct as $r) {
            if ($this->hideFinancialProfit) {
                $rows[] = [
                    $r['product_name'],
                    $r['category_name'],
                    $r['unit'],
                    (float) $r['qty'],
                    (float) $r['omzet'],
                ];
            } else {
                $rows[] = [
                    $r['product_name'],
                    $r['category_name'],
                    $r['unit'],
                    (float) $r['qty'],
                    (float) $r['omzet'],
                    (float) $r['hpp'],
                    (float) $r['profit'],
                    (float) $r['margin_pct'],
                ];
            }
        }

        if (!empty($rows)) {
            $omzet = (float) ($this->summary['total_omzet'] ?? 0);
            if ($this->hideFinancialProfit) {
                $rows[] = [
                    'TOTAL PENJUALAN',
                    '',
                    '',
                    (float) ($this->summary['total_qty'] ?? 0),
                    $omzet,
                ];
            } else {
                $profit = (float) ($this->summary['total_profit'] ?? 0);
                $margin = $omzet > 0 ? round(($profit / $omzet) * 100, 1) : 0;

                $rows[] = [
                    'TOTAL PENJUALAN',
                    '',
                    '',
                    (float) ($this->summary['total_qty'] ?? 0),
                    $omzet,
                    (float) ($this->summary['total_hpp'] ?? 0),
                    $profit,
                    $margin,
                ];
            }
        }

        return $rows;
    }
}
