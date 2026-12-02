<?php

namespace App\Exports;

use App\Exports\Concerns\HasCorporateExcelStyle;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class CashLedgerExport implements FromArray, WithHeadings, WithEvents, WithTitle
{
    use HasCorporateExcelStyle;

    public function __construct(private Collection $rows)
    {
    }

    public function title(): string
    {
        return 'Buku Kas';
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'Keterangan',
            'Kategori',
            'Dompet / Rekening',
            'Tipe',
            'Nominal (Rp)',
            'Petugas',
        ];
    }

    protected function excelCurrencyColumns(): array
    {
        return ['F'];
    }

    protected function excelCenterColumns(): array
    {
        return ['A', 'E'];
    }

    protected function excelHasSummaryRow(): bool
    {
        return $this->rows->isNotEmpty();
    }

    public function array(): array
    {
        $out = [];
        $totalIn = 0.0;
        $totalOut = 0.0;

        foreach ($this->rows as $r) {
            $amt = (float) $r->amount;
            if ($r->type === 'in') {
                $totalIn += $amt;
            } else {
                $totalOut += $amt;
            }

            $out[] = [
                $r->date ? \Carbon\Carbon::parse($r->date)->format('d/m/Y') : '-',
                $r->description ?: '-',
                ucfirst(str_replace('_', ' ', (string) $r->category)),
                $r->wallet->name ?? 'Umum',
                $r->type === 'in' ? 'MASUK' : 'KELUAR',
                $amt,
                $r->user->name ?? '-',
            ];
        }

        if (!empty($out)) {
            $out[] = [
                'TOTAL',
                'Masuk: Rp ' . number_format($totalIn, 0, ',', '.') . ' | Keluar: Rp ' . number_format($totalOut, 0, ',', '.'),
                '',
                '',
                'NETTO',
                $totalIn - $totalOut,
                '',
            ];
        }

        return $out;
    }
}
