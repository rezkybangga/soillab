<?php

namespace App\Exports;

use App\Models\EquipmentReport;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class EquipmentReportsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function collection(): Collection
    {
        return EquipmentReport::with(['registration', 'submitter', 'verifier'])->latest('submitted_at')->get();
    }

    public function headings(): array
    {
        return [
            'Tanggal Lapor',
            'Kode Registrasi',
            'Mahasiswa',
            'Nama Alat',
            'Kode Alat',
            'Jumlah',
            'Kondisi Awal',
            'Kondisi Akhir',
            'Catatan Kondisi',
            'Status Verifikasi',
            'Diverifikasi Oleh',
        ];
    }

    public function map($row): array
    {
        return [
            optional($row->submitted_at)->format('d/m/Y H:i'),
            $row->registration?->registration_code ?? '-',
            $row->registration?->student_name ?? '-',
            $row->equipment_name,
            $row->equipment_code ?? '-',
            $row->quantity,
            $row->conditionLabel($row->condition_before),
            $row->conditionLabel($row->condition_after),
            $row->condition_notes ?? '-',
            $row->verificationLabel(),
            $row->verifier?->name ?? '-',
        ];
    }
}
