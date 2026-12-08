@extends('layouts.app')

@section('title', 'Logbook Lab')
@section('header_title', 'Logbook Wajib Laboratorium Ilmu Tanah')
@section('header_subtitle', 'Pilih alat dari aset lab beserta kondisinya, lihat bahan kimia dari FORM Analisis, dan tambah bahan (+) jika diperlukan')

@section('content')
@php $user = auth()->user(); @endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <button type="button" class="btn btn-soil btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#createLogbookModal">
        <i class="bi bi-pencil-square me-1"></i> Isi Entri Logbook
    </button>
    <div class="d-flex gap-2">
        <a href="{{ route('logbooks.export.pdf') }}" target="_blank" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
        </a>
        <a href="{{ route('logbooks.export.excel') }}" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
        </a>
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
                    <th>Alat &amp; Kondisinya</th>
                    <th>Bahan Kimia &amp; Tambahan (+)</th>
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
                            <a href="{{ route('registrations.show', $log->lab_registration_id) }}" class="font-mono fw-bold text-success text-decoration-none">
                                {{ $log->registration?->registration_code }}
                            </a>
                            <div>{{ $log->user?->name }}</div>
                        </td>
                        <td>
                            <div>{{ $log->activity }}</div>
                            <span class="badge bg-light text-dark border mt-1">Lab: {{ $log->lab_condition }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $log->equipment ? ('[' . $log->equipment->code . '] ' . $log->equipment->name) : ($log->equipment_used ?? '-') }}</div>
                            @php
                                $eqCond = $log->equipment_condition ?? 'baik';
                                $eqBadge = $eqCond === 'baik' ? 'bg-success' : ($eqCond === 'rusak_ringan' ? 'bg-warning text-dark' : 'bg-danger');
                            @endphp
                            <span class="badge {{ $eqBadge }} mt-1">Kondisi: {{ ucwords(str_replace('_', ' ', $eqCond)) }}</span>
                        </td>
                        <td>
                            @if($log->chemicals_used)
                                <div class="text-muted mb-1">{{ $log->chemicals_used }}</div>
                            @endif
                            @if($log->chemical)
                                <span class="badge bg-info text-dark">{{ $log->chemical->name }} (-{{ $log->chemical_qty_used }} {{ $log->chemical->unit }})</span>
                            @endif
                            @foreach($log->extraChemicals as $ex)
                                <span class="badge bg-primary">+ {{ $ex->chemical?->name }} ({{ number_format((float)$ex->quantity, 2, ',', '.') }} {{ $ex->unit }} &middot; Rp {{ number_format((float)$ex->subtotal, 0, ',', '.') }})</span>
                            @endforeach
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
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada catatan logbook.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logbooks->hasPages())
        <div class="card-footer bg-white">{{ $logbooks->links() }}</div>
    @endif
</div>

