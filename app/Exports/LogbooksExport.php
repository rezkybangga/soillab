<?php

namespace App\Exports;

use App\Models\LabLogbook;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LogbooksExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function collection(): Collection
    {
        return LabLogbook::with(['registration', 'user', 'chemical', 'verifier'])
            ->orderByDesc('log_date')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'Kode Registrasi',
            'Mahasiswa',
            'Jam Masuk',
            'Jam Keluar',
            'Aktivitas di Lab',
            'Peralatan Digunakan',
            'Bahan Kimia',
            'Qty Bahan Dipakai',
            'Kondisi Lab',
            'Verifikasi PLP',
        ];
    }

    public function map($row): array
    {
        return [
            optional($row->log_date)->format('d/m/Y'),
            $row->registration?->registration_code ?? '-',
            $row->user?->name ?? '-',
            $row->check_in_time,
            $row->check_out_time ?? '-',
            $row->activity,
            $row->equipment_used ?? '-',
            $row->chemical ? ($row->chemical->name . ' (' . $row->chemical->unit . ')') : ($row->chemicals_used ?? '-'),
            $row->chemical_qty_used ?? 0,
            $row->lab_condition,
            $row->verifier?->name ?? 'Belum Diverifikasi',
        ];
    }
}
