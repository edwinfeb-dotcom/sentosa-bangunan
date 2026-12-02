<?php

namespace App\Exports;

use App\Exports\Concerns\HasCorporateExcelStyle;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class StockMutationsExport implements FromArray, WithHeadings, WithEvents, WithTitle
{
    use HasCorporateExcelStyle;

    public function __construct(private Collection $rows)
    {
    }

    public function title(): string
    {
        return 'Kartu Stok';
    }

    public function headings(): array
    {
        return [
            'Waktu',
            'Nama Produk',
            'Kategori',
            'Tipe',
            'Qty Mutasi',
            'Stok Sebelum',
            'Stok Sesudah',
            'Keterangan',
            'Petugas',
        ];
    }

    protected function excelNumericColumns(): array
    {
        return ['E', 'F', 'G'];
    }

    protected function excelCenterColumns(): array
    {
        return ['A', 'D'];
    }

    public function array(): array
    {
        return $this->rows->map(function ($r) {
            return [
                $r->created_at?->format('d/m/Y H:i') ?? '-',
                $r->product->name ?? '-',
                $r->product->category->name ?? 'Umum',
                $r->type === 'in' ? 'MASUK' : 'KELUAR',
                (int) $r->qty,
                (int) $r->stock_before,
                (int) $r->stock_after,
                $r->description ?: '-',
                $r->user->name ?? '-',
            ];
        })->all();
    }
}
