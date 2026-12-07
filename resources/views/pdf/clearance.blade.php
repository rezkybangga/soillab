<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Form Bebas Tanggungan - {{ $clearance->clearance_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.45; }
        .header { border-bottom: 3px double #14532d; padding-bottom: 8px; margin-bottom: 16px; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .info td { padding: 4px 6px; vertical-align: top; }
        .paraf-table th, .paraf-table td { border: 1px solid #334155; padding: 8px; text-align: center; vertical-align: top; width: 33.33%; }
        .paraf-table th { background-color: #14532d; color: #fff; font-size: 10px; }
        .stamp { border: 1.5px solid #15803d; color: #15803d; padding: 4px 6px; font-weight: bold; font-size: 10px; display: inline-block; margin: 8px 0; }
    </style>
</head>
<body>
    <div class="header">
        <div style="font-size: 15px; font-weight: bold; color: #14532d;">LABORATORIUM ILMU TANAH — SOILLAB</div>
        <div style="font-size: 10px; color: #475569;">Program Studi Ilmu Tanah</div>
    </div>

    <div style="text-align: center; font-size: 14px; font-weight: bold; text-decoration: underline; margin-bottom: 4px;">
        SURAT KETERANGAN BEBAS TANGGUNGAN LABORATORIUM
    </div>
    <div style="text-align: center; margin-bottom: 16px;">Nomor: {{ $clearance->clearance_number }}</div>

    <p>Yang bertanda tangan di bawah ini menyatakan bahwa mahasiswa berikut telah menyelesaikan seluruh kegiatan penelitian, menyerahkan laporan kondisi alat lengkap, serta melunasi seluruh kewajiban administrasi laboratorium:</p>

    <table class="info">
        <tr>
            <td style="width: 28%;"><strong>Nama Mahasiswa</strong></td>
            <td>: {{ $clearance->registration?->student_name }}</td>
        </tr>
        <tr>
            <td><strong>NIM / Program Studi</strong></td>
            <td>: {{ $clearance->registration?->student_nim }} / {{ $clearance->registration?->prodi }} ({{ $clearance->registration?->university }})</td>
        </tr>
        <tr>
            <td><strong>Kode Registrasi Lab</strong></td>
            <td>: {{ $clearance->registration?->registration_code }}</td>
        </tr>
        <tr>
            <td><strong>Judul Penelitian</strong></td>
            <td>: {{ $clearance->registration?->research_title }}</td>
        </tr>
        <tr>
            <td><strong>Status Invoice Prodi</strong></td>
            <td>: {{ $clearance->registration?->invoice?->statusLabel() ?? '-' }} ({{ $clearance->registration?->invoice?->invoice_number ?? '-' }})</td>
        </tr>
    </table>

    <table class="paraf-table" style="margin-top: 18px;">
        <thead>
            <tr>
                <th>PARAF 1: PLP LAB TANAH</th>
                <th>PARAF 2: BENDAHARA PRODI</th>
                <th>PARAF 3: KETUA PROGRAM STUDI (KPS)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    @if($clearance->plp_signed_at)
                        <div class="stamp">PARAF SAH<br>{{ $clearance->plp_paraf_code }}</div><br>
                        <small>{{ $clearance->plp_signed_at->format('d/m/Y H:i') }} WIB</small><br><br>
                        <strong>{{ $clearance->plpSigner?->name }}</strong>
                    @else
                        <br><br><br><br>
                        <em>(Belum Diparaf)</em>
                    @endif
                </td>
                <td>
                    @if($clearance->bendahara_signed_at)
                        <div class="stamp">PARAF SAH<br>{{ $clearance->bendahara_paraf_code }}</div><br>
                        <small>{{ $clearance->bendahara_signed_at->format('d/m/Y H:i') }} WIB</small><br><br>
                        <strong>{{ $clearance->bendaharaSigner?->name }}</strong>
                    @else
                        <br><br><br><br>
                        <em>(Belum Diparaf)</em>
                    @endif
                </td>
                <td>
                    @if($clearance->kps_signed_at)
                        <div class="stamp">PARAF SAH<br>{{ $clearance->kps_paraf_code }}</div><br>
                        <small>{{ $clearance->kps_signed_at->format('d/m/Y H:i') }} WIB</small><br><br>
                        <strong>{{ $clearance->kpsSigner?->name }}</strong>
                    @else
                        <br><br><br><br>
                        <em>(Belum Diparaf)</em>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <p style="font-size: 9px; color: #64748b; margin-top: 16px;">
        Dicetak dari Sistem SoilLab pada {{ now('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB.
    </p>
</body>
</html>
