@extends('layouts.app')

@section('title', 'Parameter & Tarif Uji')
@section('header_title', 'Master Parameter & Tarif Analisis Tanah')
@section('header_subtitle', 'Daftar parameter uji laboratorium beserta metode, bahan kimia standar, dan tarif resmi Program Studi')

@section('content')
@php
    $user = auth()->user();
    $canManage = $user?->canManageLabData();
@endphp

@if($canManage)
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="small text-muted">Kelola daftar parameter uji tanah, metode analisis, kebutuhan bahan kimia standar, dan tarif resmi laboratorium.</div>
    <button type="button" class="btn btn-soil btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#createParameterModal">
        <i class="bi bi-plus-circle me-1"></i> Buat Parameter
    </button>
</div>
@endif

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Parameter Uji</th>
                    <th>Metode Analisis</th>
                    <th>Bahan Kimia Standar</th>
                    <th>Satuan</th>
                    <th>Tarif / Sampel</th>
                    <th>Estimasi</th>
                    <th>Status</th>
                    @if($canManage)
                        <th class="text-end">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($parameters as $param)
                    <tr>
                        <td class="font-mono fw-bold text-success">{{ $param->code }}</td>
                        <td class="fw-semibold">{{ $param->name }}</td>
                        <td>{{ $param->method }}</td>
                        <td>
                            @forelse($param->chemicals as $pChem)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-1">
                                    {{ $pChem->name }} ({{ number_format((float)$pChem->pivot->default_quantity, 2, ',', '.') }} {{ $pChem->unit }})
                                </span>
                            @empty
                                <span class="text-muted">-</span>
                            @endforelse
                        </td>
                        <td>{{ $param->unit }}</td>
                        <td class="font-mono fw-bold">Rp {{ number_format((float)$param->price, 0, ',', '.') }}</td>
                        <td>{{ $param->estimated_days }} hari</td>
                        <td><span class="badge {{ $param->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $param->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        @if($canManage)
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary py-0"
                                    data-bs-toggle="modal" data-bs-target="#editParamModal{{ $param->id }}" title="Edit Parameter">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                                <form method="POST" action="{{ route('parameters.destroy', $param) }}" class="d-inline"
                                    onsubmit="return confirm('Yakin ingin menghapus parameter {{ $param->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0" title="Hapus Parameter">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($parameters->hasPages())
        <div class="card-footer bg-white">{{ $parameters->links() }}</div>
    @endif
</div>

