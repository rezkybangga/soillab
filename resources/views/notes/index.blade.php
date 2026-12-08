@extends('layouts.app')

@section('title', 'Catatan Pengguna')
@section('header_title', 'Catatan Pengguna & Log Aktivitas Sistem')
@section('header_subtitle', 'Pengumuman lab, peringatan stok/alat, catatan pribadi, serta rekam jejak persetujuan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="small text-muted">Menampilkan catatan pengguna, pengumuman, dan log aktivitas sistem.</div>
    <button type="button" class="btn btn-soil btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#createNoteModal">
        <i class="bi bi-plus-circle me-1"></i> Buat Catatan Baru
    </button>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari judul atau isi catatan...">
            </div>
            <div class="col-md-4">
                <select name="category" class="form-select form-select-sm">
                    <option value="">-- Semua Kategori --</option>
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" {{ request('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-outline-success w-100">Filter</button>
                <a href="{{ route('notes.index') }}" class="btn btn-sm btn-light border">Reset</a>
            </div>
        </form>
    </div>
</div>

@forelse($notes as $note)
    <div class="card mb-3 {{ $note->is_pinned ? 'border-warning' : '' }}">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <div>
                    @if($note->is_pinned)<i class="bi bi-pin-angle-fill text-danger me-1"></i>@endif
                    <strong class="fs-6">{{ $note->title }}</strong>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <span class="badge bg-{{ $note->priorityBadge() }}">{{ $note->categoryLabel() }}</span>
                    <form method="POST" action="{{ route('notes.pin', $note) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-light border py-0" title="Pin/Unpin"><i class="bi bi-pin-angle"></i></button>
                    </form>
                    @if(auth()->user()?->isAdmin() || $note->user_id === auth()->id())
                        <form method="POST" action="{{ route('notes.destroy', $note) }}" onsubmit="return confirm('Hapus catatan ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button>
                        </form>
                    @endif
                </div>
            </div>
            <p class="small text-dark mb-2">{{ $note->content }}</p>
            <small class="text-muted">
                <i class="bi bi-person me-1"></i>{{ $note->user?->name ?? 'Sistem' }} ({{ $note->user?->roleLabel() }}) &middot; {{ $note->created_at?->format('d/m/Y H:i') }} WIB
            </small>
        </div>
    </div>
@empty
    <div class="card"><div class="card-body text-center text-muted py-4">Belum ada catatan pengguna.</div></div>
@endforelse

@if($notes->hasPages())
    <div class="mt-3">{{ $notes->links() }}</div>
@endif

<!-- Modal Buat Catatan Baru -->
<div class="modal fade" id="createNoteModal" tabindex="-1" aria-labelledby="createNoteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('notes.store') }}">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold" id="createNoteModalLabel">
                        <i class="bi bi-plus-circle text-success me-2"></i>Buat Catatan Pengguna Baru
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Kategori</label>
                            <select name="category" class="form-select form-select-sm" required>
                                @foreach($categories as $key => $label)
                                    <option value="{{ $key }}" {{ old('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Prioritas</label>
                            <select name="priority" class="form-select form-select-sm" required>
                                <option value="normal" {{ old('priority', 'normal') === 'normal' ? 'selected' : '' }}>Normal</option>
                                <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>Tinggi</option>
                                <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>Mendesak (Urgent)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Judul Catatan</label>
                            <input type="text" name="title" class="form-control form-control-sm" value="{{ old('title') }}" placeholder="Masukkan judul catatan..." required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Isi Catatan</label>
                            <textarea name="content" rows="4" class="form-control form-control-sm" placeholder="Tulis detail catatan di sini..." required>{{ old('content') }}</textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_pinned" value="1" id="pinNote" {{ old('is_pinned') ? 'checked' : '' }}>
                                <label class="form-check-label small" for="pinNote">Sematkan di bagian atas (Pin)</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-soil btn-sm fw-bold">
                        <i class="bi bi-check-lg me-1"></i> Simpan Catatan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($errors->any())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('createNoteModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(modalEl).show();
        }
    });
</script>
@endif
@endpush
