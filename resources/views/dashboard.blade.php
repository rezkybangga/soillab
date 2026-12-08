@extends('layouts.app')

@section('title', 'Dashboard')
@section('header_title', 'Dashboard Laboratorium Ilmu Tanah')
@section('header_subtitle', 'Ringkasan Alur Lab Tanah, Stok Bahan Kimia, Invoice Prodi & Catatan Pengguna')

@section('content')
@if(auth()->user()?->canManageLabData() && $pendingStudentAccountsCount > 0)
<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 shadow-sm mb-4">
    <div>
        <i class="bi bi-person-exclamation fs-5 me-2"></i>
        Terdapat <strong>{{ $pendingStudentAccountsCount }} akun mahasiswa baru</strong> yang menunggu persetujuan (Approve) dari Admin atau PLP sebelum dapat login.
    </div>
    <a href="{{ route('users.index') }}" class="btn btn-sm btn-dark fw-semibold">
        <i class="bi bi-check-circle me-1"></i> Review &amp; Approve Sekarang
    </a>
</div>
@endif

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 border-start border-4 border-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold">Total Permohonan Lab</div>
                        <div class="fs-3 fw-bold text-dark mt-1">{{ $totalRegistrations }}</div>
                        <small class="text-success"><i class="bi bi-check-circle me-1"></i>{{ $completedCount }} selesai bebas tanggungan</small>
                    </div>
                    <span class="badge bg-success bg-opacity-10 text-success p-2 rounded-3"><i class="bi bi-journal-check fs-4"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 border-start border-4 border-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold">Menunggu Persetujuan</div>
                        <div class="fs-3 fw-bold text-dark mt-1">{{ $pendingPlpCount + $pendingKpsCount }}</div>
                        <small class="text-muted">{{ $pendingPlpCount }} PLP/Ka.Lab &middot; {{ $pendingKpsCount }} KPS</small>
                    </div>
                    <span class="badge bg-warning bg-opacity-15 text-warning p-2 rounded-3"><i class="bi bi-hourglass-split fs-4"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 border-start border-4 border-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold">Invoice Terbayar / Piutang</div>
                        <div class="fs-5 fw-bold text-dark mt-1">Rp {{ number_format($paidInvoicesTotal, 0, ',', '.') }}</div>
                        <small class="text-danger">Belum Lunas: Rp {{ number_format($unpaidInvoicesTotal, 0, ',', '.') }}</small>
                    </div>
                    <span class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-3"><i class="bi bi-receipt-cutoff fs-4"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 border-start border-4 border-danger">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold">Bahan Kimia &amp; Alert Stok</div>
                        <div class="fs-3 fw-bold text-dark mt-1">{{ $allChemicals->count() }} <span class="fs-6 fw-normal text-muted">item</span></div>
                        <small class="{{ $lowStockChemicals->count() > 0 ? 'text-danger fw-semibold' : 'text-success' }}">
                            <i class="bi bi-exclamation-triangle me-1"></i>{{ $lowStockChemicals->count() }} stok menipis
                        </small>
                    </div>
                    <span class="badge bg-danger bg-opacity-10 text-danger p-2 rounded-3"><i class="bi bi-flask fs-4"></i></span>
                </div>
            </div>
        </div>
    </div>

    @if(auth()->user()?->canAccessFines())
    <div class="col-12">
        <div class="card border-start border-4 border-dark animate-rise">
            <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="badge bg-danger bg-opacity-15 text-danger p-3 rounded-3"><i class="bi bi-hammer fs-4"></i></span>
                    <div>
                        <div class="small text-muted fw-semibold">Total Denda Kerusakan Alat Lab</div>
                        <div class="fs-4 fw-bold text-dark font-mono">Rp {{ number_format($totalFinesAmount, 0, ',', '.') }}</div>
                        <small class="text-danger">Belum Lunas: Rp {{ number_format($unpaidFinesAmount, 0, ',', '.') }} ({{ $unpaidFinesCount }} kasus)</small>
                    </div>
                </div>
                <a href="{{ route('fines.index') }}" class="btn btn-sm btn-outline-danger fw-semibold">
                    <i class="bi bi-hammer me-1"></i> Kelola Denda Alat
                </a>
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Quick Actions + Alur Lab Tanah Banner -->
<div class="card mb-4">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="fw-bold text-success mb-1"><i class="bi bi-diagram-3-fill me-1"></i> Alur Operasional Laboratorium Ilmu Tanah</div>
            <div class="d-flex flex-wrap gap-2 small">
                <span class="badge bg-light text-dark border">1. Mahasiswa Daftar</span>
                <i class="bi bi-arrow-right text-muted"></i>
                <span class="badge bg-light text-dark border">2. Approve PLP / Ka.Lab</span>
                <i class="bi bi-arrow-right text-muted"></i>
                <span class="badge bg-light text-dark border">3. Approve KPS &amp; FORM Analisis</span>
                <i class="bi bi-arrow-right text-muted"></i>
                <span class="badge bg-light text-dark border">4. Wajib Logbook Lab</span>
                <i class="bi bi-arrow-right text-muted"></i>
                <span class="badge bg-light text-dark border">5. Analisa &amp; Invoice Prodi</span>
                <i class="bi bi-arrow-right text-muted"></i>
                <span class="badge bg-light text-dark border">6. Laporan Alat Lengkap</span>
                <i class="bi bi-arrow-right text-muted"></i>
                <span class="badge bg-success text-white">7. Bebas Tanggungan (Paraf PLP, Bendahara, KPS)</span>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('registrations.create') }}" class="btn btn-soil btn-sm fw-semibold">
                <i class="bi bi-plus-circle me-1"></i> Daftar Lab Tanah
            </a>
            <a href="{{ route('logbooks.index') }}" class="btn btn-outline-success btn-sm fw-semibold">
                <i class="bi bi-book me-1"></i> Isi Logbook
            </a>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Status Pipeline Chart -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart-fill text-success me-2"></i>Distribusi Tahapan Permohonan Lab</span>
                <a href="{{ route('registrations.export.excel') }}" class="btn btn-outline-success btn-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
                </a>
            </div>
            <div class="card-body">
                <canvas id="pipelineChart" height="145"></canvas>
            </div>
        </div>
    </div>

    <!-- Alert Stok Bahan Kimia -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-exclamation-diamond-fill text-danger me-2"></i>Peringatan Stok Bahan Kimia</span>
                <a href="{{ route('chemicals.index') }}" class="btn btn-sm btn-light border">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                @if($lowStockChemicals->isEmpty())
                    <div class="p-4 text-center text-muted small">
                        <i class="bi bi-check-circle text-success fs-3 d-block mb-1"></i>
                        Seluruh stok bahan kimia dalam kondisi aman.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle small">
                            <thead>
                                <tr>
                                    <th>Bahan Kimia</th>
                                    <th>Stok</th>
                                    <th>Min</th>
                                    <th>Harga/Satuan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($lowStockChemicals as $chem)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $chem->name }}</div>
                                            <small class="text-muted">{{ $chem->code }} &middot; {{ $chem->storage_location }}</small>
                                        </td>
                                        <td><span class="badge bg-danger">{{ number_format((float)$chem->stock_qty, 0, ',', '.') }} {{ $chem->unit }}</span></td>
                                        <td class="text-muted">{{ number_format((float)$chem->min_stock, 0, ',', '.') }} {{ $chem->unit }}</td>
                                        <td>Rp {{ number_format((float)$chem->unit_price, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                <div class="p-3 bg-light border-top small d-flex justify-content-between">
                    <span class="text-muted">Total Nilai Aset Bahan Kimia:</span>
                    <strong class="text-success">Rp {{ number_format($chemicalValuation, 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Monitoring Kalender Pengguna Lab (Semua Level) -->
<div class="card mb-4 animate-rise">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-calendar-week-fill text-success me-2"></i>Monitoring Kalender Pengguna Lab</span>
        <div class="d-flex flex-wrap align-items-center gap-2 small">
            <span class="badge bg-success">Hijau = Sudah ACC PLP</span>
            <span class="badge bg-warning text-dark">Kuning = Menunggu ACC PLP</span>
            <a href="{{ route('calendar.index') }}" class="btn btn-sm btn-soil fw-semibold">
                <i class="bi bi-calendar3 me-1"></i> Buka Kalender Penuh
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-2">
            @forelse($calendarBookings as $cb)
                @php $acc = $cb->plp_approved_at !== null; @endphp
                <div class="col-md-6 col-xl-3">
                    <div class="p-2 rounded-3 border h-100 {{ $acc ? 'border-success bg-success bg-opacity-10' : 'border-warning bg-warning bg-opacity-10' }}">
                        <div class="d-flex justify-content-between align-items-start gap-1">
                            <strong class="small text-truncate">{{ $cb->student_name }}</strong>
                            <span class="badge {{ $acc ? 'bg-success' : 'bg-warning text-dark' }}" style="font-size: 0.65rem;">
                                {{ $acc ? '✓ ACC PLP' : '⏳ Pending' }}
                            </span>
                        </div>
                        <div class="text-muted" style="font-size: 0.74rem;">
                            {{ $cb->planned_start_date->format('d/m') }} - {{ $cb->planned_end_date->format('d/m/Y') }} &middot; {{ $cb->university }}
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted small py-2">Belum ada jadwal pemakaian lab.</div>
            @endforelse
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Permohonan Terbaru -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history text-primary me-2"></i>Permohonan Lab Terbaru</span>
                <a href="{{ route('registrations.index') }}" class="btn btn-sm btn-light border">Semua Permohonan</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Mahasiswa</th>
                            <th>Status</th>
                            <th>Invoice</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentRegistrations as $reg)
                            <tr>
                                <td class="font-mono fw-semibold">{{ $reg->registration_code }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $reg->student_name }}</div>
                                    <small class="text-muted">{{ $reg->student_nim }} &middot; {{ $reg->sample_count }} sampel</small>
                                </td>
                                <td><span class="badge bg-{{ $reg->statusBadgeClass() }}">{{ $reg->statusShort() }}</span></td>
                                <td>
                                    @if($reg->invoice)
                                        <span class="badge bg-{{ $reg->invoice->statusBadgeClass() }}">{{ $reg->invoice->statusLabel() }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('registrations.show', $reg) }}" class="btn btn-sm btn-outline-success">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada permohonan lab.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Catatan Pengguna Terbaru -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-sticky-fill text-warning me-2"></i>Catatan Pengguna &amp; Log Aktivitas</span>
                <a href="{{ route('notes.index') }}" class="btn btn-sm btn-light border">Kelola Catatan</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentNotes as $note)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div class="fw-semibold small">
                                @if($note->is_pinned)<i class="bi bi-pin-angle-fill text-danger me-1"></i>@endif
                                {{ $note->title }}
                            </div>
                            <span class="badge bg-{{ $note->priorityBadge() }}" style="font-size: 0.68rem;">{{ $note->categoryLabel() }}</span>
                        </div>
                        <p class="small text-muted mb-1">{{ mb_strimwidth($note->content, 0, 120, '...') }}</p>
                        <small class="text-muted" style="font-size: 0.72rem;">
                            {{ $note->user?->name ?? 'Sistem' }} &middot; {{ $note->created_at?->diffForHumans() }}
                        </small>
                    </div>
                @empty
                    <div class="p-4 text-center text-muted small">Belum ada catatan pengguna.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('pipelineChart');
        if (!ctx || typeof Chart === 'undefined') return;

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($statusChartData['labels']),
                datasets: [{
                    label: 'Jumlah Permohonan',
                    data: @json($statusChartData['counts']),
                    backgroundColor: ['#f59e0b', '#06b6d4', '#3b82f6', '#16a34a', '#0d9488', '#14532d'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    });
</script>
@endpush
