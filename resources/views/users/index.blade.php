@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('header_title', 'Manajemen Pengguna & Hak Akses')
@section('header_subtitle', 'Kelola akun Admin, PLP, Kepala Lab, Ketua Program Studi, Bendahara, dan Mahasiswa')

@section('content')
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-person-plus-fill text-success me-2"></i>Tambah Pengguna Baru</div>
    <div class="card-body">
        <form method="POST" action="{{ route('users.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Nama Lengkap</label>
                <input type="text" name="name" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Username</label>
                <input type="text" name="username" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="email" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Role</label>
                <select name="role" class="form-select form-select-sm" required>
                    @foreach($roles as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Password</label>
                <input type="password" name="password" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">NIM / NIP</label>
                <input type="text" name="nim_nip" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Program Studi</label>
                <input type="text" name="prodi" class="form-control form-control-sm" value="Ilmu Tanah" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">No. HP</label>
                <input type="text" name="phone" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-sm btn-soil w-100 fw-bold">Tambah Pengguna</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Nama &amp; NIM/NIP</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Login Terakhir</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $u->name }}</div>
                            <small class="text-muted">{{ $u->nim_nip ?? '-' }} &middot; {{ $u->prodi }}</small>
                        </td>
                        <td class="font-mono fw-bold">{{ $u->username }}</td>
                        <td>{{ $u->email }}</td>
                        <td><span class="badge bg-success bg-opacity-15 text-success">{{ $u->roleLabel() }}</span></td>
                        <td>{{ $u->last_login_at?->format('d/m/Y H:i') ?? 'Belum pernah' }}</td>
                        <td><span class="badge {{ $u->is_active ? 'bg-success' : 'bg-danger' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="text-end">
                            @if($u->id !== auth()->id())
                                <form method="POST" action="{{ route('users.toggle', $u) }}">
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
@endsection
