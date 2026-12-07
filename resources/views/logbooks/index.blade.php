@extends('layouts.app')

@section('title', 'Logbook Lab')
@section('header_title', 'Logbook Wajib Laboratorium Ilmu Tanah')
@section('header_subtitle', 'Setiap aktivitas selama berada di dalam laboratorium wajib dicatat dalam logbook')

@section('content')
@php $user = auth()->user(); @endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="small text-muted">Menampilkan catatan kunjungan dan aktivitas pengujian mahasiswa di lab.</div>
    <div class="d-flex gap-2">
        <a href="{{ route('logbooks.export.pdf') }}" target="_blank" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
        </a>
        <a href="{{ route('logbooks.export.excel') }}" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
        </a>
    </div>
</div>

<!-- Form Isi Logbook -->
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-pencil-square text-success me-2"></i>Isi Logbook Aktivitas Lab</div>
    <div class="card-body">
        @if($activeRegistrations->isEmpty())
            <div class="alert alert-warning small mb-0">
                Belum ada permohonan berstatus <strong>Aktif di Lab</strong>. Mahasiswa hanya dapat mengisi logbook setelah disetujui PLP/Ka.Lab &amp; KPS serta mengisi FORM Analisis.
            </div>
        @else
            <form method="POST" action="{{ route('logbooks.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Pilih Kode Registrasi Lab</label>
                        <select name="lab_registration_id" class="form-select form-select-sm" required>
                            @foreach($activeRegistrations as $reg)
                                <option value="{{ $reg->id }}" {{ request('registration_id') == $reg->id ? 'selected' : '' }}>
                                    {{ $reg->registration_code }} — {{ $reg->student_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Tanggal</label>
                        <input type="date" name="log_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Jam Masuk</label>
                        <input type="time" name="check_in_time" class="form-control form-control-sm" value="08:30" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Jam Keluar</label>
                        <input type="time" name="check_out_time" class="form-control form-control-sm" value="12:00">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Kondisi Lab</label>
                        <input type="text" name="lab_condition" class="form-control form-control-sm" value="Bersih & Rapi" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Uraian Aktivitas di Laboratorium</label>
                        <input type="text" name="activity" class="form-control form-control-sm" placeholder="Contoh: Ekstraksi C-Organik Walkley & Black" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Alat Digunakan</label>
                        <input type="text" name="equipment_used" class="form-control form-control-sm" placeholder="Spektrofotometer, Buret, dll">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Pemakaian Bahan Kimia (Otomatis Potong Stok)</label>
                        <div class="input-group input-group-sm">
                            <select name="chemical_id" class="form-select">
                                <option value="">- Tidak ada -</option>
                                @foreach($chemicals as $chem)
                                    <option value="{{ $chem->id }}">{{ $chem->name }} ({{ $chem->stock_qty }} {{ $chem->unit }})</option>
                                @endforeach
                            </select>
                            <input type="number" step="0.01" name="chemical_qty_used" class="form-control" style="max-width: 85px;" placeholder="Qty">
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn btn-soil btn-sm fw-bold">
                        <i class="bi bi-check-lg me-1"></i> Simpan Entri Logbook
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>

<!-- Tabel Logbook -->
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Tanggal &amp; Jam</th>
                    <th>Registrasi &amp; Mahasiswa</th>
                    <th>Aktivitas &amp; Kondisi Lab</th>
                    <th>Alat &amp; Bahan Kimia</th>
                    <th>Verifikasi PLP</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logbooks as $log)
                    <tr>
                        <td class="text-nowrap">
                            <div class="fw-semibold">{{ $log->log_date->format('d/m/Y') }}</div>
                            <small class="text-muted">{{ $log->check_in_time }} - {{ $log->check_out_time ?? 'Aktif' }}</small>
                        </td>
                        <td>
                            <a href="{{ route('registrations.show', $log->registration_id) }}" class="font-mono fw-bold text-success text-decoration-none">
                                {{ $log->registration?->registration_code }}
                            </a>
                            <div>{{ $log->user?->name }}</div>
                        </td>
                        <td>
                            <div>{{ $log->activity }}</div>
                            <span class="badge bg-light text-dark border mt-1">Kondisi: {{ $log->lab_condition }}</span>
                        </td>
                        <td>
                            <div>{{ $log->equipment_used ?? '-' }}</div>
                            @if($log->chemical)
                                <span class="badge bg-info text-dark">{{ $log->chemical->name }} (-{{ $log->chemical_qty_used }} {{ $log->chemical->unit }})</span>
                            @endif
                        </td>
                        <td>
                            @if($log->plp_verified_at)
                                <span class="badge bg-success">Sah ({{ $log->verifier?->name }})</span>
                            @elseif($user?->canApprovePlp())
                                <form method="POST" action="{{ route('logbooks.verify', $log) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success py-0">Verifikasi PLP</button>
                                </form>
                            @else
                                <span class="badge bg-warning text-dark">Menunggu PLP</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($user?->isAdmin() || $log->user_id === $user?->id)
                                <form method="POST" action="{{ route('logbooks.destroy', $log) }}" onsubmit="return confirm('Hapus entri logbook ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada catatan logbook.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logbooks->hasPages())
        <div class="card-footer bg-white">{{ $logbooks->links() }}</div>
    @endif
</div>
@endsection
