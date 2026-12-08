<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.4; }
        .header { border-bottom: 3px solid #14532d; padding-bottom: 8px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .info-box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 8px 10px; margin-bottom: 12px; }
        .section-title { font-weight: bold; font-size: 10.5px; color: #14532d; margin: 8px 0 4px; text-transform: uppercase; }
        .grid th, .grid td { border: 1px solid #cbd5e1; padding: 5px 7px; }
        .grid th { background-color: #14532d; color: #fff; text-align: left; font-size: 9.5px; }
        .right { text-align: right; }
        .badge-paid { color: #15803d; font-weight: bold; border: 2px solid #15803d; padding: 3px 9px; display: inline-block; }
        .badge-unpaid { color: #b91c1c; font-weight: bold; border: 2px solid #b91c1c; padding: 3px 9px; display: inline-block; }
    </style>
</head>
<body>
    @php $reg = $invoice->registration; @endphp

    <div class="header">
        <table style="margin: 0;">
            <tr>
                <td>
                    <div style="font-size: 15px; font-weight: bold; color: #14532d;">LABORATORIUM ILMU TANAH — SOILLAB</div>
                    <div style="font-size: 10px; color: #475569;">Program Studi Ilmu Tanah &middot; Invoice Resmi Layanan Laboratorium</div>
                </td>
                <td class="right">
                    <div style="font-size: 14px; font-weight: bold;">INVOICE</div>
                    <div style="font-weight: bold;">{{ $invoice->invoice_number }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="info-box">
        <table style="margin: 0;">
            <tr>
                <td style="width: 58%; vertical-align: top;">
                    <strong>Ditagihkan Kepada Mahasiswa:</strong><br>
                    <strong>Nama:</strong> {{ $reg?->student_name }}<br>
                    <strong>NIM:</strong> {{ $reg?->student_nim }}<br>
                    <strong>Program Studi:</strong> {{ $reg?->prodi }}<br>
                    <strong>Universitas / Instansi:</strong> {{ $reg?->university }}<br>
                    <strong>Kode Registrasi Lab:</strong> {{ $reg?->registration_code }}
                </td>
                <td style="width: 42%; vertical-align: top;" class="right">
                    <strong>Tanggal Terbit:</strong> {{ $invoice->issued_at->format('d/m/Y') }}<br>
                    <strong>Jatuh Tempo:</strong> {{ $invoice->due_date->format('d/m/Y') }}<br>
                    <strong>Status Tagihan:</strong><br><br>
                    <span class="{{ $invoice->status === 'paid' ? 'badge-paid' : 'badge-unpaid' }}">
                        {{ strtoupper($invoice->statusLabel()) }}
                    </span>
                </td>
            </tr>
        </table>
    </div>

    @if($reg && $reg->items->isNotEmpty())
        <div class="section-title">1. Rincian Parameter Uji Analisis Sampel Tanah</div>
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
                @foreach($reg->items as $item)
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

    @if($reg && $reg->chemicalItems->isNotEmpty())
        <div class="section-title">2. Bahan Kimia Digunakan (Dari FORM Analisis)</div>
        <table class="grid">
            <thead>
                <tr>
                    <th>Nama &amp; Kode Bahan Kimia</th>
                    <th class="right">Qty</th>
                    <th class="right">Harga/Satuan</th>
                    <th class="right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reg->chemicalItems as $cItem)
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

    @if($reg && $reg->logbookExtraChemicals->isNotEmpty())
        <div class="section-title">3. Tambahan Bahan Kimia (Dari Entri Logbook Lab)</div>
        <table class="grid">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Bahan Kimia Tambahan</th>
                    <th class="right">Qty</th>
                    <th class="right">Harga/Satuan</th>
                    <th class="right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reg->logbookExtraChemicals as $ex)
                    <tr>
                        <td>{{ optional($ex->logbook?->log_date)->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $ex->chemical?->name }} ({{ $ex->chemical?->code }})</td>
                        <td class="right">{{ number_format((float)$ex->quantity, 2, ',', '.') }} {{ $ex->unit }}</td>
                        <td class="right">Rp {{ number_format((float)$ex->unit_price, 0, ',', '.') }}</td>
                        <td class="right">Rp {{ number_format((float)$ex->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($reg && $reg->fines->isNotEmpty())
        <div class="section-title" style="color: #b91c1c;">4. Denda Kerusakan Peralatan Laboratorium</div>
        <table class="grid">
            <thead>
                <tr>
                    <th>Kode Denda</th>
                    <th>Nama Alat &amp; Tingkat Kerusakan</th>
                    <th>Keterangan</th>
                    <th class="right">Nominal Denda</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reg->fines as $fine)
                    <tr>
                        <td>{{ $fine->fine_code }}</td>
                        <td>{{ $fine->equipment_name }} ({{ $fine->damageLabel() }})</td>
                        <td>{{ $fine->description }}</td>
                        <td class="right">Rp {{ number_format((float)$fine->amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-title">Ringkasan Total Biaya</div>
    <table class="grid">
        <tr>
            <td>Biaya Analisis Sampel Tanah</td>
            <td class="right" style="width: 30%;">Rp {{ number_format((float)$invoice->analysis_fee, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Biaya Bahan Kimia (FORM Analisis)</td>
            <td class="right">Rp {{ number_format((float)$invoice->chemical_fee, 0, ',', '.') }}</td>
        </tr>
        @if((float)$invoice->extra_chemical_fee > 0)
        <tr>
            <td>Tambahan Bahan Kimia (Logbook Lab)</td>
            <td class="right">Rp {{ number_format((float)$invoice->extra_chemical_fee, 0, ',', '.') }}</td>
        </tr>
        @endif
        <tr>
            <td>Biaya Pemakaian Peralatan</td>
            <td class="right">Rp {{ number_format((float)$invoice->equipment_fee, 0, ',', '.') }}</td>
        </tr>
        @if((float)$invoice->fine_fee > 0)
        <tr>
            <td>Denda Kerusakan Alat Lab</td>
            <td class="right">Rp {{ number_format((float)$invoice->fine_fee, 0, ',', '.') }}</td>
        </tr>
        @endif
        <tr>
            <td>Diskon / Subsidi Prodi</td>
            <td class="right">- Rp {{ number_format((float)$invoice->discount, 0, ',', '.') }}</td>
        </tr>
        <tr style="background: #f1f5f9; font-weight: bold; font-size: 12px;">
            <td>TOTAL TAGIHAN KESELURUHAN</td>
            <td class="right">Rp {{ number_format((float)$invoice->total_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Total Dibayar ({{ $invoice->payment_method ?? '-' }})</td>
            <td class="right">Rp {{ number_format((float)$invoice->paid_amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    <!-- Tanda Tangan Lengkap: Mahasiswa + Prodi + Bendahara -->
    <table style="margin-top: 22px;">
        <tr>
            <td style="width: 33.33%; text-align: center; vertical-align: top;">
                Mahasiswa Yang Bersangkutan,<br><br><br><br>
                <strong><u>{{ $reg?->student_name }}</u></strong><br>
                <span style="font-size: 9.5px;">NIM: {{ $reg?->student_nim }}</span>
            </td>
            <td style="width: 33.33%; text-align: center; vertical-align: top;">
                Diterbitkan oleh Prodi,<br><br><br><br>
                <strong><u>{{ $invoice->issuer?->name ?? 'Ketua Program Studi' }}</u></strong><br>
                <span style="font-size: 9.5px;">Program Studi {{ $reg?->prodi ?? 'Ilmu Tanah' }}</span>
            </td>
            <td style="width: 33.33%; text-align: center; vertical-align: top;">
                Verifikasi Bendahara Prodi,<br><br><br><br>
                <strong><u>{{ $invoice->verifier?->name ?? 'Bendahara Program Studi' }}</u></strong><br>
                <span style="font-size: 9.5px;">{{ now('Asia/Jakarta')->format('d/m/Y') }}</span>
            </td>
        </tr>
    </table>
</body>
</html>
