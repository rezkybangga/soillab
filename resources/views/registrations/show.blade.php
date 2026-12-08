@extends('layouts.app')

@section('title', $registration->registration_code)
@section('header_title', 'Detail Layanan Lab: ' . $registration->registration_code)
@section('header_subtitle', $registration->student_name . ' (' . $registration->student_nim . ') — ' . $registration->research_title)

@section('content')
@php
    $user = auth()->user();
    $step = $registration->workflowStep();
    $stepsList = [
        1 => 'Daftar',
        2 => 'Approve PLP/Ka.Lab',
        3 => 'Approve KPS & FORM',
        4 => 'Logbook Lab',
        5 => 'Hasil & Invoice',
        6 => 'Laporan Alat',
        7 => 'Paraf Bebas Tanggungan',
        8 => 'Selesai',
    ];
@endphp

<!-- Workflow Stepper -->
<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <span class="badge bg-{{ $registration->statusBadgeClass() }} fs-6">{{ $registration->statusLabel() }}</span>
                @if($registration->certificate_number)
                    <span class="badge bg-dark font-mono ms-1">{{ $registration->certificate_number }}</span>
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if($registration->items->isNotEmpty())
                    <a href="{{ route('registrations.certificate.pdf', $registration) }}" target="_blank" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Cetak Hasil Uji (PDF)
                    </a>
                @endif
                @if($registration->invoice)
                    <a href="{{ route('invoices.show', $registration->invoice) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-receipt me-1"></i> Lihat Invoice Prodi
                    </a>
                @endif
                @if($registration->clearanceForm)
                    <a href="{{ route('clearance.show', $registration->clearanceForm) }}" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-patch-check me-1"></i> Form Bebas Tanggungan
                    </a>
                @endif
            </div>
        </div>

        <div class="row g-2">
            @foreach($stepsList as $num => $label)
                <div class="col-6 col-md-3 col-xl">
                    <div class="p-2 rounded-3 border text-center small {{ $step >= $num ? 'bg-success bg-opacity-10 border-success text-success fw-bold' : 'bg-light text-muted' }}">
                        <div>{{ $num }}. {{ $label }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Approval Action Bar -->
@if($registration->status === 'pending_plp' && $user?->canApprovePlp())
<div class="card border-warning mb-4">
    <div class="card-header bg-warning bg-opacity-15 text-dark">
        <i class="bi bi-shield-check me-2"></i>Tahap Persetujuan PLP / Kepala Laboratorium
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-8">
                <form method="POST" action="{{ route('registrations.approve-plp', $registration) }}" class="d-flex gap-2">
                    @csrf
                    <input type="text" name="plp_note" class="form-control" placeholder="Catatan PLP / Kepala Lab (opsional)...">
                    <button type="submit" class="btn btn-success text-nowrap fw-semibold">
                        <i class="bi bi-check-lg me-1"></i> Setujui &amp; Teruskan ke KPS
                    </button>
                </form>
            </div>
            <div class="col-md-4">
                <form method="POST" action="{{ route('registrations.reject', $registration) }}" class="d-flex gap-2">
                    @csrf
                    <input type="text" name="rejection_reason" class="form-control" placeholder="Alasan penolakan..." required>
                    <button type="submit" class="btn btn-outline-danger">Tolak</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

@if($registration->status === 'pending_kps' && $user?->canApproveKps())
<div class="card border-info mb-4">
    <div class="card-header bg-info bg-opacity-15 text-dark">
        <i class="bi bi-person-badge me-2"></i>Tahap Persetujuan Ketua Program Studi (KPS)
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-8">
                <form method="POST" action="{{ route('registrations.approve-kps', $registration) }}" class="d-flex gap-2">
                    @csrf
                    <input type="text" name="kps_note" class="form-control" placeholder="Catatan KPS (opsional)...">
                    <button type="submit" class="btn btn-primary text-nowrap fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Setujui KPS (Buka FORM Analisis)
                    </button>
                </form>
            </div>
            <div class="col-md-4">
                <form method="POST" action="{{ route('registrations.reject', $registration) }}" class="d-flex gap-2">
                    @csrf
                    <input type="text" name="rejection_reason" class="form-control" placeholder="Alasan penolakan..." required>
                    <button type="submit" class="btn btn-outline-danger">Tolak</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

@if($registration->status === 'approved_for_form')
<div class="alert alert-primary d-flex justify-content-between align-items-center shadow-sm mb-4">
    <div>
        <i class="bi bi-ui-checks me-2"></i>
        <strong>Disetujui PLP &amp; KPS!</strong> Langkah berikutnya adalah mengisi <strong>FORM Analisis</strong> untuk menentukan parameter uji tanah dan menerbitkan Invoice Prodi.
    </div>
    <a href="{{ route('registrations.form', $registration) }}" class="btn btn-primary fw-bold text-nowrap">
        <i class="bi bi-pencil-square me-1"></i> Isi FORM Analisis
    </a>
</div>
@endif

<!-- Tabs Detail -->
<div class="row g-4">
    <!-- Info Utama & Approval History -->
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-person-vcard text-success me-2"></i>Informasi Penelitian</div>
            <div class="card-body small">
                <dl class="row mb-0">
                    <dt class="col-5 text-muted">Mahasiswa</dt>
                    <dd class="col-7 fw-semibold">{{ $registration->student_name }}</dd>
                    <dt class="col-5 text-muted">NIM / Prodi</dt>
                    <dd class="col-7">{{ $registration->student_nim }} / {{ $registration->prodi }}</dd>
                    <dt class="col-5 text-muted">Universitas</dt>
                    <dd class="col-7 fw-semibold text-success">{{ $registration->university }}</dd>
                    <dt class="col-5 text-muted">Pembimbing</dt>
                    <dd class="col-7">{{ $registration->supervisor_name }}</dd>
                    <dt class="col-5 text-muted">Jenis Sampel</dt>
                    <dd class="col-7">{{ $registration->sample_type }} ({{ $registration->sample_count }} sampel)</dd>
                    <dt class="col-5 text-muted">Ruang Lab</dt>
                    <dd class="col-7 fw-semibold text-primary">
                        {{ $registration->labRoom ? ('[' . $registration->labRoom->code . '] ' . $registration->labRoom->name) : '-' }}
                    </dd>
                    <dt class="col-5 text-muted">Asal Sampel</dt>
                    <dd class="col-7">{{ $registration->sample_origin }}</dd>
                    <dt class="col-5 text-muted">Jadwal Lab</dt>
                    <dd class="col-7">{{ $registration->planned_start_date->format('d/m/Y') }} - {{ $registration->planned_end_date->format('d/m/Y') }}</dd>
                </dl>
                <hr>
                <div class="fw-semibold mb-1">Persetujuan PLP / Ka.Lab:</div>
                <div class="text-muted mb-2">
                    @if($registration->plp_approved_at)
                        <span class="text-success fw-semibold">{{ $registration->plpApprover?->name }}</span> ({{ $registration->plp_approved_at->format('d/m/Y H:i') }})<br>
                        <em>"{{ $registration->plp_note }}"</em>
                    @else
                        Belum disetujui
                    @endif
                </div>
                <div class="fw-semibold mb-1">Persetujuan KPS:</div>
                <div class="text-muted">
                    @if($registration->kps_approved_at)
                        <span class="text-success fw-semibold">{{ $registration->kpsApprover?->name }}</span> ({{ $registration->kps_approved_at->format('d/m/Y H:i') }})<br>
                        <em>"{{ $registration->kps_note }}"</em>
                    @else
                        Belum disetujui
                    @endif
                </div>
            </div>
        </div>

        <!-- Bebas Tanggungan Quick Card -->
        <div class="card">
            <div class="card-header"><i class="bi bi-patch-check-fill text-success me-2"></i>Bebas Tanggungan (3 Paraf)</div>
            <div class="card-body small">
                @if($registration->clearanceForm)
                    <div class="mb-2">Nomor: <strong class="font-mono">{{ $registration->clearanceForm->clearance_number }}</strong></div>
                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item px-0 d-flex justify-content-between">
                            <span>1. Paraf PLP</span>
                            {!! $registration->clearanceForm->plp_signed_at ? '<span class="badge bg-success">Sah</span>' : '<span class="badge bg-secondary">Menunggu</span>' !!}
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between">
                            <span>2. Paraf Bendahara</span>
                            {!! $registration->clearanceForm->bendahara_signed_at ? '<span class="badge bg-success">Sah</span>' : '<span class="badge bg-secondary">Menunggu</span>' !!}
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between">
                            <span>3. Paraf KPS</span>
                            {!! $registration->clearanceForm->kps_signed_at ? '<span class="badge bg-success">Sah</span>' : '<span class="badge bg-secondary">Menunggu</span>' !!}
                        </li>
                    </ul>
                    <a href="{{ route('clearance.show', $registration->clearanceForm) }}" class="btn btn-sm btn-soil w-100">Buka &amp; Paraf Form</a>
                @elseif(in_array($registration->status, ['in_lab', 'analysis_completed', 'completed'], true))
                    <p class="text-muted">Setelah analisa selesai, laporan alat diserahkan, dan invoice lunas, ajukan Form Bebas Tanggungan.</p>
                    <form method="POST" action="{{ route('clearance.store') }}">
                        @csrf
                        <input type="hidden" name="lab_registration_id" value="{{ $registration->id }}">
                        <button type="submit" class="btn btn-sm btn-outline-success w-100 fw-semibold">Ajukan Form Bebas Tanggungan</button>
                    </form>
                @else
                    <p class="text-muted mb-0">Form bebas tanggungan tersedia setelah mahasiswa masuk dan melakukan analisa di laboratorium.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- FORM Analisis + Hasil Uji + Logbook + Laporan Alat -->
    <div class="col-lg-8">
        <!-- FORM Analisis & Hasil Uji -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clipboard2-data text-primary me-2"></i>FORM Analisis &amp; Hasil Pengujian Tanah</span>
                @if(!in_array($registration->status, ['pending_plp', 'pending_kps', 'rejected'], true))
                    <a href="{{ route('registrations.form', $registration) }}" class="btn btn-sm btn-outline-primary">Edit FORM Analisis</a>
                @endif
            </div>
            <div class="card-body">
                @if($registration->items->isEmpty())
                    <p class="text-muted small mb-0">FORM Analisis belum diisi.</p>
                @else
                    <form method="POST" action="{{ route('registrations.results', $registration) }}">
                        @csrf
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle small">
                                <thead>
                                    <tr>
                                        <th>Parameter</th>
                                        <th>Kode Sampel</th>
                                        <th>Qty</th>
                                        <th>Subtotal</th>
                                        <th>Hasil Uji</th>
                                        <th>Interpretasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($registration->items as $item)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $item->parameter->name }}</div>
                                                <small class="text-muted">{{ $item->parameter->method }}</small>
                                            </td>
                                            <td class="font-mono">{{ $item->sample_code }}</td>
                                            <td>{{ $item->sample_quantity }}</td>
                                            <td class="font-mono">Rp {{ number_format((float)$item->subtotal, 0, ',', '.') }}</td>
                                            <td>
                                                @if($user?->canApprovePlp())
                                                    <div class="input-group input-group-sm">
                                                        <input type="text" name="results[{{ $item->id }}][result_value]" value="{{ $item->result_value }}" class="form-control" placeholder="Nilai">
                                                        <span class="input-group-text">{{ $item->parameter->unit }}</span>
                                                    </div>
                                                @else
                                                    <strong>{{ $item->result_value ?? '-' }}</strong> {{ $item->result_value ? $item->parameter->unit : '' }}
                                                @endif
                                            </td>
                                            <td>
                                                @if($user?->canApprovePlp())
                                                    <input type="text" name="results[{{ $item->id }}][result_interpretation]" value="{{ $item->result_interpretation }}" class="form-control form-control-sm" placeholder="Rendah/Sedang/Tinggi">
                                                @else
                                                    {{ $item->result_interpretation ?? '-' }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($user?->canApprovePlp())
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Ringkasan / Kesimpulan Hasil Analisa</label>
                                <textarea name="analysis_summary" rows="2" class="form-control form-control-sm">{{ $registration->analysis_summary }}</textarea>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="mark_completed" value="1" id="markDone" {{ $registration->analysis_completed_at ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold" for="markDone">Tandai Analisa Selesai &amp; Terbitkan Nomor Sertifikat</label>
                                </div>
                                <button type="submit" class="btn btn-sm btn-success fw-semibold">Simpan Hasil Uji</button>
                            </div>
                        @elseif($registration->analysis_summary)
                            <div class="alert alert-light border small mb-0">
                                <strong>Kesimpulan Analisa:</strong> {{ $registration->analysis_summary }}
                            </div>
                        @endif
                    </form>
                @endif

                @if($registration->chemicalItems->isNotEmpty())
                    <hr>
                    <div class="fw-bold small text-primary mb-2"><i class="bi bi-eyedropper me-1"></i>Kebutuhan Bahan Kimia Terpilih</div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm small mb-0">
                            <thead>
                                <tr>
                                    <th>Kode &amp; Nama Bahan</th>
                                    <th>Qty</th>
                                    <th>Harga/Satuan</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($registration->chemicalItems as $cItem)
                                    <tr>
                                        <td>
                                            <strong>{{ $cItem->chemical?->code }}</strong> — {{ $cItem->chemical?->name }}
                                            @if($cItem->parameter)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">{{ $cItem->parameter->code }}</span>
                                            @endif
                                        </td>
                                        <td>{{ number_format((float)$cItem->quantity, 2, ',', '.') }} {{ $cItem->unit }}</td>
                                        <td class="font-mono">Rp {{ number_format((float)$cItem->unit_price, 0, ',', '.') }}</td>
                                        <td class="text-end font-mono fw-semibold">Rp {{ number_format((float)$cItem->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <!-- Wajib Logbook -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-book-half text-success me-2"></i>Logbook Kegiatan di Lab ({{ $registration->logbooks->count() }})</span>
                <a href="{{ route('logbooks.index', ['registration_id' => $registration->id]) }}" class="btn btn-sm btn-outline-success">Buka Halaman Logbook</a>
            </div>
            <div class="card-body">
                @if(in_array($registration->status, ['in_lab', 'analysis_completed'], true))
                    <form method="POST" action="{{ route('logbooks.store') }}" class="p-3 rounded-3 bg-light border mb-3">
                        @csrf
                        <input type="hidden" name="lab_registration_id" value="{{ $registration->id }}">
                        <div class="fw-bold small mb-2 text-success">Tambah Entri Logbook Wajib</div>
                        <div class="row g-2">
                            <div class="col-md-3">
                                <input type="date" name="log_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-2">
                                <input type="time" name="check_in_time" class="form-control form-control-sm" value="08:30" required>
                            </div>
                            <div class="col-md-2">
                                <input type="time" name="check_out_time" class="form-control form-control-sm" value="12:00">
                            </div>
                            <div class="col-md-5">
                                <input type="text" name="lab_condition" class="form-control form-control-sm" value="Bersih & Rapi" placeholder="Kondisi Lab" required>
                            </div>
                            <div class="col-md-12">
                                <input type="text" name="activity" class="form-control form-control-sm" placeholder="Kegiatan yang dilakukan di laboratorium..." required>
                            </div>
                            <div class="col-md-4">
                                <select name="lab_equipment_id" class="form-select form-select-sm">
                                    <option value="">-- Pilih Aset Alat Lab --</option>
                                    @foreach($equipments as $eq)
                                        <option value="{{ $eq->id }}">[{{ $eq->code }}] {{ $eq->name }} ({{ $eq->conditionLabel() }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="equipment_condition" class="form-select form-select-sm">
                                    <option value="baik">Alat: Baik</option>
                                    <option value="rusak_ringan">Alat: Rusak Ringan</option>
                                    <option value="rusak_berat">Alat: Rusak Berat</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select name="chemical_id" class="form-select form-select-sm">
                                    <option value="">-- Tambah Bahan (Opsional) --</option>
                                    @foreach($chemicals as $chem)
                                        <option value="{{ $chem->id }}">{{ $chem->name }} (Stok: {{ $chem->stock_qty }} {{ $chem->unit }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 d-flex gap-1">
                                <input type="number" step="0.01" name="chemical_qty_used" class="form-control form-control-sm" placeholder="Qty">
                                <button type="submit" class="btn btn-sm btn-soil text-nowrap">Catat</button>
                            </div>
                        </div>
                    </form>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal &amp; Jam</th>
                                <th>Aktivitas</th>
                                <th>Alat &amp; Bahan</th>
                                <th>Verifikasi PLP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($registration->logbooks as $log)
                                <tr>
                                    <td class="text-nowrap">{{ $log->log_date->format('d/m/Y') }}<br><span class="text-muted">{{ $log->check_in_time }} - {{ $log->check_out_time ?? '...' }}</span></td>
                                    <td>{{ $log->activity }}</td>
                                    <td>
                                        <div>{{ $log->equipment ? ('[' . $log->equipment->code . '] ' . $log->equipment->name) : ($log->equipment_used ?? '-') }}</div>
                                        @if($log->chemical)
                                            <span class="badge bg-info text-dark">{{ $log->chemical->name }}: {{ $log->chemical_qty_used }} {{ $log->chemical->unit }}</span>
                                        @endif
                                        @foreach($log->extraChemicals as $ex)
                                            <span class="badge bg-primary">+ {{ $ex->chemical?->name }} ({{ $ex->quantity }} {{ $ex->unit }})</span>
                                        @endforeach
                                    </td>
                                    <td>
                                        @if($log->plp_verified_at)
                                            <span class="badge bg-success">Terverifikasi</span>
                                        @elseif($user?->canApprovePlp())
                                            <form method="POST" action="{{ route('logbooks.verify', $log) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success py-0">Verifikasi</button>
                                            </form>
                                        @else
                                            <span class="badge bg-warning text-dark">Menunggu</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada entri logbook.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Laporan Alat Lengkap + Kondisinya -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-tools text-warning me-2"></i>Laporan Pengembalian Alat &amp; Kondisinya</span>
                <a href="{{ route('equipment-reports.index') }}" class="btn btn-sm btn-outline-secondary">Semua Laporan Alat</a>
            </div>
            <div class="card-body">
                @if(in_array($registration->status, ['in_lab', 'analysis_completed', 'completed'], true))
                    <form method="POST" action="{{ route('equipment-reports.store') }}" class="p-3 rounded-3 bg-light border mb-3">
                        @csrf
                        <input type="hidden" name="lab_registration_id" value="{{ $registration->id }}">
                        <div class="fw-bold small mb-2">Serahkan Laporan Alat Lengkap &amp; Kondisinya</div>
                        <div class="row g-2">
                            <div class="col-md-5">
                                <input type="text" name="equipment_name" class="form-control form-control-sm" placeholder="Nama Alat (contoh: pH Meter & Labu Kjeldahl)" required>
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="equipment_code" class="form-control form-control-sm" placeholder="Kode Alat">
                            </div>
                            <div class="col-md-2">
                                <input type="number" min="1" name="quantity" class="form-control form-control-sm" value="1" required>
                            </div>
                            <div class="col-md-2">
                                <select name="condition_before" class="form-select form-select-sm">
                                    <option value="baik">Awal: Baik</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select name="condition_after" class="form-select form-select-sm" required>
                                    <option value="baik">Kondisi Akhir: Baik / Lengkap</option>
                                    <option value="rusak_ringan">Kondisi Akhir: Rusak Ringan</option>
                                    <option value="rusak_berat">Kondisi Akhir: Rusak Berat</option>
                                    <option value="hilang">Kondisi Akhir: Hilang</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <input type="text" name="condition_notes" class="form-control form-control-sm" placeholder="Catatan kelengkapan & kondisi akhir...">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-sm btn-soil w-100">Kirim</button>
                            </div>
                        </div>
                    </form>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0">
                        <thead>
                            <tr>
                                <th>Alat</th>
                                <th>Qty</th>
                                <th>Kondisi Akhir</th>
                                <th>Status Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($registration->equipmentReports as $rep)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $rep->equipment_name }}</div>
                                        <small class="text-muted">{{ $rep->condition_notes }}</small>
                                    </td>
                                    <td>{{ $rep->quantity }}</td>
                                    <td><span class="badge bg-{{ $rep->conditionBadge($rep->condition_after) }}">{{ $rep->conditionLabel($rep->condition_after) }}</span></td>
                                    <td>
                                        @if($rep->verification_status === 'pending' && $user?->canApprovePlp())
                                            <form method="POST" action="{{ route('equipment-reports.verify', $rep) }}" class="d-flex gap-1">
                                                @csrf
                                                <input type="hidden" name="verification_status" value="verified">
                                                <button type="submit" class="btn btn-sm btn-outline-success py-0">Verifikasi Lengkap</button>
                                            </form>
                                        @else
                                            <span class="badge {{ $rep->verification_status === 'verified' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $rep->verificationLabel() }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada laporan alat diserahkan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
