<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        .header { border-bottom: 3px solid #14532d; padding-bottom: 8px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .grid th, .grid td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .grid th { background-color: #14532d; color: #fff; text-align: left; }
        .right { text-align: right; }
        .badge-paid { color: #15803d; font-weight: bold; border: 2px solid #15803d; padding: 4px 10px; display: inline-block; }
        .badge-unpaid { color: #b91c1c; font-weight: bold; border: 2px solid #b91c1c; padding: 4px 10px; display: inline-block; }
    </style>
</head>
<body>
    <div class="header">
        <table style="margin: 0;">
            <tr>
                <td>
                    <div style="font-size: 16px; font-weight: bold; color: #14532d;">PROGRAM STUDI ILMU TANAH — SOILLAB</div>
                    <div style="font-size: 10px; color: #475569;">Invoice Resmi Layanan Laboratorium Ilmu Tanah</div>
                </td>
                <td class="right">
                    <div style="font-size: 14px; font-weight: bold;">INVOICE</div>
                    <div>{{ $invoice->invoice_number }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table>
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <strong>Ditagihkan Kepada Mahasiswa:</strong><br>
                {{ $invoice->registration?->student_name }}<br>
                NIM: {{ $invoice->registration?->student_nim }} ({{ $invoice->registration?->prodi }} — {{ $invoice->registration?->university }})<br>
                Kode Registrasi: {{ $invoice->registration?->registration_code }}
            </td>
            <td style="width: 45%; vertical-align: top;" class="right">
                <strong>Tanggal Terbit:</strong> {{ $invoice->issued_at->format('d/m/Y') }}<br>
                <strong>Jatuh Tempo:</strong> {{ $invoice->due_date->format('d/m/Y') }}<br><br>
                <span class="{{ $invoice->status === 'paid' ? 'badge-paid' : 'badge-unpaid' }}">
                    {{ strtoupper($invoice->statusLabel()) }}
                </span>
            </td>
        </tr>
    </table>

    @if($invoice->registration && $invoice->registration->items->isNotEmpty())
    @if($invoice->registration && $invoice->registration->chemicalItems->isNotEmpty())
    <table class="grid">
        <thead>
            <tr>
                <th>Bahan Kimia</th>
                <th class="right">Qty</th>
                <th class="right">Harga/Satuan</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->registration->chemicalItems as $cItem)
                <tr>
                    <td>{{ $cItem->chemical?->name }} ({{ $cItem->chemical?->code }})</td>
                    <td class="right">{{ number_format((float)$cItem->quantity, 2, ',', '.') }} {{ $cItem->unit }}</td>
                    <td class="right">Rp {{ number_format((float)$cItem->unit_price, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float)$cItem->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <table class="grid">
        <thead>
            <tr>
                <th>Parameter Uji</th>
                <th>Kode Sampel</th>
                <th class="right">Qty</th>
                <th class="right">Tarif</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->registration->items as $item)
                <tr>
                    <td>{{ $item->parameter->name }}</td>
                    <td>{{ $item->sample_code }}</td>
                    <td class="right">{{ $item->sample_quantity }}</td>
                    <td class="right">Rp {{ number_format((float)$item->unit_price, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float)$item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if($invoice->registration && $invoice->registration->chemicalItems->isNotEmpty())
    <table class="grid">
        <thead>
            <tr>
                <th>Bahan Kimia</th>
                <th class="right">Qty</th>
                <th class="right">Harga/Satuan</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->registration->chemicalItems as $cItem)
                <tr>
                    <td>{{ $cItem->chemical?->name }} ({{ $cItem->chemical?->code }})</td>
                    <td class="right">{{ number_format((float)$cItem->quantity, 2, ',', '.') }} {{ $cItem->unit }}</td>
                    <td class="right">Rp {{ number_format((float)$cItem->unit_price, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float)$cItem->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <table class="grid">
        <tr>
            <td>Biaya Analisis Sampel</td>
            <td class="right" style="width: 30%;">Rp {{ number_format((float)$invoice->analysis_fee, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Biaya Bahan Kimia</td>
            <td class="right">Rp {{ number_format((float)$invoice->chemical_fee, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Biaya Pemakaian Peralatan</td>
            <td class="right">Rp {{ number_format((float)$invoice->equipment_fee, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Diskon / Subsidi Prodi</td>
            <td class="right">- Rp {{ number_format((float)$invoice->discount, 0, ',', '.') }}</td>
        </tr>
        <tr style="background: #f1f5f9; font-weight: bold; font-size: 13px;">
            <td>TOTAL TAGIHAN</td>
            <td class="right">Rp {{ number_format((float)$invoice->total_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Total Dibayar ({{ $invoice->payment_method ?? '-' }})</td>
            <td class="right">Rp {{ number_format((float)$invoice->paid_amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    <table style="margin-top: 24px;">
        <tr>
            <td style="width: 50%; text-align: center;">
                Diterbitkan oleh Prodi,<br><br><br><br>
                <strong>{{ $invoice->issuer?->name ?? 'Ketua Program Studi' }}</strong>
            </td>
            <td style="width: 50%; text-align: center;">
                Verifikasi Pembayaran Bendahara,<br><br><br><br>
                <strong>{{ $invoice->verifier?->name ?? 'Bendahara Program Studi' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
