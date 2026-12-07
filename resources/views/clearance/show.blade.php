@extends('layouts.app')

@section('title', $clearance->clearance_number)
@section('header_title', 'Form Bebas Tanggungan: ' . $clearance->clearance_number)
@section('header_subtitle', $clearance->registration?->student_name . ' (' . $clearance->registration?->student_nim . ') — Membutuhkan Paraf PLP, Bendahara & KPS')

@section('content')
@php $user = auth()->user(); @endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('clearance.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-left me-1"></i> Daftar Bebas Tanggungan</a>
    <a href="{{ route('clearance.pdf', $clearance) }}" target="_blank" class="btn btn-sm btn-danger">
        <i class="bi bi-file-earmark-pdf me-1"></i> Cetak Form Bebas Tanggungan (PDF)
    </a>
</div>

<!-- Ringkasan Prasyarat -->
<div class="card mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3 small">
        <div>
            <div class="fw-bold fs-6">{{ $clearance->registration?->student_name }} ({{ $clearance->registration?->student_nim }})</div>
            <div class="text-muted">{{ $clearance->registration?->research_title }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <span class="badge {{ $clearance->registration?->logbooks->count() > 0 ? 'bg-success' : 'bg-secondary' }}">
                Logbook: {{ $clearance->registration?->logbooks->count() ?? 0 }} entri
            </span>
            <span class="badge {{ $clearance->registration?->invoice?->status === 'paid' ? 'bg-success' : 'bg-danger' }}">
                Invoice: {{ $clearance->registration?->invoice?->statusLabel() ?? 'Belum Ada' }}
            </span>
            <span class="badge {{ $clearance->registration?->equipmentReports->where('verification_status', 'verified')->count() > 0 ? 'bg-success' : 'bg-warning text-dark' }}">
                Alat Terverifikasi: {{ $clearance->registration?->equipmentReports->where('verification_status', 'verified')->count() ?? 0 }}
            </span>
        </div>
    </div>
</div>

<!-- 3 Kartu Paraf Resmi: PLP, Bendahara, KPS -->
<div class="row g-4">
    @php
        $parafSlots = [
            [
                'role' => 'plp',
                'title' => '1. Paraf PLP (Pranata Lab Pendidikan)',
                'desc' => 'Verifikasi kebersihan ruang, kelengkapan alat & logbook lab.',
                'signed_at' => $clearance->plp_signed_at,
                'signer' => $clearance->plpSigner,
                'code' => $clearance->plp_paraf_code,
                'note' => $clearance->plp_note,
                'can_sign' => $user?->canApprovePlp(),
                'color' => 'success',
            ],
            [
                'role' => 'bendahara',
                'title' => '2. Paraf Bendahara Prodi',
                'desc' => 'Verifikasi pelunasan invoice biaya analisis & bahan kimia.',
                'signed_at' => $clearance->bendahara_signed_at,
                'signer' => $clearance->bendaharaSigner,
                'code' => $clearance->bendahara_paraf_code,
                'note' => $clearance->bendahara_note,
                'can_sign' => $user?->canApproveBendahara(),
                'color' => 'primary',
            ],
            [
                'role' => 'kps',
                'title' => '3. Paraf Ketua Program Studi (KPS)',
                'desc' => 'Pengesahan akhir bebas tanggungan laboratorium Ilmu Tanah.',
                'signed_at' => $clearance->kps_signed_at,
                'signer' => $clearance->kpsSigner,
                'code' => $clearance->kps_paraf_code,
                'note' => $clearance->kps_note,
                'can_sign' => $user?->canApproveKps(),
                'color' => 'dark',
            ],
        ];
    @endphp

    @foreach($parafSlots as $slot)
        <div class="col-lg-4">
            <div class="card h-100 border-{{ $slot['signed_at'] ? 'success' : 'secondary' }}">
                <div class="card-header bg-{{ $slot['signed_at'] ? 'success text-white' : 'light' }}">
                    {{ $slot['title'] }}
                </div>
                <div class="card-body d-flex flex-column justify-content-between small">
                    <div>
                        <p class="text-muted">{{ $slot['desc'] }}</p>
                        @if($slot['signed_at'])
                            <div class="p-3 rounded-3 bg-success bg-opacity-10 border border-success text-center mb-3">
                                <div class="fw-bold text-success fs-6"><i class="bi bi-patch-check-fill me-1"></i> PARAF SAH</div>
                                <div class="font-mono fw-bold mt-1">{{ $slot['code'] }}</div>
                                <div class="mt-1 fw-semibold">{{ $slot['signer']?->name }}</div>
                                <div class="text-muted">{{ $slot['signed_at']->format('d/m/Y H:i') }} WIB</div>
                                @if($slot['note'])
                                    <div class="mt-2 fst-italic">"{{ $slot['note'] }}"</div>
                                @endif
                            </div>
                        @else
                            <div class="p-3 rounded-3 bg-light border text-center text-muted mb-3">
                                <i class="bi bi-hourglass-split fs-4 d-block mb-1"></i>
                                Menunggu Paraf
                            </div>
                        @endif
                    </div>

                    @if($slot['can_sign'])
                        <form method="POST" action="{{ route('clearance.paraf', [$clearance, $slot['role']]) }}">
                            @csrf
                            <input type="text" name="note" class="form-control form-control-sm mb-2" placeholder="Catatan paraf (opsional)...">
                            <button type="submit" class="btn btn-sm btn-{{ $slot['color'] }} w-100 fw-bold">
                                <i class="bi bi-pen-fill me-1"></i> {{ $slot['signed_at'] ? 'Perbarui Paraf' : 'Bubuhkan Paraf ' . strtoupper($slot['role']) }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
