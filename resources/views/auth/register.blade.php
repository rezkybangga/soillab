<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun Mahasiswa — SoilLab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        .avatar-preview-wrap {
            width: 84px;
            height: 84px;
            border-radius: 50%;
            border: 3px dashed #16a34a;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f0fdf4;
            flex-shrink: 0;
            transition: transform 0.25s ease;
        }
        .avatar-preview-wrap:hover {
            transform: scale(1.05);
        }
        .avatar-preview-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
</head>
<body class="bg-light d-flex align-items-center min-vh-100 py-4">
<div class="container" style="max-width: 640px;">
    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex align-items-center gap-3 mb-3">
                <img src="{{ asset('images/logo-unej.png') }}" alt="Logo Universitas Jember" style="width: 44px; height: 44px; object-fit: contain;">
                <div>
                    <h5 class="fw-bold mb-0">Registrasi Akun Mahasiswa SoilLab</h5>
                    <small class="text-muted">Laboratorium Ilmu Tanah — Universitas Jember &amp; Umum / Luar Kampus</small>
                </div>
            </div>

            <div class="alert alert-info small py-2 mb-3">
                <i class="bi bi-shield-lock me-1"></i>
                Setelah mendaftar, akun Anda wajib <strong>disetujui (Approve)</strong> oleh <strong>Admin atau PLP</strong> terlebih dahulu sebelum dapat login.
            </div>

            @if($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.post') }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <!-- Unggah Foto Profil Awal -->
                    <div class="col-12">
                        <div class="p-3 rounded-3 bg-light border d-flex align-items-center gap-3">
                            <div class="avatar-preview-wrap" id="regAvatarPreview">
                                <i class="bi bi-person-bounding-box text-success fs-2" id="regAvatarIcon"></i>
                                <img src="" alt="Preview Foto" id="regAvatarImg" class="d-none">
                            </div>
                            <div class="flex-grow-1">
                                <label for="regPhotoInput" class="form-label small fw-bold mb-1">Unggah Foto Profil (Opsional)</label>
                                <input type="file" name="profile_photo" id="regPhotoInput" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                <small class="text-muted d-block mt-1">Format JPG/PNG/WEBP, maks. 2 MB. Foto akan tampil di menu Profil Anda.</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Username</label>
                        <input type="text" name="username" class="form-control" value="{{ old('username') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">NIM / ID Peneliti</label>
                        <input type="text" name="nim_nip" class="form-control" value="{{ old('nim_nip') }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold">Asal Universitas / Instansi</label>
                        <select name="institution_type" id="regInstitutionType" class="form-select" required>
                            <option value="unej" {{ old('institution_type', 'unej') === 'unej' ? 'selected' : '' }}>Universitas Jember</option>
                            <option value="other" {{ old('institution_type') === 'other' ? 'selected' : '' }}>Universitas / Instansi Lain (Luar UNEJ)</option>
                        </select>
                    </div>

                    <div class="col-12 {{ old('institution_type') === 'other' ? '' : 'd-none' }}" id="regOtherUnivBox">
                        <label class="form-label small fw-semibold">Nama Universitas / Instansi Asal</label>
                        <input type="text" name="university_other" id="regUniversityOther" class="form-control" value="{{ old('university_other') }}" placeholder="Contoh: Universitas Brawijaya / Balai Penelitian Tanah">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Program Studi / Jurusan</label>
                        <input type="text" name="prodi" class="form-control" value="{{ old('prodi', 'Ilmu Tanah') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-success w-100 mt-4 fw-bold">Kirim Pendaftaran Akun</button>
                <div class="text-center mt-3">
                    <a href="{{ route('login') }}" class="small text-decoration-none">Sudah punya akun? Masuk di sini</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    (function () {
        const select = document.getElementById('regInstitutionType');
        const box = document.getElementById('regOtherUnivBox');
        const input = document.getElementById('regUniversityOther');
        function sync() {
            const isOther = select.value === 'other';
            box.classList.toggle('d-none', !isOther);
            input.required = isOther;
        }
        select.addEventListener('change', sync);
        sync();

        const photoInput = document.getElementById('regPhotoInput');
        const img = document.getElementById('regAvatarImg');
        const icon = document.getElementById('regAvatarIcon');
        if (photoInput && img && icon) {
            photoInput.addEventListener('change', function (e) {
                const file = e.target.files && e.target.files[0];
                if (!file || !file.type || !file.type.startsWith('image/')) return;

                const objectUrl = URL.createObjectURL(file);
                const imageObj = new Image();
                imageObj.onload = function () {
                    try {
                        const srcW = Math.max(1, imageObj.naturalWidth || imageObj.width);
                        const srcH = Math.max(1, imageObj.naturalHeight || imageObj.height);
                        const limit = 360;
                        const scale = Math.max(srcW, srcH) > limit ? (limit / Math.max(srcW, srcH)) : 1;
                        const dstW = Math.max(1, Math.round(srcW * scale));
                        const dstH = Math.max(1, Math.round(srcH * scale));

                        const canvas = document.createElement('canvas');
                        canvas.width = dstW;
                        canvas.height = dstH;
                        const ctx = canvas.getContext('2d');
                        if (!ctx) {
                            URL.revokeObjectURL(objectUrl);
                            return;
                        }
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(0, 0, dstW, dstH);
                        ctx.drawImage(imageObj, 0, 0, dstW, dstH);

                        img.src = canvas.toDataURL('image/jpeg', 0.82);
                        img.classList.remove('d-none');
                        icon.classList.add('d-none');

                        canvas.toBlob(function (blob) {
                            URL.revokeObjectURL(objectUrl);
                            if (!blob || typeof DataTransfer === 'undefined') return;
                            if (blob.size < file.size || scale < 1) {
                                const compressedName = (file.name || 'avatar').replace(/\.[^.]+$/, '') + '.jpg';
                                const compressedFile = new File([blob], compressedName, {
                                    type: 'image/jpeg',
                                    lastModified: Date.now()
                                });
                                const dt = new DataTransfer();
                                dt.items.add(compressedFile);
                                photoInput.files = dt.files;
                            }
                        }, 'image/jpeg', 0.82);
                    } catch (err) {
                        URL.revokeObjectURL(objectUrl);
                    }
                };
                imageObj.src = objectUrl;
            });
        }
    })();
</script>
</body>
</html>
