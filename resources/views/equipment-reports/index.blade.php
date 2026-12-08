@extends('layouts.app')

@section('title', 'Laporan Alat')
@section('header_title', 'Laporan Pengembalian Alat & Kondisinya')
@section('header_subtitle', 'Ketika analisis selesai, mahasiswa wajib menyerahkan laporan alat lengkap dengan kondisinya')

@section('content')
@php $user = auth()->user(); @endphp

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('equipment-reports.export.excel') }}" class="btn btn-sm btn-outline-success">
        <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
    </a>
</div>

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-tools text-warning me-2"></i>Serahkan Laporan Alat Lengkap</div>
    <div class="card-body">
        @if($registrations->isEmpty())
            <div class="alert alert-light border small mb-0">Belum ada permohonan aktif di laboratorium.</div>
        @else
            <form method="POST" action="{{ route('equipment-reports.store') }}" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kode Registrasi Lab</label>
                    <select name="lab_registration_id" class="form-select form-select-sm" required>
                        @foreach($registrations as $reg)
                            <option value="{{ $reg->id }}">{{ $reg->registration_code }} — {{ $reg->student_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Nama Peralatan</label>
                    <input type="text" name="equipment_name" class="form-control form-control-sm" placeholder="Contoh: pH Meter, Labu Kjeldahl, Buret" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Kode Alat</label>
                    <input type="text" name="equipment_code" class="form-control form-control-sm" placeholder="ALT-01">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Jumlah</label>
                    <input type="number" min="1" name="quantity" class="form-control form-control-sm" value="1" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Kondisi Sebelum Dipakai</label>
                    <select name="condition_before" class="form-select form-select-sm">
                        <option value="baik">Baik / Lengkap</option>
                        <option value="rusak_ringan">Rusak Ringan</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Kondisi Setelah Selesai</label>
                    <select name="condition_after" class="form-select form-select-sm">
                        <option value="baik">Baik / Lengkap</option>
                        <option value="rusak_ringan">Rusak Ringan</option>
                        <option value="rusak_berat">Rusak Berat</option>
                        <option value="hilang">Hilang / Tidak Lengkap</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Catatan Kondisi &amp; Kelengkapan</label>
                    <input type="text" name="condition_notes" class="form-control form-control-sm" placeholder="Bersih, terkalibrasi, lengkap">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-soil btn-sm w-100 fw-bold">Kirim Laporan</button>
                </div>
            </form>
        @endif
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Registrasi</th>
                    <th>Nama &amp; Kode Alat</th>
                    <th>Qty</th>
                    <th>Kondisi Awal &rarr; Akhir</th>
                    <th>Catatan</th>
                    <th>Status Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $rep)
                    <tr>
                        <td>{{ $rep->submitted_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <a href="{{ route('registrations.show', $rep->lab_registration_id) }}" class="font-mono fw-bold text-success text-decoration-none">
                                {{ $rep->registration?->registration_code }}
                            </a>
                            <div>{{ $rep->registration?->student_name }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $rep->equipment_name }}</div>
                            <small class="text-muted">{{ $rep->equipment_code ?? '-' }}</small>
                        </td>
                        <td>{{ $rep->quantity }}</td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $rep->conditionLabel($rep->condition_before) }}</span>
                            &rarr;
                            <span class="badge bg-{{ $rep->conditionBadge($rep->condition_after) }}">{{ $rep->conditionLabel($rep->condition_after) }}</span>
                        </td>
                        <td>{{ $rep->condition_notes ?? '-' }}</td>
                        <td>
                            @if($rep->verification_status === 'pending' && $user?->canApprovePlp())
                                <form method="POST" action="{{ route('equipment-reports.verify', $rep) }}" class="d-flex gap-1">
                                    @csrf
                                    <select name="verification_status" class="form-select form-select-sm" style="max-width: 145px;">
                                        <option value="verified">Lengkap / Sah</option>
                                        <option value="needs_replacement">Perlu Penggantian</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-success">OK</button>
                                </form>
                            @else
                                <span class="badge {{ $rep->verification_status === 'verified' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $rep->verificationLabel() }}</span>
                                @if($rep->verifier)
                                    <div class="text-muted" style="font-size: 0.7rem;">Oleh: {{ $rep->verifier->name }}</div>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada laporan pengembalian alat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($reports->hasPages())
        <div class="card-footer bg-white">{{ $reports->links() }}</div>
    @endif
</div>
@endsection
