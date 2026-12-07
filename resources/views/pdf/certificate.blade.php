<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sertifikat Hasil Uji - {{ $registration->registration_code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.45; }
        .header { border-bottom: 3px double #14532d; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 16px; font-weight: bold; color: #14532d; text-align: center; margin: 12px 0 4px; text-transform: uppercase; }
        .subtitle { text-align: center; font-size: 11px; color: #475569; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .info td { padding: 3px 6px; vertical-align: top; }
        .grid th, .grid td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        .grid th { background-color: #14532d; color: #ffffff; font-size: 10px; }
        .summary { background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px; margin-bottom: 20px; }
        .sign-table td { width: 50%; text-align: center; vertical-align: top; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div style="font-size: 15px; font-weight: bold; color: #14532d;">LABORATORIUM ILMU TANAH — SOILLAB</div>
        <div style="font-size: 10px; color: #475569;">Program Studi Ilmu Tanah &middot; Layanan Analisis Tanah, Tanaman &amp; Lingkungan</div>
    </div>

    <div class="title">Laporan &amp; Sertifikat Hasil Uji Sampel Tanah</div>
    <div class="subtitle">Nomor: {{ $registration->certificate_number ?? ('DRAFT/' . $registration->registration_code) }}</div>

    <table class="info">
        <tr>
            <td style="width: 24%;"><strong>Kode Registrasi</strong></td>
            <td style="width: 26%;">: {{ $registration->registration_code }}</td>
            <td style="width: 22%;"><strong>Jenis Sampel</strong></td>
            <td style="width: 28%;">: {{ $registration->sample_type }} ({{ $registration->sample_count }})</td>
        </tr>
        <tr>
            <td><strong>Nama Mahasiswa</strong></td>
            <td>: {{ $registration->student_name }}</td>
            <td><strong>Asal Sampel</strong></td>
            <td>: {{ $registration->sample_origin }}</td>
        </tr>
        <tr>
            <td><strong>NIM / Prodi</strong></td>
            <td>: {{ $registration->student_nim }} / {{ $registration->prodi }} ({{ $registration->university }})</td>
            <td><strong>Pembimbing</strong></td>
            <td>: {{ $registration->supervisor_name }}</td>
        </tr>
        <tr>
            <td><strong>Judul Penelitian</strong></td>
            <td colspan="3">: {{ $registration->research_title }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th>No</th>
                <th>Parameter Analisis</th>
                <th>Metode Uji</th>
                <th>Kode Sampel</th>
                <th>Hasil Uji</th>
                <th>Satuan</th>
                <th>Keterangan / Kriteria</th>
            </tr>
        </thead>
        <tbody>
            @foreach($registration->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->parameter->name }}</td>
                    <td>{{ $item->parameter->method }}</td>
                    <td>{{ $item->sample_code }}</td>
                    <td><strong>{{ $item->result_value ?? '-' }}</strong></td>
                    <td>{{ $item->parameter->unit }}</td>
                    <td>{{ $item->result_interpretation ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($registration->analysis_summary)
        <div class="summary">
            <strong>Kesimpulan / Rekomendasi Lab:</strong><br>
            {{ $registration->analysis_summary }}
        </div>
    @endif

    <table class="sign-table">
        <tr>
            <td>
                Mengetahui,<br>Ketua Program Studi Ilmu Tanah
                <br><br><br><br>
                <strong>{{ $registration->kpsApprover?->name ?? '_________________________' }}</strong>
            </td>
            <td>
                Ditetapkan pada {{ now('Asia/Jakarta')->format('d/m/Y') }}<br>PLP / Kepala Laboratorium Ilmu Tanah
                <br><br><br><br>
                <strong>{{ $registration->plpApprover?->name ?? '_________________________' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
