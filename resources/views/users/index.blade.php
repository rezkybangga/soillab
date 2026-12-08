@extends('layouts.app')

@section('title', 'Pengguna & Approval Akun')
@section('header_title', 'Manajemen Pengguna & Approval Akun Mahasiswa')
@section('header_subtitle', 'Setujui pendaftaran akun mahasiswa baru (Admin/PLP) serta kelola hak akses pengguna')

@section('content')
@if($pendingUsers->isNotEmpty())
<div class="card border-warning mb-4 shadow-sm">
    <div class="card-header bg-warning bg-opacity-15 text-dark d-flex justify-content-between align-items-center">
        <span><i class="bi bi-person-check-fill text-warning me-2"></i>Akun Mahasiswa Menunggu Persetujuan ({{ $pendingUsers->count() }})</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Nama &amp; NIM</th>
                    <th>Username / Email</th>
                    <th>Universitas / Instansi &amp; Prodi</th>
                    <th>Tanggal Daftar</th>
                    <th class="text-end">Persetujuan (Approve)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pendingUsers as $pu)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($pu->hasProfilePhoto())
                                    <img src="{{ $pu->profilePhotoUrl() }}" alt="{{ $pu->name }}" class="rounded-circle object-fit-cover border" style="width: 34px; height: 34px;">
                                @else
                                    <span class="badge bg-success rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">{{ $pu->initials() }}</span>
                                @endif
                                <div>
                                    <div class="fw-bold">{{ $pu->name }}</div>
                                    <small class="text-muted">NIM: {{ $pu->nim_nip ?? '-' }} &middot; HP: {{ $pu->phone ?? '-' }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="font-mono fw-semibold">{{ $pu->username }}</div>
                            <small class="text-muted">{{ $pu->email }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold text-success">{{ $pu->university }}</div>
                            <small class="text-muted">{{ $pu->prodi }}</small>
                        </td>
                        <td>{{ $pu->created_at?->format('d/m/Y H:i') }} WIB</td>
                        <td class="text-end text-nowrap">
                            <form method="POST" action="{{ route('users.approve', $pu) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success fw-semibold">
                                    <i class="bi bi-check-circle me-1"></i> Setujui (Approve)
                                </button>
                            </form>
                            <form method="POST" action="{{ route('users.reject', $pu) }}" class="d-inline" onsubmit="return confirm('Tolak akun {{ $pu->name }}?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger">Tolak</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@if(auth()->user()?->isAdmin())
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="small text-muted">Kelola akun staf, dosen, dan persetujuan registrasi mahasiswa.</div>
    <button type="button" class="btn btn-soil btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#createUserModal">
        <i class="bi bi-person-plus-fill me-1"></i> Buat Pengguna Baru
    </button>
</div>
@endif

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Nama &amp; NIM/NIP</th>
                    <th>Universitas &amp; Prodi</th>
                    <th>Username / Email</th>
                    <th>Role</th>
                    <th>Status Approval</th>
                    <th>Status Akun</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($u->hasProfilePhoto())
                                    <img src="{{ $u->profilePhotoUrl() }}" alt="{{ $u->name }}" class="rounded-circle object-fit-cover border" style="width: 32px; height: 32px;">
                                @else
                                    <span class="badge bg-success bg-opacity-75 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">{{ $u->initials() }}</span>
                                @endif
                                <div>
                                    <div class="fw-semibold">{{ $u->name }}</div>
                                    <small class="text-muted">{{ $u->nim_nip ?? '-' }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $u->university }}</div>
                            <small class="text-muted">{{ $u->prodi }}</small>
                        </td>
                        <td>
                            <div class="font-mono fw-bold">{{ $u->username }}</div>
                            <small class="text-muted">{{ $u->email }}</small>
                        </td>
                        <td><span class="badge bg-success bg-opacity-15 text-success">{{ $u->roleLabel() }}</span></td>
                        <td>
                            @if($u->approval_status === 'approved')
                                <span class="badge bg-success">Disetujui</span>
                            @elseif($u->approval_status === 'pending')
                                <span class="badge bg-warning text-dark">Menunggu Approval</span>
                            @else
                                <span class="badge bg-danger">Ditolak</span>
                            @endif
                        </td>
                        <td><span class="badge {{ $u->is_active ? 'bg-success' : 'bg-danger' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="text-end text-nowrap">
                            @if($u->approval_status === 'pending')
                                <form method="POST" action="{{ route('users.approve', $u) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success py-0">Approve</button>
                                </form>
                            @elseif(auth()->user()?->isAdmin() && $u->id !== auth()->id())
                                <form method="POST" action="{{ route('users.toggle', $u) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary py-0">
                                        {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
        <div class="card-footer bg-white">{{ $users->links() }}</div>
    @endif
</div>

@if(auth()->user()?->isAdmin())
<!-- Modal Buat Pengguna Baru -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('users.store') }}">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold" id="createUserModalLabel">
                        <i class="bi bi-person-plus-fill text-success me-2"></i>Tambah Pengguna Baru (Admin)
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Username</label>
                            <input type="text" name="username" class="form-control form-control-sm" value="{{ old('username') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Role</label>
                            <select name="role" class="form-select form-select-sm" required>
                                @foreach($roles as $key => $label)
                                    <option value="{{ $key }}" {{ old('role') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Password</label>
                            <input type="password" name="password" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">NIM / NIP</label>
                            <input type="text" name="nim_nip" class="form-control form-control-sm" value="{{ old('nim_nip') }}">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Universitas / Instansi</label>
                            <input type="text" name="university" class="form-control form-control-sm" value="{{ old('university', 'Universitas Jember') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Program Studi</label>
                            <input type="text" name="prodi" class="form-control form-control-sm" value="{{ old('prodi', 'Ilmu Tanah') }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">No. HP</label>
                            <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone') }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-soil btn-sm fw-bold">
                        <i class="bi bi-check-lg me-1"></i> Tambah Pengguna
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
@if(auth()->user()?->isAdmin() && $errors->any())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('createUserModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(modalEl).show();
        }
    });
</script>
@endif
@endpush
