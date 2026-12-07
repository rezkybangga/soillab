@extends('layouts.app')

@section('title', 'Catatan Pengguna')
@section('header_title', 'Catatan Pengguna & Log Aktivitas Sistem')
@section('header_subtitle', 'Pengumuman lab, peringatan stok/alat, catatan pribadi, serta rekam jejak persetujuan')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle text-success me-2"></i>Buat Catatan Baru</div>
            <div class="card-body">
                <form method="POST" action="{{ route('notes.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <select name="category" class="form-select form-select-sm" required>
                            @foreach($categories as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Prioritas</label>
                        <select name="priority" class="form-select form-select-sm" required>
                            <option value="normal">Normal</option>
                            <option value="high">Tinggi</option>
                            <option value="urgent">Mendesak (Urgent)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Judul Catatan</label>
                        <input type="text" name="title" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Isi Catatan</label>
                        <textarea name="content" rows="4" class="form-control form-control-sm" required></textarea>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_pinned" value="1" id="pinNote">
                        <label class="form-check-label small" for="pinNote">Sematkan di bagian atas (Pin)</label>
                    </div>
                    <button type="submit" class="btn btn-soil btn-sm w-100 fw-bold">Simpan Catatan</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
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

        {{ $notes->links() }}
    </div>
</div>
@endsection
