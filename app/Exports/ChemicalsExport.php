<?php

namespace App\Exports;

use App\Models\Chemical;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ChemicalsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function collection(): Collection
    {
        return Chemical::orderBy('code')->get();
    }

    public function headings(): array
    {
        return [
            'Kode Bahan',
            'Nama Bahan Kimia',
            'Rumus Kimia',
            'Kategori',
            'Stok Saat Ini',
            'Stok Minimum',
            'Satuan',
            'Harga Satuan (Rp)',
            'Nilai Total (Rp)',
            'Status Stok',
            'Lokasi Penyimpanan',
            'Tanggal Kadaluarsa',
            'Supplier',
        ];
    }

    public function map($row): array
    {
        return [
            $row->code,
            $row->name,
            $row->formula ?? '-',
            $row->category,
            (float) $row->stock_qty,
            (float) $row->min_stock,
            $row->unit,
            (float) $row->unit_price,
            $row->totalValue(),
            $row->isLowStock() ? 'STOK MENIPIS' : 'Aman',
            $row->storage_location ?? '-',
            optional($row->expired_at)->format('d/m/Y') ?? '-',
            $row->supplier ?? '-',
        ];
    }
}
