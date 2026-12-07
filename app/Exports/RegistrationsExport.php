<?php

namespace App\Exports;

use App\Models\LabRegistration;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RegistrationsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function collection(): Collection
    {
        return LabRegistration::with(['plpApprover', 'kpsApprover', 'invoice'])->latest()->get();
    }

    public function headings(): array
    {
        return [
            'Kode Registrasi',
            'Nama Mahasiswa',
            'NIM',
            'Universitas / Instansi',
            'Program Studi',
            'Judul Penelitian',
            'Pembimbing',
            'Jenis Sampel',
            'Jumlah Sampel',
            'Tanggal Mulai',
            'Tanggal Selesai',
            'Status Alur',
            'Disetujui PLP/Ka.Lab',
            'Disetujui KPS',
            'No. Sertifikat',
            'Total Tagihan (Rp)',
            'Status Invoice',
        ];
    }

    public function map($row): array
    {
        return [
            $row->registration_code,
            $row->student_name,
            $row->student_nim,
            $row->university,
            $row->prodi,
            $row->research_title,
            $row->supervisor_name,
            $row->sample_type,
            $row->sample_count,
            optional($row->planned_start_date)->format('d/m/Y'),
            optional($row->planned_end_date)->format('d/m/Y'),
            $row->statusLabel(),
            $row->plpApprover?->name ?? '-',
            $row->kpsApprover?->name ?? '-',
            $row->certificate_number ?? '-',
            $row->invoice ? (float) $row->invoice->total_amount : 0,
            $row->invoice?->statusLabel() ?? 'Belum Terbit',
        ];
    }
}
