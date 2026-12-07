@extends('layouts.app')

@section('title', 'Invoice Prodi')
@section('header_title', 'Invoice Program Studi untuk Mahasiswa')
@section('header_subtitle', 'Tagihan resmi analisis sampel tanah, bahan kimia, dan pemakaian peralatan lab')

@section('content')
@php $user = auth()->user(); @endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="btn-group btn-group-sm">
        <a href="{{ route('invoices.index') }}" class="btn {{ !request('status') ? 'btn-success' : 'btn-outline-success' }}">Semua</a>
        <a href="{{ route('invoices.index', ['status' => 'unpaid']) }}" class="btn {{ request('status') === 'unpaid' ? 'btn-danger' : 'btn-outline-danger' }}">Belum Lunas</a>
        <a href="{{ route('invoices.index', ['status' => 'paid']) }}" class="btn {{ request('status') === 'paid' ? 'btn-success' : 'btn-outline-success' }}">Lunas</a>
    </div>
    <a href="{{ route('invoices.export.excel') }}" class="btn btn-sm btn-outline-success">
        <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Rekap Excel
    </a>
</div>

@if($user?->isStaff() && $registrations->isNotEmpty())
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-plus-circle text-primary me-2"></i>Terbitkan Invoice Manual dari Prodi</div>
    <div class="card-body">
        <form method="POST" action="{{ route('invoices.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Registrasi Mahasiswa</label>
                <select name="lab_registration_id" class="form-select form-select-sm" required>
                    @foreach($registrations as $reg)
                        <option value="{{ $reg->id }}">{{ $reg->registration_code }} — {{ $reg->student_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Biaya Analisa (Rp)</label>
                <input type="number" name="analysis_fee" class="form-control form-control-sm" value="250000" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Biaya Bahan (Rp)</label>
                <input type="number" name="chemical_fee" class="form-control form-control-sm" value="50000">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Jatuh Tempo</label>
                <input type="date" name="due_date" class="form-control form-control-sm" value="{{ date('Y-m-d', strtotime('+14 days')) }}" required>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-soil w-100 fw-semibold">Terbitkan Invoice</button>
            </div>
        </form>
    </div>
</div>
@endif

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>No. Invoice</th>
                    <th>Mahasiswa &amp; Kode Lab</th>
                    <th>Tgl Terbit / Tempo</th>
                    <th>Total Tagihan</th>
                    <th>Dibayar</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td class="font-mono fw-bold text-primary">{{ $inv->invoice_number }}</td>
                        <td>
                            <div class="fw-semibold">{{ $inv->registration?->student_name }}</div>
                            <small class="text-muted">{{ $inv->registration?->registration_code }} &middot; NIM {{ $inv->registration?->student_nim }}</small>
                        </td>
                        <td>
                            <div>Terbit: {{ $inv->issued_at->format('d/m/Y') }}</div>
                            <small class="text-muted">Tempo: {{ $inv->due_date->format('d/m/Y') }}</small>
                        </td>
                        <td class="font-mono fw-bold">Rp {{ number_format((float)$inv->total_amount, 0, ',', '.') }}</td>
                        <td class="font-mono">Rp {{ number_format((float)$inv->paid_amount, 0, ',', '.') }}</td>
                        <td><span class="badge bg-{{ $inv->statusBadgeClass() }}">{{ $inv->statusLabel() }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('invoices.pdf', $inv) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-pdf"></i></a>
                            <a href="{{ route('invoices.show', $inv) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada invoice diterbitkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($invoices->hasPages())
        <div class="card-footer bg-white">{{ $invoices->links() }}</div>
    @endif
</div>
@endsection
