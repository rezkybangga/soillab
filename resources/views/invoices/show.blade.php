@extends('layouts.app')

@section('title', $invoice->invoice_number)
@section('header_title', 'Invoice Prodi: ' . $invoice->invoice_number)
@section('header_subtitle', 'Tagihan Layanan Laboratorium Ilmu Tanah untuk ' . $invoice->registration?->student_name)

@section('content')
@php
    $user = auth()->user();
    $reg = $invoice->registration;
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-left me-1"></i> Daftar Invoice</a>
    <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="btn btn-sm btn-danger">
        <i class="bi bi-file-earmark-pdf me-1"></i> Cetak Invoice Lengkap (PDF)
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center bg-success text-white">
                <span><i class="bi bi-receipt-cutoff me-2"></i>INVOICE RESMI — PROGRAM STUDI ILMU TANAH</span>
                <span class="badge bg-{{ $invoice->statusBadgeClass() }} fs-6">{{ $invoice->statusLabel() }}</span>
            </div>
            <div class="card-body">
                <!-- Identitas Mahasiswa Lengkap -->
                <div class="row mb-4 small p-3 rounded-3 bg-light border mx-0">
                    <div class="col-md-6">
                        <div class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem;">Ditagihkan Kepada Mahasiswa</div>
                        <div class="fw-bold fs-6 mt-1">{{ $reg?->student_name }}</div>
                        <div><strong>NIM:</strong> {{ $reg?->student_nim }}</div>
                        <div><strong>Program Studi:</strong> {{ $reg?->prodi }}</div>
                        <div class="text-success fw-semibold"><strong>Universitas / Instansi:</strong> {{ $reg?->university }}</div>
                        <div class="mt-1"><strong>Kode Lab:</strong> <a href="{{ route('registrations.show', $invoice->lab_registration_id) }}" class="font-mono">{{ $reg?->registration_code }}</a></div>
                    </div>
                    <div class="col-md-6 text-md-end mt-2 mt-md-0">
                        <div>No. Invoice: <strong class="font-mono">{{ $invoice->invoice_number }}</strong></div>
                        <div>Tanggal Terbit: {{ $invoice->issued_at->format('d/m/Y') }}</div>
                        <div>Jatuh Tempo: {{ $invoice->due_date->format('d/m/Y') }}</div>
                        <div>Diterbitkan Oleh: {{ $invoice->issuer?->name }}</div>
                        @if($reg?->research_title)
                            <div class="text-muted mt-1 fst-italic">"{{ mb_strimwidth($reg->research_title, 0, 90, '...') }}"</div>
                        @endif
                    </div>
                </div>

                <!-- 1. Parameter Uji Analisis Tanah -->
                @if($reg && $reg->items->isNotEmpty())
                <div class="fw-bold small text-success mb-1"><i class="bi bi-ui-checks me-1"></i>1. Parameter Uji Analisis Sampel Tanah</div>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm small mb-0">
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
                            @foreach($reg->items as $item)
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

                <!-- 2. Bahan Kimia Digunakan (Dari FORM Analisis) -->
                @if($reg && $reg->chemicalItems->isNotEmpty())
                <div class="fw-bold small text-primary mb-1"><i class="bi bi-eyedropper me-1"></i>2. Bahan Kimia Digunakan (FORM Analisis)</div>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm small mb-0">
                        <thead>
                            <tr>
                                <th>Bahan Kimia</th>
                                <th>Qty</th>
                                <th>Harga/Satuan</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reg->chemicalItems as $cItem)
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

                <!-- 3. Tambahan Bahan Kimia (Dari Logbook +) -->
                @if($reg && $reg->logbookExtraChemicals->isNotEmpty())
                <div class="fw-bold small text-info mb-1"><i class="bi bi-plus-circle me-1"></i>3. Tambahan Bahan Kimia (Dari Entri Logbook Lab)</div>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm small mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal Logbook</th>
                                <th>Bahan Kimia Tambahan</th>
                                <th>Qty</th>
                                <th>Harga/Satuan</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reg->logbookExtraChemicals as $ex)
                                <tr>
                                    <td>{{ optional($ex->logbook?->log_date)->format('d/m/Y') ?? '-' }}</td>
                                    <td>{{ $ex->chemical?->name }} ({{ $ex->chemical?->code }})</td>
                                    <td>{{ number_format((float)$ex->quantity, 2, ',', '.') }} {{ $ex->unit }}</td>
                                    <td class="font-mono">Rp {{ number_format((float)$ex->unit_price, 0, ',', '.') }}</td>
                                    <td class="text-end font-mono">Rp {{ number_format((float)$ex->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                <!-- 4. Denda Kerusakan Alat -->
                @if($reg && $reg->fines->isNotEmpty())
                <div class="fw-bold small text-danger mb-1"><i class="bi bi-exclamation-octagon me-1"></i>4. Denda Kerusakan Peralatan Lab</div>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm small mb-0">
                        <thead>
                            <tr>
                                <th>Kode Denda</th>
                                <th>Alat &amp; Tingkat Kerusakan</th>
                                <th>Status</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reg->fines as $fine)
                                <tr>
                                    <td class="font-mono">{{ $fine->fine_code }}</td>
                                    <td>{{ $fine->equipment_name }} ({{ $fine->damageLabel() }})</td>
                                    <td><span class="badge bg-{{ $fine->statusBadge() }}">{{ $fine->statusLabel() }}</span></td>
                                    <td class="text-end font-mono text-danger">Rp {{ number_format((float)$fine->amount, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                <!-- Rekap Total -->
                <table class="table table-borderless table-sm small mb-4">
                    <tr>
                        <td class="text-muted">Biaya Analisis Sampel</td>
                        <td class="text-end font-mono">Rp {{ number_format((float)$invoice->analysis_fee, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Biaya Bahan Kimia (FORM Analisis)</td>
                        <td class="text-end font-mono">Rp {{ number_format((float)$invoice->chemical_fee, 0, ',', '.') }}</td>
                    </tr>
                    @if((float)$invoice->extra_chemical_fee > 0)
                    <tr>
                        <td class="text-muted">Tambahan Bahan Kimia (Logbook Lab)</td>
                        <td class="text-end font-mono text-primary">+ Rp {{ number_format((float)$invoice->extra_chemical_fee, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="text-muted">Biaya Pemakaian Alat</td>
                        <td class="text-end font-mono">Rp {{ number_format((float)$invoice->equipment_fee, 0, ',', '.') }}</td>
                    </tr>
                    @if((float)$invoice->fine_fee > 0)
                    <tr>
                        <td class="text-muted">Denda Kerusakan Alat</td>
                        <td class="text-end font-mono text-danger">+ Rp {{ number_format((float)$invoice->fine_fee, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="text-muted">Diskon / Subsidi Prodi</td>
                        <td class="text-end font-mono text-danger">- Rp {{ number_format((float)$invoice->discount, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="border-top fs-5 fw-bold">
                        <td>Total Tagihan Keseluruhan</td>
                        <td class="text-end font-mono text-success">Rp {{ number_format((float)$invoice->total_amount, 0, ',', '.') }}</td>
                    </tr>
                </table>

                <!-- Kolom TTD Resmi termasuk TTD Mahasiswa -->
                <div class="row text-center small pt-3 border-top">
                    <div class="col-md-4 mb-3 mb-md-0">
                        <div class="text-muted">Mahasiswa Yang Bersangkutan,</div>
                        <div style="height: 55px;"></div>
                        <div class="fw-bold text-decoration-underline">{{ $reg?->student_name }}</div>
                        <div class="text-muted">NIM: {{ $reg?->student_nim }}</div>
                    </div>
                    <div class="col-md-4 mb-3 mb-md-0">
                        <div class="text-muted">Diterbitkan oleh Prodi,</div>
                        <div style="height: 55px;"></div>
                        <div class="fw-bold text-decoration-underline">{{ $invoice->issuer?->name ?? 'Ketua Program Studi' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Verifikasi Bendahara Prodi,</div>
                        <div style="height: 55px;"></div>
                        <div class="fw-bold text-decoration-underline">{{ $invoice->verifier?->name ?? 'Bendahara Program Studi' }}</div>
                    </div>
                </div>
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
