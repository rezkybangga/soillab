@extends('layouts.app')

@section('title', 'Denda Kerusakan Alat')
@section('header_title', 'Manajemen Denda Kerusakan Alat Lab')
@section('header_subtitle', 'Akses khusus PLP, Kepala Lab, Bendahara & Admin — pembebanan denda kerusakan alat ke mahasiswa')

@section('content')
<!-- KPI Denda -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-start border-4 border-dark h-100">
            <div class="card-body">
                <div class="small text-muted fw-semibold">Total Seluruh Denda Alat</div>
                <div class="fs-4 fw-bold text-dark mt-1 font-mono">Rp {{ number_format($totalFinesAmount, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-start border-4 border-danger h-100">
            <div class="card-body">
                <div class="small text-muted fw-semibold">Denda Belum Lunas</div>
                <div class="fs-4 fw-bold text-danger mt-1 font-mono">Rp {{ number_format($unpaidFinesAmount, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-start border-4 border-success h-100">
            <div class="card-body">
                <div class="small text-muted fw-semibold">Denda Sudah Lunas</div>
                <div class="fs-4 fw-bold text-success mt-1 font-mono">Rp {{ number_format($paidFinesAmount, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Form Input Denda Kerusakan Alat -->
<div class="card mb-4">
    <div class="card-header bg-danger bg-opacity-10 text-danger">
        <i class="bi bi-exclamation-octagon-fill me-2"></i>Bebankan Denda Kerusakan Alat ke Mahasiswa
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('fines.store') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Mahasiswa / Kode Registrasi Lab</label>
                <select name="lab_registration_id" class="form-select form-select-sm" required>
                    <option value="">-- Pilih Mahasiswa --</option>
                    @foreach($registrations as $reg)
                        <option value="{{ $reg->id }}">{{ $reg->registration_code }} — {{ $reg->student_name }} ({{ $reg->student_nim }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Pilih Aset Alat yang Rusak</label>
                <select name="lab_equipment_id" id="fineEqSelect" class="form-select form-select-sm" required>
                    <option value="">-- Pilih Aset Alat --</option>
                    @foreach($equipments as $eq)
                        <option value="{{ $eq->id }}" data-cost="{{ (float)$eq->replacement_cost }}">
                            [{{ $eq->code }}] {{ $eq->name }} (Nilai: Rp {{ number_format((float)$eq->replacement_cost, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Tingkat Kerusakan</label>
                <select name="damage_level" class="form-select form-select-sm" required>
                    @foreach($damageLevels as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Nominal Denda (Rp)</label>
                <input type="number" min="1000" step="1000" name="amount" id="fineAmountInput" class="form-control form-control-sm font-mono fw-bold" value="150000" required>
            </div>
            <div class="col-md-10">
                <label class="form-label small fw-semibold">Kronologi / Keterangan Kerusakan</label>
                <input type="text" name="description" class="form-control form-control-sm" placeholder="Contoh: Elektroda pH Meter pecah saat pencucian sampel" required>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-sm btn-danger w-100 fw-bold">
                    <i class="bi bi-hammer me-1"></i> Tetapkan Denda
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Filter + Tabel Denda -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Daftar Denda Kerusakan Alat</span>
        <div class="btn-group btn-group-sm">
            <a href="{{ route('fines.index') }}" class="btn {{ !request('status') ? 'btn-dark' : 'btn-outline-dark' }}">Semua</a>
            <a href="{{ route('fines.index', ['status' => 'unpaid']) }}" class="btn {{ request('status') === 'unpaid' ? 'btn-danger' : 'btn-outline-danger' }}">Belum Lunas</a>
            <a href="{{ route('fines.index', ['status' => 'paid']) }}" class="btn {{ request('status') === 'paid' ? 'btn-success' : 'btn-outline-success' }}">Lunas</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Kode Denda</th>
                    <th>Mahasiswa &amp; Universitas</th>
                    <th>Alat &amp; Kerusakan</th>
                    <th>Nominal Denda</th>
                    <th>Status</th>
                    <th>Petugas</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($fines as $fine)
                    <tr>
                        <td class="font-mono fw-bold text-danger">{{ $fine->fine_code }}</td>
                        <td>
                            <div class="fw-bold">{{ $fine->registration?->student_name }}</div>
                            <small class="text-muted">{{ $fine->registration?->registration_code }} &middot; {{ $fine->registration?->university }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $fine->equipment_name }}</div>
                            <span class="badge bg-{{ $fine->damageBadge() }}">{{ $fine->damageLabel() }}</span>
                            <div class="text-muted mt-1">{{ $fine->description }}</div>
                        </td>
                        <td class="font-mono fw-bold text-danger">Rp {{ number_format((float)$fine->amount, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge bg-{{ $fine->statusBadge() }}">{{ $fine->statusLabel() }}</span>
                            @if($fine->paid_at)
                                <div class="text-muted" style="font-size: 0.7rem;">{{ $fine->paid_at->format('d/m/Y') }} ({{ $fine->payment_method }})</div>
                            @endif
                        </td>
                        <td>{{ $fine->issuer?->name }}</td>
                        <td class="text-end text-nowrap">
                            @if($fine->status !== 'paid')
                                <form method="POST" action="{{ route('fines.mark-paid', $fine) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="payment_method" value="Tunai Bendahara Prodi">
                                    <button type="submit" class="btn btn-sm btn-success py-0" title="Tandai Lunas">
                                        <i class="bi bi-check2-circle"></i> Lunasi
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('fines.destroy', $fine) }}" class="d-inline" onsubmit="return confirm('Hapus denda {{ $fine->fine_code }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada catatan denda kerusakan alat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($fines->hasPages())
        <div class="card-footer bg-white">{{ $fines->links() }}</div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const eqSel = document.getElementById('fineEqSelect');
        const amtInput = document.getElementById('fineAmountInput');
        if (!eqSel || !amtInput) return;
        eqSel.addEventListener('change', function () {
            const opt = eqSel.options[eqSel.selectedIndex];
            if (opt && opt.dataset.cost) {
                const cost = parseFloat(opt.dataset.cost);
                if (cost > 0) {
                    amtInput.value = Math.round(cost);
                }
            }
        });
    })();
</script>
@endpush
