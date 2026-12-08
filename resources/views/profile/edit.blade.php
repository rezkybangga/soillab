@extends('layouts.app')

@section('title', 'Profil Saya')
@section('header_title', 'Profil Pengguna & Biodata')
@section('header_subtitle', 'Informasi identitas akun, foto profil, dan pengaturan keamanan SoilLab')

@push('styles')
<style>
    .profile-hero-card {
        border: 1px solid rgba(15, 86, 59, 0.12);
        border-radius: 18px;
        overflow: hidden;
        background: #ffffff;
        box-shadow: 0 12px 30px -14px rgba(15, 23, 42, 0.14);
    }
    .profile-hero-banner {
        height: 112px;
        background: linear-gradient(135deg, #06281c 0%, #0f563b 55%, #198754 100%);
        position: relative;
        overflow: hidden;
    }
    .profile-hero-banner::after {
        content: '';
        position: absolute;
        inset: 0;
        background-image: radial-gradient(circle at 85% 25%, rgba(255, 255, 255, 0.16) 0%, transparent 45%),
                          repeating-radial-gradient(circle at 12% 110%, transparent 0, transparent 22px, rgba(255, 255, 255, 0.06) 23px, transparent 24px);
        pointer-events: none;
    }
    .profile-hero-avatar-wrap {
        margin-top: -54px;
        position: relative;
        z-index: 2;
    }
    .profile-photo-trigger {
        cursor: pointer;
        position: relative;
        display: inline-block;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    .profile-photo-trigger:hover {
        transform: scale(1.03);
    }
    .profile-photo-cam-badge {
        position: absolute;
        right: 4px;
        bottom: 4px;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #146c43;
        color: #ffffff;
        border: 2px solid #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
    }
    .profile-info-item {
        display: flex;
        align-items: center;
        gap: 0.9rem;
        padding: 0.9rem 1.25rem;
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.15s ease;
    }
    .profile-info-item:last-child {
        border-bottom: none;
    }
    .profile-info-item:hover {
        background-color: #f8fafc;
    }
    .profile-info-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #ecfdf5;
        color: #146c43;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }
    .profile-info-label {
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        font-weight: 600;
        margin-bottom: 0.1rem;
    }
    .profile-info-value {
        font-size: 0.95rem;
        font-weight: 600;
        color: #0f172a;
        word-break: break-word;
    }
</style>
@endpush

@section('content')
<!-- Kartu Hero Profil Modern -->
<div class="profile-hero-card mb-4 animate-rise">
    <div class="profile-hero-banner"></div>
    <div class="px-4 pb-4">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
            <div class="d-flex flex-wrap align-items-end gap-3">
                <div class="profile-hero-avatar-wrap">
                    <div class="profile-photo-trigger" role="button" data-bs-toggle="modal" data-bs-target="#photoProfileModal" title="Klik foto untuk ganti atau hapus foto">
                        @if($user->hasProfilePhoto())
                            <img src="{{ $user->profilePhotoUrl() }}" alt="{{ $user->name }}"
                                class="rounded-circle bg-white p-1 shadow border border-2 border-success object-fit-cover"
                                style="width: 108px; height: 108px;">
                        @else
                            <div class="rounded-circle bg-success bg-gradient text-white d-flex align-items-center justify-content-center shadow border border-4 border-white fw-bold"
                                style="width: 108px; height: 108px; font-size: 2.25rem;">
                                {{ $user->initials() }}
                            </div>
                        @endif
                        <span class="profile-photo-cam-badge" style="width: 30px; height: 30px; font-size: 0.78rem;">
                            <i class="bi bi-camera-fill"></i>
                        </span>
                    </div>
                </div>
                <div class="pt-2">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h4 class="fw-bold mb-0 text-dark">{{ $user->name }}</h4>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $user->roleLabel() }}</span>
                        <span class="badge {{ $user->is_active ? 'bg-success text-white' : 'bg-secondary text-white' }}">
                            {{ $user->is_active ? 'Akun Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="small text-muted">
                        <i class="bi bi-building me-1"></i>{{ $user->university }} &bull; {{ $user->prodi }}
                        <span class="mx-1">&middot;</span>
                        <span class="font-mono">{{ '@' . $user->username }}</span>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 pt-2">
                <button type="button" class="btn btn-soil btn-sm fw-bold px-3" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                    <i class="bi bi-pencil-square me-1"></i> Edit Profil
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                    <i class="bi bi-shield-lock me-1"></i> Ubah Password
                </button>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Kolom Kiri: Foto Profil & Status Akun -->
    <div class="col-lg-4">
        <div class="card text-center mb-4 animate-rise">
            <div class="card-header"><i class="bi bi-person-badge-fill text-success me-2"></i>Foto Profil Saya</div>
            <div class="card-body d-flex flex-column align-items-center p-4">
                <div class="profile-photo-trigger mb-2" role="button" data-bs-toggle="modal" data-bs-target="#photoProfileModal" title="Klik foto untuk unggah, ganti, atau hapus foto">
                    @if($user->hasProfilePhoto())
                        <img src="{{ $user->profilePhotoUrl() }}" alt="{{ $user->name }}"
                            class="rounded-circle shadow-sm border border-3 border-success object-fit-cover"
                            style="width: 156px; height: 156px;">
                    @else
                        <div class="rounded-circle bg-success bg-gradient text-white d-flex align-items-center justify-content-center shadow-sm fw-bold"
                            style="width: 156px; height: 156px; font-size: 3rem;">
                            {{ $user->initials() }}
                        </div>
                    @endif
                    <span class="profile-photo-cam-badge">
                        <i class="bi bi-camera-fill"></i>
                    </span>
                </div>
                <small class="text-muted">Klik foto untuk kelola foto profil</small>
            </div>
        </div>

        <div class="card animate-rise">
            <div class="card-header"><i class="bi bi-activity text-success me-2"></i>Ringkasan Akun</div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3">
                        <span class="text-muted">Status Verifikasi</span>
                        @if($user->approval_status === 'approved')
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Disetujui</span>
                        @elseif($user->approval_status === 'pending')
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Menunggu</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Ditolak</span>
                        @endif
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3">
                        <span class="text-muted">Login Terakhir</span>
                        <span class="fw-semibold text-dark">
                            {{ $user->last_login_at ? $user->last_login_at->format('d/m/Y H:i') . ' WIB' : '-' }}
                        </span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2.5 px-3">
                        <span class="text-muted">Terdaftar Sejak</span>
                        <span class="fw-semibold text-dark">{{ $user->created_at?->format('d M Y') ?? '-' }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: List Biodata Lengkap (Read-Only Modern) -->
    <div class="col-lg-8">
        <div class="card mb-4 animate-rise">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-person-lines-fill text-success me-2"></i>Biodata &amp; Informasi Profil</span>
                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                    <i class="bi bi-pencil me-1"></i> Edit Biodata
                </button>
            </div>
            <div class="card-body p-0">
                <div class="row g-0">
                    <div class="col-md-6">
                        <div class="profile-info-item">
                            <span class="profile-info-icon"><i class="bi bi-person-fill"></i></span>
                            <div>
                                <div class="profile-info-label">Nama Lengkap</div>
                                <div class="profile-info-value">{{ $user->name }}</div>
                            </div>
                        </div>
                        <div class="profile-info-item">
                            <span class="profile-info-icon"><i class="bi bi-at"></i></span>
                            <div>
                                <div class="profile-info-label">Username</div>
                                <div class="profile-info-value font-mono">{{ $user->username }}</div>
                            </div>
                        </div>
                        <div class="profile-info-item">
                            <span class="profile-info-icon"><i class="bi bi-envelope-fill"></i></span>
                            <div>
                                <div class="profile-info-label">Alamat Email</div>
                                <div class="profile-info-value">{{ $user->email }}</div>
                            </div>
                        </div>
                        <div class="profile-info-item">
                            <span class="profile-info-icon"><i class="bi bi-card-heading"></i></span>
                            <div>
                                <div class="profile-info-label">NIM / NIP</div>
                                <div class="profile-info-value font-mono">{{ $user->nim_nip ?: '-' }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 border-start-md">
                        <div class="profile-info-item">
                            <span class="profile-info-icon"><i class="bi bi-building-fill"></i></span>
                            <div>
                                <div class="profile-info-label">Universitas / Instansi</div>
                                <div class="profile-info-value">{{ $user->university }}</div>
                            </div>
                        </div>
                        <div class="profile-info-item">
                            <span class="profile-info-icon"><i class="bi bi-mortarboard-fill"></i></span>
                            <div>
                                <div class="profile-info-label">Program Studi</div>
                                <div class="profile-info-value">{{ $user->prodi }}</div>
                            </div>
                        </div>
                        <div class="profile-info-item">
                            <span class="profile-info-icon"><i class="bi bi-whatsapp"></i></span>
                            <div>
                                <div class="profile-info-label">No. HP / WhatsApp</div>
                                <div class="profile-info-value font-mono">{{ $user->phone ?: '-' }}</div>
                            </div>
                        </div>
                        <div class="profile-info-item">
                            <span class="profile-info-icon"><i class="bi bi-shield-check"></i></span>
                            <div>
                                <div class="profile-info-label">Peran / Level Akses</div>
                                <div class="profile-info-value">{{ $user->roleLabel() }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card animate-rise">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3 py-3 px-4">
                <div class="d-flex align-items-center gap-3">
                    <span class="profile-info-icon bg-warning-subtle text-warning-emphasis">
                        <i class="bi bi-shield-lock-fill"></i>
                    </span>
                    <div>
                        <div class="fw-bold text-dark">Keamanan &amp; Kata Sandi</div>
                        <div class="small text-muted">Jaga keamanan akun Anda dengan memperbarui kata sandi secara berkala.</div>
                    </div>
                </div>
                <button type="button" class="btn btn-outline-dark btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                    <i class="bi bi-key me-1"></i> Ubah Password
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pop-up Kelola Foto Profil -->
<div class="modal fade" id="photoProfileModal" tabindex="-1" aria-labelledby="photoProfileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="photoProfileModalLabel">
                    <i class="bi bi-camera-fill text-success me-2"></i>Kelola Foto Profil
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center p-4">
                <div class="d-flex justify-content-center mb-3">
                    @if($user->hasProfilePhoto())
                        <img src="{{ $user->profilePhotoUrl() }}" alt="{{ $user->name }}" id="profileAvatarPreview"
                            class="rounded-circle shadow-sm border border-3 border-success object-fit-cover"
                            style="width: 164px; height: 164px;">
                    @else
                        <div id="profileAvatarPlaceholder"
                            class="rounded-circle bg-success bg-gradient text-white d-flex align-items-center justify-content-center shadow-sm fw-bold"
                            style="width: 164px; height: 164px; font-size: 3rem;">
                            {{ $user->initials() }}
                        </div>
                        <img src="" alt="Preview" id="profileAvatarPreview"
                            class="rounded-circle shadow-sm border border-3 border-success object-fit-cover d-none"
                            style="width: 164px; height: 164px;">
                    @endif
                </div>

                <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="text-start">
                    @csrf
                    <div class="mb-3">
                        <label for="quickPhotoInput" class="form-label small fw-semibold">Pilih Foto Baru (JPG/PNG/WEBP, maks. 2 MB)</label>
                        <input type="file" name="profile_photo" id="quickPhotoInput" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" required>
                    </div>
                    <button type="submit" class="btn btn-soil btn-sm w-100 fw-bold">
                        <i class="bi bi-cloud-arrow-up-fill me-1"></i> Unggah / Ganti Foto
                    </button>
                </form>

                @if($user->hasProfilePhoto())
                    <form method="POST" action="{{ route('profile.photo.delete') }}" class="mt-2" onsubmit="return confirm('Hapus foto profil ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                            <i class="bi bi-trash me-1"></i> Hapus Foto
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal Pop-up Edit Profil Lengkap -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold" id="editProfileModalLabel">
                        <i class="bi bi-pencil-square text-success me-2"></i>Edit Profil &amp; Biodata Lengkap
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Username (Tetap)</label>
                            <input type="text" class="form-control form-control-sm bg-light font-mono" value="{{ $user->username }}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email (Tetap)</label>
                            <input type="email" class="form-control form-control-sm bg-light" value="{{ $user->email }}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">NIM / NIP</label>
                            <input type="text" name="nim_nip" class="form-control form-control-sm" value="{{ old('nim_nip', $user->nim_nip) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Universitas / Instansi</label>
                            <input type="text" name="university" class="form-control form-control-sm" value="{{ old('university', $user->university) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Program Studi</label>
                            <input type="text" name="prodi" class="form-control form-control-sm" value="{{ old('prodi', $user->prodi) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
                            <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone', $user->phone) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ganti Foto Sekaligus (Opsional)</label>
                            <input type="file" name="profile_photo" id="biodataPhotoInput" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-soil btn-sm fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Pop-up Ubah Password -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('profile.password.update') }}">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold" id="changePasswordModalLabel">
                        <i class="bi bi-shield-lock-fill text-warning me-2"></i>Ubah Kata Sandi Akun
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Password Saat Ini</label>
                            <input type="password" name="current_password" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Password Baru</label>
                            <input type="password" name="password" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" class="form-control form-control-sm" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark btn-sm fw-bold">
                        <i class="bi bi-check-lg me-1"></i> Perbarui Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const input = document.getElementById('quickPhotoInput');
        const biodataInput = document.getElementById('biodataPhotoInput');
        const preview = document.getElementById('profileAvatarPreview');
        const placeholder = document.getElementById('profileAvatarPlaceholder');

        function showPreview(dataUrl) {
            if (!preview) return;
            preview.src = dataUrl;
            preview.classList.remove('d-none');
            if (placeholder) placeholder.classList.add('d-none');
        }

        if (typeof window.soillabAttachImageCompressor === 'function') {
            window.soillabAttachImageCompressor(input, 360, 0.82, showPreview);
            window.soillabAttachImageCompressor(biodataInput, 360, 0.82, showPreview);
        } else if (input && preview) {
            input.addEventListener('change', function (e) {
                const file = e.target.files && e.target.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = function (ev) {
                    showPreview(ev.target.result);
                };
                reader.readAsDataURL(file);
            });
        }
    })();
</script>
@if($errors->hasAny(['current_password', 'password']))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('changePasswordModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(modalEl).show();
        }
    });
</script>
@elseif($errors->hasAny(['name', 'nim_nip', 'prodi', 'university', 'phone']))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('editProfileModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(modalEl).show();
        }
    });
</script>
@elseif($errors->has('profile_photo'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('photoProfileModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(modalEl).show();
        }
    });
</script>
@endif
@endpush
