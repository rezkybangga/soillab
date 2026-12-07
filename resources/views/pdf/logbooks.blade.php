<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Logbook Lab Tanah</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        .header { border-bottom: 2px solid #14532d; padding-bottom: 6px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background-color: #14532d; color: #fff; }
    </style>
</head>
<body>
    <div class="header">
        <strong style="font-size: 14px; color: #14532d;">REKAP LOGBOOK LABORATORIUM ILMU TANAH — SOILLAB</strong><br>
        <small>Dicetak pada {{ now('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</small>
    </div>

    <table>
        <thead>
            <tr>
                <th>Tanggal &amp; Jam</th>
                <th>Kode Lab</th>
                <th>Mahasiswa</th>
                <th>Aktivitas di Lab</th>
                <th>Alat &amp; Bahan Kimia</th>
                <th>Kondisi Lab</th>
                <th>Verifikasi PLP</th>
            </tr>
        </thead>
        <tbody>
            @foreach($logbooks as $log)
                <tr>
                    <td>{{ $log->log_date->format('d/m/Y') }}<br>{{ $log->check_in_time }} - {{ $log->check_out_time ?? '-' }}</td>
                    <td>{{ $log->registration?->registration_code }}</td>
                    <td>{{ $log->user?->name }}</td>
                    <td>{{ $log->activity }}</td>
                    <td>
                        {{ $log->equipment_used ?? '-' }}
                        @if($log->chemical)
                            <br>{{ $log->chemical->name }} ({{ $log->chemical_qty_used }} {{ $log->chemical->unit }})
                        @endif
                    </td>
                    <td>{{ $log->lab_condition }}</td>
                    <td>{{ $log->verifier?->name ?? 'Menunggu' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
