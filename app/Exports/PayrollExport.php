<?php

namespace App\Exports;

use App\Exports\Concerns\HasCorporateExcelStyle;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class PayrollExport implements FromArray, WithHeadings, WithEvents, WithTitle
{
    use HasCorporateExcelStyle;

    public function __construct(private Collection $rows)
    {
    }

    public function title(): string
    {
        return 'Rekap Payroll';
    }

    public function headings(): array
    {
        return [
            'Nama Karyawan',
            'Jabatan',
            'Periode',
            'Hadir (Hari)',
            'Alpha (Hari)',
            'Gaji Pokok & Lembur (Rp)',
            'Bonus (Rp)',
            'Pot. Alpha (Rp)',
            'Pot. Kasbon (Rp)',
            'Gaji Bersih (Rp)',
            'Status',
        ];
    }

    protected function excelNumericColumns(): array
    {
        return ['D', 'E'];
    }

    protected function excelCurrencyColumns(): array
    {
        return ['F', 'G', 'H', 'I', 'J'];
    }

    protected function excelCenterColumns(): array
    {
        return ['B', 'C', 'K'];
    }

    protected function excelHasSummaryRow(): bool
    {
        return $this->rows->isNotEmpty();
    }

    public function array(): array
    {
        $out = [];
        $sumNet = 0.0;
        $sumBonus = 0.0;
        $sumBasic = 0.0;

        foreach ($this->rows as $p) {
            $sumBasic += (float) $p->basic_salary;
            $sumBonus += (float) $p->allowance;
            $sumNet += (float) $p->net_salary;

            $out[] = [
                $p->user->name ?? '-',
                strtoupper((string) ($p->user->role ?? '-')),
                sprintf('%02d/%d', $p->month, $p->year),
                (int) $p->present_days,
                (int) $p->alpha_days,
                (float) $p->basic_salary,
                (float) $p->allowance,
                (float) $p->alpha_deduction,
                (float) $p->debt_deduction,
                (float) $p->net_salary,
                strtoupper((string) $p->status) === 'PAID' ? 'DIBAYAR' : 'BELUM BAYAR',
            ];
        }

        if (!empty($out)) {
            $out[] = [
                'TOTAL PAYROLL',
                '',
                '',
                '',
                '',
                $sumBasic,
                $sumBonus,
                '',
                '',
                $sumNet,
                '',
            ];
        }

        return $out;
    }
}
