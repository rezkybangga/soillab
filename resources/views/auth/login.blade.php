<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — SoilLab | Laboratorium Ilmu Tanah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #0f3d21 0%, #14532d 50%, #3f6212 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .login-card {
            max-width: 960px;
            width: 100%;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
            background: #fff;
        }
        .login-hero {
            background: linear-gradient(160deg, rgba(15, 61, 33, 0.96), rgba(22, 101, 52, 0.92));
            color: #ecfdf5;
            padding: 2.5rem;
        }
    </style>
</head>
<body>
<div class="login-card row g-0">
    <div class="col-lg-5 login-hero d-flex flex-column justify-content-between">
        <div>
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="rounded-3 bg-warning bg-gradient d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <i class="bi bi-moisture text-dark fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0 text-white">SoilLab</h3>
                    <small class="text-white-50">Laboratorium Ilmu Tanah</small>
                </div>
            </div>
            <h5 class="fw-bold mb-3">Sistem Layanan & Manajemen Laboratorium Ilmu Tanah</h5>
            <p class="small text-white-50 mb-4">
                Alur terpadu mulai dari pendaftaran mahasiswa, persetujuan PLP/Kepala Lab &amp; KPS, pengisian FORM Analisis, Logbook wajib, Invoice Prodi, Laporan Kondisi Alat, hingga Form Bebas Tanggungan (3 Paraf).
            </p>
            <div class="p-3 rounded-3 bg-white bg-opacity-10 border border-white border-opacity-10 small">
                <div class="fw-bold text-warning mb-2"><i class="bi bi-key-fill me-1"></i> Akun Akses Cepat (Password: <code>qwerty</code>)</div>
                <div class="row g-1" style="font-size: 0.78rem;">
                    <div class="col-6">Admin: <strong>admin</strong></div>
                    <div class="col-6">PLP: <strong>plp</strong></div>
                    <div class="col-6">Kepala Lab: <strong>kalab</strong></div>
                    <div class="col-6">KPS: <strong>kps</strong></div>
                    <div class="col-6">Bendahara: <strong>bendahara</strong></div>
                    <div class="col-6">Mahasiswa: <strong>mahasiswa1</strong></div>
                </div>
            </div>
        </div>
        <div class="small text-white-50 mt-4">
            &copy; {{ date('Y') }} SoilLab &middot; Program Studi Ilmu Tanah
        </div>
    </div>

    <div class="col-lg-7 p-4 p-md-5">
        <h4 class="fw-bold mb-1">Masuk ke SoilLab</h4>
        <p class="text-muted small mb-4">Gunakan username atau email Anda untuk mengakses dashboard laboratorium.</p>

        @if(session('success'))
            <div class="alert alert-success small">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger small">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            <div class="mb-3">
                <label for="login" class="form-label fw-semibold small">Username atau Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-person-fill"></i></span>
                    <input type="text" class="form-control" id="login" name="login" value="{{ old('login', 'admin') }}" placeholder="admin atau email@soillab.id" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold small">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small" for="remember">Ingat saya</label>
                </div>
                <a href="{{ route('register') }}" class="small text-success fw-semibold text-decoration-none">Daftar Akun Mahasiswa</a>
            </div>

            <button type="submit" class="btn btn-success w-100 py-2 fw-bold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Dashboard
            </button>
        </form>
    </div>
</div>
</body>
</html>