<!-- Modal Isi Logbook Aktivitas Lab -->
<div class="modal fade" id="createLogbookModal" tabindex="-1" aria-labelledby="createLogbookModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="createLogbookModalLabel">
                    <i class="bi bi-pencil-square text-success me-2"></i>Isi Logbook Aktivitas Lab
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            @if($activeRegistrations->isEmpty())
                <div class="modal-body">
                    <div class="alert alert-warning small mb-0">
                        Belum ada permohonan berstatus <strong>Aktif di Lab</strong>. Mahasiswa hanya dapat mengisi logbook setelah disetujui PLP/Ka.Lab &amp; KPS serta mengisi FORM Analisis.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Tutup</button>
                </div>
            @else
                <form method="POST" action="{{ route('logbooks.store') }}">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Pilih Kode Registrasi Lab</label>
                                <select name="lab_registration_id" id="logRegSelect" class="form-select form-select-sm" required>
                                    @foreach($activeRegistrations as $reg)
                                        <option value="{{ $reg->id }}" {{ old('lab_registration_id', request('registration_id')) == $reg->id ? 'selected' : '' }}>
                                            {{ $reg->registration_code }} — {{ $reg->student_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Tanggal</label>
                                <input type="date" name="log_date" class="form-control form-control-sm" value="{{ old('log_date', date('Y-m-d')) }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Jam Masuk</label>
                                <input type="time" name="check_in_time" class="form-control form-control-sm" value="{{ old('check_in_time', '08:30') }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Jam Keluar</label>
                                <input type="time" name="check_out_time" class="form-control form-control-sm" value="{{ old('check_out_time', '12:00') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Kondisi Ruang Lab</label>
                                <input type="text" name="lab_condition" class="form-control form-control-sm" value="{{ old('lab_condition', 'Bersih & Rapi') }}" required>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label small fw-semibold">Uraian Aktivitas di Laboratorium</label>
                                <input type="text" name="activity" class="form-control form-control-sm" value="{{ old('activity') }}" placeholder="Contoh: Ekstraksi C-Organik Walkley & Black" required>
                            </div>

                            <!-- Dropdown Aset Alat Lab + Kondisi Alat -->
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Pilih Alat Lab (Dari Aset Lab)</label>
                                <select name="lab_equipment_id" class="form-select form-select-sm">
                                    <option value="">-- Pilih Alat yang Tersedia --</option>
                                    @foreach($equipments as $eq)
                                        <option value="{{ $eq->id }}" {{ old('lab_equipment_id') == $eq->id ? 'selected' : '' }}>
                                            [{{ $eq->code }}] {{ $eq->name }} ({{ $eq->available_qty }}/{{ $eq->quantity }} unit — {{ $eq->conditionLabel() }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Kondisi Alat Dipakai</label>
                                <select name="equipment_condition" class="form-select form-select-sm" required>
                                    <option value="baik" {{ old('equipment_condition', 'baik') === 'baik' ? 'selected' : '' }}>Baik / Normal</option>
                                    <option value="rusak_ringan" {{ old('equipment_condition') === 'rusak_ringan' ? 'selected' : '' }}>Rusak Ringan</option>
                                    <option value="rusak_berat" {{ old('equipment_condition') === 'rusak_berat' ? 'selected' : '' }}>Rusak Berat</option>
                                </select>
                            </div>

                            <!-- Bahan Kimia Otomatis dari FORM Analisis + Tombol (+) Tambah Bahan Opsional -->
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Bahan Kimia (Otomatis dari FORM Analisis + Tambahan Opsional)</label>
                                <div class="input-group input-group-sm">
                                    <div class="form-control bg-light d-flex flex-wrap align-items-center gap-1" id="formChemicalsBox" style="min-height: 31px;">
                                        <span class="text-muted small">Memuat bahan dari FORM Analisis...</span>
                                    </div>
                                    <button type="button" id="btnAddExtraChem" class="btn btn-primary fw-bold" title="Tambah Bahan Kimia Tambahan (Opsional — Otomatis Masuk Invoice)">
                                        <i class="bi bi-plus-lg"></i> + Tambah Bahan
                                    </button>
                                </div>
                                <small class="text-muted" style="font-size: 0.72rem;">Klik tombol <strong>+</strong> jika ada pemakaian bahan kimia tambahan (otomatis menambah tagihan Invoice).</small>
                            </div>

                            <!-- Container Baris Tambahan Bahan Kimia (+) -->
                            <div class="col-12 d-none" id="extraChemWrap">
                                <div class="p-3 rounded-3 border border-primary bg-primary bg-opacity-10">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold small text-primary"><i class="bi bi-eyedropper me-1"></i>Tambahan Bahan Kimia Opsional (Otomatis Masuk Invoice)</span>
                                        <span class="badge bg-primary font-mono" id="extraChemTotalBadge">Tambahan: Rp 0</span>
                                    </div>
                                    <div id="extraChemRows" class="d-flex flex-column gap-2"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-soil btn-sm fw-bold">
                            <i class="bi bi-check-lg me-1"></i> Simpan Entri Logbook
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const regSelect = document.getElementById('logRegSelect');
        const formChemBox = document.getElementById('formChemicalsBox');
        const regChemMap = @json($registrationChemicalsMap ?? []);

        const chemicals = @json($chemicalsJs ?? []);

        function renderFormChemicals() {
            if (!regSelect || !formChemBox) return;
            const regId = regSelect.value;
            const list = regChemMap[regId] || [];
            if (list.length === 0) {
                formChemBox.innerHTML = '<span class="text-muted small">Tidak ada bahan kimia tercatat di FORM Analisis.</span>';
                return;
            }
            formChemBox.innerHTML = list.map(item =>
                `<span class="badge bg-success bg-opacity-15 text-success border border-success">${item.name}: ${item.quantity} ${item.unit}</span>`
            ).join(' ');
        }

        if (regSelect) {
            regSelect.addEventListener('change', renderFormChemicals);
            renderFormChemicals();
        }

        const btnAdd = document.getElementById('btnAddExtraChem');
        const wrap = document.getElementById('extraChemWrap');
        const rowsEl = document.getElementById('extraChemRows');
        const totalBadge = document.getElementById('extraChemTotalBadge');
        let idx = 0;

        function recalcTotal() {
            let sum = 0;
            rowsEl.querySelectorAll('.extra-chem-row').forEach(row => {
                const sel = row.querySelector('.extra-chem-select');
                const qtyInput = row.querySelector('.extra-chem-qty');
                const subEl = row.querySelector('.extra-chem-sub');
                const opt = sel.options[sel.selectedIndex];
                const price = opt && opt.dataset.price ? parseFloat(opt.dataset.price) : 0;
                const qty = parseFloat(qtyInput.value || '0');
                const sub = (price > 0 && qty > 0) ? (price * qty) : 0;
                sum += sub;
                subEl.textContent = 'Rp ' + Math.round(sub).toLocaleString('id-ID');
            });
            totalBadge.textContent = 'Tambahan: Rp ' + Math.round(sum).toLocaleString('id-ID');
            wrap.classList.toggle('d-none', rowsEl.children.length === 0);
        }

        if (btnAdd && rowsEl) {
            btnAdd.addEventListener('click', function () {
                const i = idx++;
                const optionsHtml = '<option value="">-- Pilih Bahan Tambahan --</option>' + chemicals.map(c =>
                    `<option value="${c.id}" data-price="${c.price}" data-unit="${c.unit}">[${c.code}] ${c.name} (Stok: ${c.stock} ${c.unit} · Rp ${Math.round(c.price).toLocaleString('id-ID')}/${c.unit})</option>`
                ).join('');

                const row = document.createElement('div');
                row.className = 'row g-2 align-items-center extra-chem-row';
                row.innerHTML = `
                    <div class="col-md-6">
                        <select name="extra_chemicals[${i}][chemical_id]" class="form-select form-select-sm extra-chem-select" required>${optionsHtml}</select>
                    </div>
                    <div class="col-md-3">
                        <input type="number" step="0.01" min="0.01" name="extra_chemicals[${i}][quantity]" class="form-control form-control-sm extra-chem-qty" placeholder="Qty tambahan" value="1" required>
                    </div>
                    <div class="col-md-2 font-mono fw-bold small text-primary extra-chem-sub">Rp 0</div>
                    <div class="col-md-1 text-end">
                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-extra"><i class="bi bi-x-lg"></i></button>
                    </div>
                `;
                row.querySelector('.extra-chem-select').addEventListener('change', recalcTotal);
                row.querySelector('.extra-chem-qty').addEventListener('input', recalcTotal);
                row.querySelector('.btn-remove-extra').addEventListener('click', function () {
                    row.remove();
                    recalcTotal();
                });
                rowsEl.appendChild(row);
                recalcTotal();
            });
        }
    })();
</script>
@if($errors->any())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('createLogbookModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(modalEl).show();
        }
    });
</script>
@endif
@endpush
