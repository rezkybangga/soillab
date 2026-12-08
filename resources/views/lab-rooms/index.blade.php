@extends('layouts.app')

@section('title', 'Master Ruang Lab')
@section('header_title', 'Master Ruang Laboratorium Ilmu Tanah')
@section('header_subtitle', 'Kelola daftar ruang praktikum/pengujian yang dapat dipilih mahasiswa saat pendaftaran lab')

@section('content')
@php $canManage = auth()->user()?->canManageLabData(); @endphp

@if($canManage)
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="small text-muted">Mahasiswa memilih salah satu ruang lab aktif saat mengisi formulir Daftar &amp; Analisa.</div>
    <button type="button" class="btn btn-soil btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#createRoomModal">
        <i class="bi bi-plus-circle me-1"></i> Tambah Ruang Lab
    </button>
</div>
@endif

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Ruang Laboratorium</th>
                    <th>Kapasitas</th>
                    <th>Lokasi</th>
                    <th>Digunakan</th>
                    <th>Status</th>
                    @if($canManage)
                        <th class="text-end">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($rooms as $room)
                    <tr>
                        <td class="font-mono fw-bold text-success">{{ $room->code }}</td>
                        <td>
                            <div class="fw-semibold">{{ $room->name }}</div>
                            @if($room->description)
                                <small class="text-muted">{{ $room->description }}</small>
                            @endif
                        </td>
                        <td>{{ $room->capacity }} orang</td>
                        <td>{{ $room->location ?? '-' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $room->registrations_count }} pendaftar</span></td>
                        <td>
                            <span class="badge {{ $room->is_active ? 'bg-success' : 'bg-secondary' }}">
                                {{ $room->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        @if($canManage)
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary py-0" data-bs-toggle="modal" data-bs-target="#editRoomModal{{ $room->id }}">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                                <form method="POST" action="{{ route('lab-rooms.destroy', $room) }}" class="d-inline" onsubmit="return confirm('Hapus ruang {{ $room->name }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data ruang laboratorium.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($canManage)
    @foreach($rooms as $room)
        <div class="modal fade" id="editRoomModal{{ $room->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('lab-rooms.update', $room) }}">
                        @csrf @method('PUT')
                        <div class="modal-header">
                            <h6 class="modal-title fw-bold">Edit Ruang Lab: {{ $room->code }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Kode Ruang</label>
                                    <input type="text" name="code" class="form-control form-control-sm" value="{{ $room->code }}" required>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label small fw-semibold">Nama Ruang Lab</label>
                                    <input type="text" name="name" class="form-control form-control-sm" value="{{ $room->name }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Kapasitas (Orang)</label>
                                    <input type="number" min="1" name="capacity" class="form-control form-control-sm" value="{{ $room->capacity }}" required>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label small fw-semibold">Lokasi</label>
                                    <input type="text" name="location" class="form-control form-control-sm" value="{{ $room->location }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Keterangan</label>
                                    <textarea name="description" rows="2" class="form-control form-control-sm">{{ $room->description }}</textarea>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="roomActive{{ $room->id }}" {{ $room->is_active ? 'checked' : '' }}>
                                        <label class="form-check-label small fw-semibold" for="roomActive{{ $room->id }}">Ruang Aktif (tampilkan di formulir daftar mahasiswa)</label>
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

    <!-- Modal Tambah Ruang Lab -->
    <div class="modal fade" id="createRoomModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('lab-rooms.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold"><i class="bi bi-door-open-fill text-success me-2"></i>Tambah Ruang Lab Baru</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kode Ruang</label>
                                <input type="text" name="code" class="form-control form-control-sm" value="{{ old('code') }}" placeholder="RL-04" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Nama Ruang Lab</label>
                                <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}" placeholder="Ruang Lab 4 — Instrumen Lanjut" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kapasitas (Orang)</label>
                                <input type="number" min="1" name="capacity" class="form-control form-control-sm" value="{{ old('capacity', 10) }}" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Lokasi</label>
                                <input type="text" name="location" class="form-control form-control-sm" value="{{ old('location') }}" placeholder="Gedung Lab Ilmu Tanah Lt. 2">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Keterangan</label>
                                <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Fungsi/fasilitas ruang lab...">{{ old('description') }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-soil btn-sm fw-bold">
                            <i class="bi bi-check-lg me-1"></i> Simpan Ruang Lab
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
        const modalEl = document.getElementById('createRoomModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(modalEl).show();
        }
    });
</script>
@endif
@endpush
