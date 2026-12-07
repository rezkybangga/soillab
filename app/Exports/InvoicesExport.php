<?php

namespace App\Exports;

use App\Models\Invoice;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class InvoicesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function collection(): Collection
    {
        return Invoice::with(['registration', 'issuer', 'verifier'])->latest('issued_at')->get();
    }

    public function headings(): array
    {
        return [
            'No. Invoice',
            'Kode Registrasi',
            'Mahasiswa',
            'NIM',
            'Tanggal Terbit',
            'Jatuh Tempo',
            'Biaya Analisis (Rp)',
            'Biaya Bahan (Rp)',
            'Biaya Alat (Rp)',
            'Diskon (Rp)',
            'Total Tagihan (Rp)',
            'Dibayar (Rp)',
            'Status Pembayaran',
            'Metode Pembayaran',
            'Verifikator Bendahara',
        ];
    }

    public function map($row): array
    {
        return [
            $row->invoice_number,
            $row->registration?->registration_code ?? '-',
            $row->registration?->student_name ?? '-',
            $row->registration?->student_nim ?? '-',
            optional($row->issued_at)->format('d/m/Y'),
            optional($row->due_date)->format('d/m/Y'),
            (float) $row->analysis_fee,
            (float) $row->chemical_fee,
            (float) $row->equipment_fee,
            (float) $row->discount,
            (float) $row->total_amount,
            (float) $row->paid_amount,
            $row->statusLabel(),
            $row->payment_method ?? '-',
            $row->verifier?->name ?? '-',
        ];
    }
}