@if($canManage)
    @foreach($parameters as $param)
        @php
            $attachedMap = $param->chemicals->keyBy('id');
        @endphp
        <div class="modal fade" id="editParamModal{{ $param->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <form method="POST" action="{{ route('parameters.update', $param) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="chemicals_submitted" value="1">
                        <div class="modal-header">
                            <h6 class="modal-title fw-bold">Edit Parameter Uji: {{ $param->code }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Kode</label>
                                    <input type="text" name="code" class="form-control form-control-sm" value="{{ $param->code }}" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold">Nama Parameter</label>
                                    <input type="text" name="name" class="form-control form-control-sm" value="{{ $param->name }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Satuan</label>
                                    <input type="text" name="unit" class="form-control form-control-sm" value="{{ $param->unit }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Metode Analisis</label>
                                    <input type="text" name="method" class="form-control form-control-sm" value="{{ $param->method }}" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Tarif (Rp)</label>
                                    <input type="number" name="price" class="form-control form-control-sm" value="{{ (float)$param->price }}" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Estimasi (Hari)</label>
                                    <input type="number" name="estimated_days" class="form-control form-control-sm" value="{{ $param->estimated_days }}" required>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="paramActive{{ $param->id }}" {{ $param->is_active ? 'checked' : '' }}>
                                        <label class="form-check-label small fw-semibold" for="paramActive{{ $param->id }}">Parameter Aktif (ditampilkan di FORM Analisis)</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold text-primary">
                                        <i class="bi bi-eyedropper me-1"></i>Bahan Kimia Standar per 1 Sampel (Otomatis Dimuat di FORM Analisis)
                                    </label>
                                    <div class="border rounded p-2 bg-light" style="max-height: 220px; overflow-y: auto;">
                                        @foreach($allChemicals as $chem)
                                            @php
                                                $attached = $attachedMap->get($chem->id);
                                                $defQty = $attached ? (float) $attached->pivot->default_quantity : 5;
                                            @endphp
                                            <div class="row g-2 align-items-center py-1 border-bottom border-white">
                                                <div class="col-7">
                                                    <div class="form-check mb-0">
                                                        <input type="hidden" name="chemicals[{{ $chem->id }}][chemical_id]" value="{{ $chem->id }}">
                                                        <input class="form-check-input" type="checkbox" name="chemicals[{{ $chem->id }}][selected]" value="1"
                                                            id="editParam{{ $param->id }}Chem{{ $chem->id }}" {{ $attached ? 'checked' : '' }}>
                                                        <label class="form-check-label small" for="editParam{{ $param->id }}Chem{{ $chem->id }}">
                                                            <strong>{{ $chem->code }}</strong> &mdash; {{ $chem->name }}
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="col-5">
                                                    <div class="input-group input-group-sm">
                                                        <input type="number" step="0.01" min="0.01" name="chemicals[{{ $chem->id }}][default_quantity]"
                                                            class="form-control form-control-sm" value="{{ $defQty }}">
                                                        <span class="input-group-text">{{ $chem->unit }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-sm btn-primary fw-bold">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    <!-- Modal Tambah Parameter Analisis Baru -->
    <div class="modal fade" id="createParameterModal" tabindex="-1" aria-labelledby="createParameterModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form method="POST" action="{{ route('parameters.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold" id="createParameterModalLabel">
                            <i class="bi bi-plus-circle text-success me-2"></i>Tambah Parameter Analisis Baru
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Kode</label>
                                <input type="text" name="code" class="form-control form-control-sm" value="{{ old('code') }}" placeholder="SL-EC" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Nama Parameter</label>
                                <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}" placeholder="Daya Hantar Listrik (DHL)" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Satuan</label>
                                <input type="text" name="unit" class="form-control form-control-sm" value="{{ old('unit') }}" placeholder="dS/m" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Metode Uji</label>
                                <input type="text" name="method" class="form-control form-control-sm" value="{{ old('method') }}" placeholder="EC Meter 1:5" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Tarif (Rp)</label>
                                <input type="number" name="price" class="form-control form-control-sm" value="{{ old('price', 40000) }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Estimasi (Hari)</label>
                                <input type="number" name="estimated_days" class="form-control form-control-sm" value="{{ old('estimated_days', 2) }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-primary">
                                    <i class="bi bi-eyedropper me-1"></i>Pilih Bahan Kimia yang Dibutuhkan per 1 Sampel (Opsional)
                                </label>
                                <div class="border rounded p-2 bg-light" style="max-height: 210px; overflow-y: auto;">
                                    @foreach($allChemicals as $chem)
                                        <div class="row g-2 align-items-center py-1 border-bottom border-white">
                                            <div class="col-7">
                                                <div class="form-check mb-0">
                                                    <input type="hidden" name="chemicals[{{ $chem->id }}][chemical_id]" value="{{ $chem->id }}">
                                                    <input class="form-check-input" type="checkbox" name="chemicals[{{ $chem->id }}][selected]" value="1"
                                                        id="createParamChem{{ $chem->id }}">
                                                    <label class="form-check-label small" for="createParamChem{{ $chem->id }}">
                                                        <strong>{{ $chem->code }}</strong> &mdash; {{ $chem->name }}
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-5">
                                                <div class="input-group input-group-sm">
                                                    <input type="number" step="0.01" min="0.01" name="chemicals[{{ $chem->id }}][default_quantity]"
                                                        class="form-control form-control-sm" value="5">
                                                    <span class="input-group-text">{{ $chem->unit }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-soil btn-sm fw-bold">
                            <i class="bi bi-check-lg me-1"></i> Simpan Parameter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
@if($canManage && $errors->any())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('createParameterModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(modalEl).show();
        }
    });
</script>
@endif
@endpush
