@extends('layouts.app')

@section('title', 'Bebas Tanggungan')
@section('header_title', 'Form Bebas Tanggungan Laboratorium')
@section('header_subtitle', 'Memerlukan 3 Paraf Resmi: PLP, Bendahara Prodi, dan Ketua Program Studi (KPS)')

@section('content')
@if($eligibleRegistrations->isNotEmpty())
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-file-earmark-plus text-success me-2"></i>Ajukan Form Bebas Tanggungan Baru</div>
    <div class="card-body">
        <form method="POST" action="{{ route('clearance.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Pilih Pendaftaran Lab Mahasiswa</label>
                <select name="lab_registration_id" class="form-select form-select-sm" required>
                    @foreach($eligibleRegistrations as $reg)
                        <option value="{{ $reg->id }}">{{ $reg->registration_code }} — {{ $reg->student_name }} ({{ $reg->student_nim }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-sm btn-soil w-100 fw-bold">
                    <i class="bi bi-patch-check me-1"></i> Buat Form Bebas Tanggungan
                </button>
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
                    <th>No. Bebas Tanggungan</th>
                    <th>Mahasiswa &amp; Registrasi</th>
                    <th>Paraf PLP</th>
                    <th>Paraf Bendahara</th>
                    <th>Paraf KPS</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($clearances as $clr)
                    <tr>
                        <td class="font-mono fw-bold text-success">{{ $clr->clearance_number }}</td>
                        <td>
                            <div class="fw-semibold">{{ $clr->registration?->student_name }}</div>
                            <small class="text-muted">{{ $clr->registration?->registration_code }} &middot; {{ $clr->registration?->student_nim }}</small>
                        </td>
                        <td>{!! $clr->plp_signed_at ? '<span class="badge bg-success">Sudah Paraf</span>' : '<span class="badge bg-secondary">Belum</span>' !!}</td>
                        <td>{!! $clr->bendahara_signed_at ? '<span class="badge bg-success">Sudah Paraf</span>' : '<span class="badge bg-secondary">Belum</span>' !!}</td>
                        <td>{!! $clr->kps_signed_at ? '<span class="badge bg-success">Sudah Paraf</span>' : '<span class="badge bg-secondary">Belum</span>' !!}</td>
                        <td>
                            <span class="badge {{ $clr->isFullySigned() ? 'bg-success' : 'bg-warning text-dark' }}">
                                {{ $clr->statusLabel() }}
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('clearance.pdf', $clr) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-pdf"></i></a>
                            <a href="{{ route('clearance.show', $clr) }}" class="btn btn-sm btn-outline-success">Detail &amp; Paraf</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan Form Bebas Tanggungan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($clearances->hasPages())
        <div class="card-footer bg-white">{{ $clearances->links() }}</div>
    @endif
</div>
@endsection
