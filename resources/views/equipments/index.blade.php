@extends('layouts.app')

@section('title', 'Aset Alat Lab')
@section('header_title', 'Master Aset Alat Laboratorium Ilmu Tanah')
@section('header_subtitle', 'Daftar peralatan yang tersedia di lab beserta kondisi, foto dokumentasi, dan nilai penggantiannya')

@section('content')
@php $canManage = auth()->user()?->canManageLabData(); @endphp

@if($canManage)
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="small text-muted">Kelola daftar aset alat laboratorium beserta kondisi, foto dokumentasi, dan nilai penggantiannya.</div>
    <button type="button" class="btn btn-soil btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#createEquipmentModal">
        <i class="bi bi-plus-circle me-1"></i> Tambah Alat Baru
    </button>
</div>
@endif

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari kode, nama alat, kategori, atau lokasi...">
            </div>
            <div class="col-md-4">
                <select name="condition" class="form-select form-select-sm">
                    <option value="">-- Semua Kondisi --</option>
                    @foreach($conditions as $key => $label)
                        <option value="{{ $key }}" {{ request('condition') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-outline-success w-100">Filter</button>
                <a href="{{ route('equipments.index') }}" class="btn btn-sm btn-light border">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th style="width: 72px;">Foto</th>
                    <th>Kode</th>
                    <th>Nama Alat &amp; Kategori</th>
                    <th>Stok / Tersedia</th>
                    <th>Kondisi</th>
                    <th>Lokasi</th>
                    <th>Nilai Penggantian</th>
                    @if($canManage)
                        <th class="text-end">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($equipments as $eq)
                    <tr>
                        <td>
                            @if($eq->hasPhoto())
                                <img
                                    src="{{ $eq->photoUrl() }}"
                                    alt="Foto {{ $eq->name }}"
                                    class="rounded border object-fit-cover shadow-sm"
                                    style="width: 56px; height: 56px; cursor: pointer;"
                                    data-bs-toggle="modal"
                                    data-bs-target="#photoEqModal{{ $eq->id }}"
                                    title="Klik untuk perbesar foto"
                                >
                            @else
                                <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted" style="width: 56px; height: 56px;" title="Belum ada foto">
                                    <i class="bi bi-image fs-5"></i>
                                </div>
                            @endif
                        </td>
                        <td class="font-mono fw-bold text-success">{{ $eq->code }}</td>
                        <td>
                            <div class="fw-semibold">{{ $eq->name }}</div>
                            <small class="text-muted">{{ $eq->category }}</small>
                        </td>
                        <td><strong>{{ $eq->available_qty }}</strong> / {{ $eq->quantity }} unit</td>
                        <td><span class="badge bg-{{ $eq->conditionBadge() }}">{{ $eq->conditionLabel() }}</span></td>
                        <td>{{ $eq->location ?? '-' }}</td>
                        <td class="font-mono">Rp {{ number_format((float)$eq->replacement_cost, 0, ',', '.') }}</td>
                        @if($canManage)
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary py-0" data-bs-toggle="modal" data-bs-target="#editEqModal{{ $eq->id }}">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                                <form method="POST" action="{{ route('equipments.destroy', $eq) }}" class="d-inline" onsubmit="return confirm('Hapus aset alat {{ $eq->name }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data aset alat laboratorium.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($equipments->hasPages())
        <div class="card-footer bg-white">{{ $equipments->links() }}</div>
    @endif
</div>

@foreach($equipments as $eq)
    @if($eq->hasPhoto())
        <div class="modal fade" id="photoEqModal{{ $eq->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-md">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold">{{ $eq->code }} &mdash; {{ $eq->name }}</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-center bg-light">
                        <img src="{{ $eq->photoUrl() }}" alt="Foto {{ $eq->name }}" class="img-fluid rounded border shadow-sm" style="max-height: 440px;">
                    </div>
                </div>
            </div>
        </div>
    @endif
@endforeach

@if($canManage)
    @foreach($equipments as $eq)
        <div class="modal fade" id="editEqModal{{ $eq->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form method="POST" action="{{ route('equipments.update', $eq) }}" enctype="multipart/form-data">
                        @csrf @method('PUT')
                        <div class="modal-header">
                            <h6 class="modal-title fw-bold">Edit Aset Alat: {{ $eq->code }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Kode</label>
                                    <input type="text" name="code" class="form-control form-control-sm" value="{{ $eq->code }}" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold">Nama Alat</label>
                                    <input type="text" name="name" class="form-control form-control-sm" value="{{ $eq->name }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Kategori</label>
                                    <input type="text" name="category" class="form-control form-control-sm" value="{{ $eq->category }}" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Total Unit</label>
                                    <input type="number" min="1" name="quantity" class="form-control form-control-sm" value="{{ $eq->quantity }}" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Tersedia</label>
                                    <input type="number" min="0" name="available_qty" class="form-control form-control-sm" value="{{ $eq->available_qty }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Kondisi</label>
                                    <select name="condition" class="form-select form-select-sm" required>
                                        @foreach($conditions as $key => $label)
                                            <option value="{{ $key }}" {{ $eq->condition === $key ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Lokasi</label>
                                    <input type="text" name="location" class="form-control form-control-sm" value="{{ $eq->location }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Nilai Penggantian / Denda (Rp)</label>
                                    <input type="number" min="0" name="replacement_cost" class="form-control form-control-sm" value="{{ (float)$eq->replacement_cost }}" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Foto Dokumentasi Alat (Opsional)</label>
                                    <div class="d-flex flex-wrap align-items-center gap-3">
                                        @if($eq->hasPhoto())
                                            <img src="{{ $eq->photoUrl() }}" alt="Foto {{ $eq->name }}" class="rounded border object-fit-cover" style="width: 72px; height: 72px;">
                                        @endif
                                        <div class="flex-grow-1">
                                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm">
                                            <small class="text-muted">Unggah gambar baru (JPG/PNG/WEBP, maks 2 MB) untuk mengganti foto.</small>
                                            @if($eq->hasPhoto())
                                                <div class="form-check mt-1">
                                                    <input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="removeEqPhoto{{ $eq->id }}">
                                                    <label class="form-check-label small text-danger" for="removeEqPhoto{{ $eq->id }}">Hapus foto saat ini</label>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Catatan</label>
                                    <textarea name="notes" rows="2" class="form-control form-control-sm">{{ $eq->notes }}</textarea>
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

    <!-- Modal Tambah Aset Alat Laboratorium -->
    <div class="modal fade" id="createEquipmentModal" tabindex="-1" aria-labelledby="createEquipmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('equipments.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold" id="createEquipmentModalLabel">
                            <i class="bi bi-plus-circle text-success me-2"></i>Tambah Aset Alat Laboratorium
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kode Alat</label>
                                <input type="text" name="code" class="form-control form-control-sm" value="{{ old('code') }}" placeholder="ALT-01" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Nama Peralatan</label>
                                <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}" placeholder="Contoh: Spektrofotometer UV-Vis" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kategori</label>
                                <input type="text" name="category" class="form-control form-control-sm" value="{{ old('category', 'Instrumen Analitik') }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Total Unit</label>
                                <input type="number" min="1" name="quantity" class="form-control form-control-sm" value="{{ old('quantity', 1) }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Tersedia</label>
                                <input type="number" min="0" name="available_qty" class="form-control form-control-sm" value="{{ old('available_qty', 1) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kondisi Saat Ini</label>
                                <select name="condition" class="form-select form-select-sm" required>
                                    @foreach($conditions as $key => $label)
                                        <option value="{{ $key }}" {{ old('condition', 'baik') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Lokasi Penyimpanan</label>
                                <input type="text" name="location" class="form-control form-control-sm" value="{{ old('location') }}" placeholder="Meja Instrumen A1">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nilai Penggantian / Denda (Rp)</label>
                                <input type="number" min="0" name="replacement_cost" class="form-control form-control-sm" value="{{ old('replacement_cost', 500000) }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Foto Alat (Opsional)</label>
                                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm">
                                <div class="text-muted" style="font-size: 0.72rem;">Format JPG/PNG/WEBP, maksimal 2 MB</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Catatan</label>
                                <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Keterangan kalibrasi/kelengkapan">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-soil btn-sm fw-bold">
                            <i class="bi bi-check-lg me-1"></i> Simpan Alat
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.soillabAttachImageCompressor === 'function') {
            document.querySelectorAll('input[type="file"][name="photo"]').forEach(function (el) {
                window.soillabAttachImageCompressor(el, 800, 0.82);
            });
        }
    });
</script>
@if($canManage && $errors->any())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('createEquipmentModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(modalEl).show();
        }
    });
</script>
@endif
@endpush
