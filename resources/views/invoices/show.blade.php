@extends('layouts.app')

@section('title', $invoice->invoice_number)
@section('header_title', 'Invoice Prodi: ' . $invoice->invoice_number)
@section('header_subtitle', 'Tagihan Layanan Laboratorium Ilmu Tanah untuk ' . $invoice->registration?->student_name)

@section('content')
@php $user = auth()->user(); @endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-left me-1"></i> Daftar Invoice</a>
    <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="btn btn-sm btn-danger">
        <i class="bi bi-file-earmark-pdf me-1"></i> Cetak Invoice PDF
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Rincian Tagihan Program Studi Ilmu Tanah</span>
                <span class="badge bg-{{ $invoice->statusBadgeClass() }} fs-6">{{ $invoice->statusLabel() }}</span>
            </div>
            <div class="card-body">
                <div class="row mb-3 small">
                    <div class="col-md-6">
                        <div class="text-muted">Ditagihkan Kepada:</div>
                        <div class="fw-bold fs-6">{{ $invoice->registration?->student_name }}</div>
                        <div>NIM: {{ $invoice->registration?->student_nim }} &middot; {{ $invoice->registration?->prodi }}</div>
                        <div class="text-success fw-semibold">{{ $invoice->registration?->university }}</div>
                        <div>Kode Lab: <a href="{{ route('registrations.show', $invoice->registration_id) }}" class="font-mono">{{ $invoice->registration?->registration_code }}</a></div>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <div>No. Invoice: <strong class="font-mono">{{ $invoice->invoice_number }}</strong></div>
                        <div>Tanggal Terbit: {{ $invoice->issued_at->format('d/m/Y') }}</div>
                        <div>Jatuh Tempo: {{ $invoice->due_date->format('d/m/Y') }}</div>
                        <div>Diterbitkan Oleh: {{ $invoice->issuer?->name }}</div>
                    </div>
                </div>

                @if($invoice->registration && $invoice->registration->items->isNotEmpty())
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm small">
                        <thead>
                            <tr>
                                <th>Parameter Analisis</th>
                                <th>Kode Sampel</th>
                                <th>Qty</th>
                                <th>Tarif</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoice->registration->items as $item)
                                <tr>
                                    <td>{{ $item->parameter->name }}</td>
                                    <td class="font-mono">{{ $item->sample_code }}</td>
                                    <td>{{ $item->sample_quantity }}</td>
                                    <td class="font-mono">Rp {{ number_format((float)$item->unit_price, 0, ',', '.') }}</td>
                                    <td class="text-end font-mono">Rp {{ number_format((float)$item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                @if($invoice->registration && $invoice->registration->chemicalItems->isNotEmpty())
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm small">
                        <thead>
                            <tr>
                                <th>Bahan Kimia Digunakan</th>
                                <th>Qty</th>
                                <th>Harga/Satuan</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoice->registration->chemicalItems as $cItem)
                                <tr>
                                    <td>{{ $cItem->chemical?->name }} ({{ $cItem->chemical?->code }})</td>
                                    <td>{{ number_format((float)$cItem->quantity, 2, ',', '.') }} {{ $cItem->unit }}</td>
                                    <td class="font-mono">Rp {{ number_format((float)$cItem->unit_price, 0, ',', '.') }}</td>
                                    <td class="text-end font-mono">Rp {{ number_format((float)$cItem->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                <table class="table table-borderless table-sm small mb-0">
                    <tr>
                        <td class="text-muted">Biaya Analisis Sampel</td>
                        <td class="text-end font-mono">Rp {{ number_format((float)$invoice->analysis_fee, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Biaya Bahan Kimia</td>
                        <td class="text-end font-mono">Rp {{ number_format((float)$invoice->chemical_fee, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Biaya Pemakaian Alat</td>
                        <td class="text-end font-mono">Rp {{ number_format((float)$invoice->equipment_fee, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Diskon / Subsidi Prodi</td>
                        <td class="text-end font-mono text-danger">- Rp {{ number_format((float)$invoice->discount, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="border-top fs-5 fw-bold">
                        <td>Total Tagihan</td>
                        <td class="text-end font-mono text-success">Rp {{ number_format((float)$invoice->total_amount, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-cash-coin text-success me-2"></i>Verifikasi Pembayaran Bendahara</div>
            <div class="card-body small">
                @if($invoice->status === 'paid')
                    <div class="alert alert-success">
                        <div class="fw-bold"><i class="bi bi-check-circle-fill me-1"></i> Pembayaran Lunas</div>
                        <div>Tanggal: {{ $invoice->paid_at?->format('d/m/Y H:i') }}</div>
                        <div>Metode: {{ $invoice->payment_method }}</div>
                        <div>Verifikator: {{ $invoice->verifier?->name }}</div>
                    </div>
                @elseif($user?->canApproveBendahara())
                    <form method="POST" action="{{ route('invoices.mark-paid', $invoice) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nominal Dibayar (Rp)</label>
                            <input type="number" name="paid_amount" class="form-control" value="{{ (float)$invoice->total_amount }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Metode Pembayaran</label>
                            <select name="payment_method" class="form-select" required>
                                <option value="Transfer Virtual Account Prodi">Transfer Virtual Account Prodi</option>
                                <option value="Tunai Bendahara Prodi">Tunai Bendahara Prodi</option>
                                <option value="QRIS / Bank Kampus">QRIS / Bank Kampus</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Catatan</label>
                            <input type="text" name="notes" class="form-control" value="{{ $invoice->notes }}">
                        </div>
                        <button type="submit" class="btn btn-success w-100 fw-bold">
                            <i class="bi bi-check2-all me-1"></i> Verifikasi Pembayaran Lunas
                        </button>
                    </form>
                @else
                    <div class="alert alert-warning mb-0">
                        Menunggu konfirmasi pembayaran oleh <strong>Bendahara Prodi</strong>.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
