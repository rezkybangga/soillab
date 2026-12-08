@extends('layouts.app')

@section('title', 'Profil Saya')
@section('header_title', 'Profil Pengguna & Foto Profil')
@section('header_subtitle', 'Kelola foto profil, biodata, dan keamanan akun untuk semua level pengguna SoilLab')

@section('content')
<div class="row g-4">
    <!-- Kartu Foto Profil (Semua Level User) -->
    <div class="col-lg-4">
        <div class="card text-center h-100 animate-rise">
            <div class="card-header"><i class="bi bi-person-badge-fill text-success me-2"></i>Foto Profil Saya</div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center p-4">
                <div class="position-relative mb-3">
                    @if($user->hasProfilePhoto())
                        <img src="{{ $user->profilePhotoUrl() }}" alt="{{ $user->name }}" id="profileAvatarPreview"
                            class="rounded-circle shadow border border-3 border-success object-fit-cover"
                            style="width: 148px; height: 148px;">
                    @else
                        <div id="profileAvatarPlaceholder"
                            class="rounded-circle bg-success bg-gradient text-white d-flex align-items-center justify-content-center shadow fw-bold"
                            style="width: 148px; height: 148px; font-size: 3rem;">
                            {{ $user->initials() }}
                        </div>
                        <img src="" alt="Preview" id="profileAvatarPreview"
                            class="rounded-circle shadow border border-3 border-success object-fit-cover d-none"
                            style="width: 148px; height: 148px;">
                    @endif
                </div>

                <h5 class="fw-bold mb-1">{{ $user->name }}</h5>
                <span class="badge bg-success bg-opacity-15 text-success mb-2">{{ $user->roleLabel() }}</span>
                <div class="small text-muted mb-3">{{ $user->university }} &middot; {{ $user->prodi }}</div>

                <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="w-100">
                    @csrf
                    <div class="mb-2">
                        <input type="file" name="profile_photo" id="quickPhotoInput" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" required>
                    </div>
                    <button type="submit" class="btn btn-soil btn-sm w-100 fw-bold">
                        <i class="bi bi-cloud-arrow-up-fill me-1"></i> Unggah / Ganti Foto
                    </button>
                </form>

                @if($user->hasProfilePhoto())
                    <form method="POST" action="{{ route('profile.photo.delete') }}" class="w-100 mt-2" onsubmit="return confirm('Hapus foto profil ini?')">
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

    <!-- Form Biodata & Ubah Password -->
    <div class="col-lg-8">
        <div class="card mb-4 animate-rise">
            <div class="card-header"><i class="bi bi-pencil-square text-primary me-2"></i>Biodata Pengguna</div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Username (Tetap)</label>
                            <input type="text" class="form-control bg-light font-mono" value="{{ $user->username }}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email (Tetap)</label>
                            <input type="email" class="form-control bg-light" value="{{ $user->email }}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">NIM / NIP</label>
                            <input type="text" name="nim_nip" class="form-control" value="{{ old('nim_nip', $user->nim_nip) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Universitas / Instansi</label>
                            <input type="text" name="university" class="form-control" value="{{ old('university', $user->university) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Program Studi</label>
                            <input type="text" name="prodi" class="form-control" value="{{ old('prodi', $user->prodi) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ganti Foto Sekaligus (Opsional)</label>
                            <input type="file" name="profile_photo" id="biodataPhotoInput" class="form-control" accept="image/jpeg,image/png,image/webp">
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary fw-bold">
                            <i class="bi bi-save me-1"></i> Simpan Biodata
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card animate-rise">
            <div class="card-header"><i class="bi bi-shield-lock-fill text-warning me-2"></i>Ubah Password</div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.password.update') }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Password Saat Ini</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Password Baru</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-outline-dark fw-semibold">Perbarui Password</button>
                    </div>
                </form>
            </div>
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
@endpush
