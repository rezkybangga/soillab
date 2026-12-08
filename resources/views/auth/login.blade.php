<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — SoilLab Laboratorium Ilmu Tanah UNEJ</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --emerald-950: #06281c;
            --emerald-900: #0a3d2a;
            --emerald-800: #0f563b;
            --emerald-700: #146c43;
            --emerald-600: #198754;
            --gold-accent: #f2c94c;
            --slate-900: #0f172a;
            --slate-600: #475569;
            --slate-400: #94a3b8;
            --slate-200: #e2e8f0;
            --bg-canvas: #f1f5f3;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            min-height: 100vh;
            margin: 0;
            background:
                radial-gradient(circle at 12% 18%, rgba(25, 135, 84, 0.14), transparent 42%),
                radial-gradient(circle at 88% 82%, rgba(242, 201, 76, 0.15), transparent 40%),
                var(--bg-canvas);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            color: var(--slate-900);
        }

        .login-shell {
            width: 100%;
            max-width: 1020px;
            background: #ffffff;
            border-radius: 26px;
            overflow: hidden;
            box-shadow:
                0 25px 60px -15px rgba(6, 40, 28, 0.18),
                0 8px 24px -8px rgba(15, 23, 42, 0.08);
            border: 1px solid rgba(15, 86, 59, 0.08);
            animation: cardReveal 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes cardReveal {
            from {
                opacity: 0;
                transform: translateY(18px) scale(0.985);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .brand-panel {
            position: relative;
            background: linear-gradient(145deg, var(--emerald-950) 0%, var(--emerald-800) 58%, var(--emerald-700) 100%);
            color: #ffffff;
            padding: 3rem 2.75rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        /* Subtle topographic contour lines */
        .brand-panel::before {
            content: '';
            position: absolute;
            inset: -40%;
            background-image:
                radial-gradient(circle at 30% 25%, rgba(255, 255, 255, 0.07) 0%, transparent 45%),
                repeating-radial-gradient(
                    circle at 80% 90%,
                    transparent 0,
                    transparent 26px,
                    rgba(255, 255, 255, 0.045) 27px,
                    transparent 28px
                );
            pointer-events: none;
        }

        .brand-panel-content {
            position: relative;
            z-index: 1;
        }

        .unej-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.9rem;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 18px;
            padding: 0.7rem 1rem;
            margin-bottom: 2.25rem;
        }

        .unej-logo-frame {
            width: 54px;
            height: 54px;
            background: #ffffff;
            border-radius: 14px;
            padding: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.18);
            flex-shrink: 0;
        }

        .unej-logo-frame img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--gold-accent);
            margin-bottom: 0.75rem;
        }

        .brand-title {
            font-size: 2.05rem;
            font-weight: 800;
            line-height: 1.18;
            letter-spacing: -0.02em;
            margin-bottom: 0.9rem;
        }

        .brand-subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.94rem;
            line-height: 1.65;
            margin-bottom: 2rem;
        }

        .feature-pills {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .feature-pill {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.68rem 0.95rem;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.11);
            font-size: 0.86rem;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.93);
        }

        .feature-pill i {
            color: var(--gold-accent);
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .brand-footer {
            position: relative;
            z-index: 1;
            margin-top: 2.25rem;
            padding-top: 1.25rem;
            border-top: 1px solid rgba(255, 255, 255, 0.14);
            font-size: 0.78rem;
            color: rgba(255, 255, 255, 0.68);
        }

        .form-panel {
            padding: 3.1rem 2.9rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #ffffff;
        }

        .mobile-brand-header {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            margin-bottom: 1.75rem;
            padding-bottom: 1.1rem;
            border-bottom: 1px solid var(--slate-200);
        }

        .mobile-brand-header img {
            width: 48px;
            height: 48px;
            object-fit: contain;
        }

        .form-heading {
            font-size: 1.65rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--slate-900);
            margin-bottom: 0.35rem;
        }

        .form-subheading {
            color: var(--slate-600);
            font-size: 0.92rem;
            margin-bottom: 1.75rem;
        }

        .field-label {
            font-size: 0.83rem;
            font-weight: 600;
            color: var(--slate-900);
            margin-bottom: 0.45rem;
        }

        .input-shell {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-shell .leading-icon {
            position: absolute;
            left: 1rem;
            color: var(--slate-400);
            font-size: 1.05rem;
            pointer-events: none;
            transition: color 0.2s ease;
        }

        .input-shell .form-control {
            height: 48px;
            padding-left: 2.75rem;
            padding-right: 2.85rem;
            border-radius: 12px;
            border: 1.5px solid var(--slate-200);
            background-color: #f8fafc;
            font-size: 0.94rem;
            color: var(--slate-900);
            transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
        }

        .input-shell .form-control:focus {
            background-color: #ffffff;
            border-color: var(--emerald-600);
            box-shadow: 0 0 0 4px rgba(25, 135, 84, 0.14);
        }

        .input-shell:focus-within .leading-icon {
            color: var(--emerald-700);
        }

        .toggle-password-btn {
            position: absolute;
            right: 0.55rem;
            width: 36px;
            height: 36px;
            border: none;
            background: transparent;
            color: var(--slate-600);
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .toggle-password-btn:hover {
            background-color: rgba(15, 23, 42, 0.06);
            color: var(--slate-900);
        }

        .btn-login {
            height: 48px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--emerald-700) 0%, var(--emerald-600) 100%);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.96rem;
            letter-spacing: 0.01em;
            box-shadow: 0 10px 22px -8px rgba(20, 108, 67, 0.55);
            transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
        }

        .btn-login:hover {
            filter: brightness(1.04);
            transform: translateY(-1px);
            box-shadow: 0 14px 26px -8px rgba(20, 108, 67, 0.62);
            color: #ffffff;
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .register-box {
            margin-top: 1.75rem;
            padding-top: 1.35rem;
            border-top: 1px solid var(--slate-200);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            font-size: 0.88rem;
            color: var(--slate-600);
        }

        .register-link {
            color: var(--emerald-700);
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .register-link:hover {
            color: var(--emerald-900);
            text-decoration: underline;
        }

        .form-check-input:checked {
            background-color: var(--emerald-700);
            border-color: var(--emerald-700);
        }

        @media (max-width: 991.98px) {
            .form-panel {
                padding: 2.25rem 1.75rem;
            }
        }
    </style>
</head>
<body>
    <main class="login-shell">
        <div class="row g-0">
            <!-- Panel Identitas Universitas & Laboratorium -->
            <section class="col-lg-5 d-none d-lg-flex brand-panel">
                <div class="brand-panel-content">
                    <div class="unej-badge">
                        <div class="unej-logo-frame">
                            <img src="{{ asset('images/logo-unej.png') }}" alt="Logo Universitas Jember">
                        </div>
                        <div>
                            <div class="fw-bold text-white" style="font-size: 0.96rem; line-height: 1.2;">Universitas Jember</div>
                            <div class="text-white-50" style="font-size: 0.78rem;">Fakultas Pertanian &bull; Lab Ilmu Tanah</div>
                        </div>
                    </div>

                    <div class="brand-eyebrow">
                        <i class="bi bi-shield-check"></i>
                        <span>Portal Layanan Terpadu</span>
                    </div>

                    <h1 class="brand-title">SoilLab UNEJ</h1>
                    <p class="brand-subtitle">
                        Sistem Manajemen Layanan, Penjadwalan, Inventaris Bahan Kimia, Logbook Penggunaan Alat, dan Penagihan Laboratorium Ilmu Tanah.
                    </p>

                    <div class="feature-pills">
                        <div class="feature-pill">
                            <i class="bi bi-calendar2-check-fill"></i>
                            <span>Monitoring Jadwal &amp; Pengajuan Praktikum Lab</span>
                        </div>
                        <div class="feature-pill">
                            <i class="bi bi-eyedropper"></i>
                            <span>Pengujian Sampel Tanah &amp; Stok Bahan Kimia</span>
                        </div>
                        <div class="feature-pill">
                            <i class="bi bi-receipt-cutoff"></i>
                            <span>Logbook Aset Alat, Denda &amp; Invoice Terintegrasi</span>
                        </div>
                    </div>
                </div>

                <div class="brand-footer">
                    &copy; {{ date('Y') }} Laboratorium Ilmu Tanah &mdash; Universitas Jember
                </div>
            </section>

            <!-- Panel Formulir Login -->
            <section class="col-lg-7 form-panel">
                <div class="mobile-brand-header d-lg-none">
                    <img src="{{ asset('images/logo-unej.png') }}" alt="Logo Universitas Jember">
                    <div>
                        <div class="fw-bold text-dark lh-sm">SoilLab — Lab Ilmu Tanah</div>
                        <small class="text-muted">Universitas Jember</small>
                    </div>
                </div>

                <h2 class="form-heading">Masuk ke SoilLab</h2>
                <p class="form-subheading">Silakan masuk menggunakan akun terdaftar untuk mengakses layanan laboratorium.</p>

                @if(session('success'))
                    <div class="alert alert-success border-0 rounded-3 d-flex align-items-start gap-2 py-2.5 px-3 mb-3" role="alert">
                        <i class="bi bi-check-circle-fill mt-1"></i>
                        <div class="small">{{ session('success') }}</div>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger border-0 rounded-3 d-flex align-items-start gap-2 py-2.5 px-3 mb-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                        <div class="small">{{ $errors->first() }}</div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="login" class="field-label">Username atau Email</label>
                        <div class="input-shell">
                            <i class="bi bi-person leading-icon"></i>
                            <input
                                type="text"
                                id="login"
                                name="login"
                                class="form-control @error('login') is-invalid @enderror"
                                value="{{ old('login') }}"
                                placeholder="Masukkan username atau email"
                                autocomplete="username"
                                required
                                autofocus
                            >
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="field-label">Kata Sandi</label>
                        <div class="input-shell">
                            <i class="bi bi-lock leading-icon"></i>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                required
                            >
                            <button
                                type="button"
                                class="toggle-password-btn"
                                id="togglePasswordBtn"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                title="Tampilkan / sembunyikan kata sandi"
                            >
                                <i class="bi bi-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label small text-secondary" for="remember">
                                Ingat sesi saya di perangkat ini
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-login w-100 d-inline-flex align-items-center justify-content-center gap-2">
                        <span>Masuk Sekarang</span>
                        <i class="bi bi-arrow-right"></i>
                    </button>
                </form>

                <div class="register-box">
                    <span>Mahasiswa baru atau peneliti eksternal?</span>
                    <a href="{{ route('register') }}" class="register-link">
                        <span>Daftar Akun Baru</span>
                        <i class="bi bi-box-arrow-up-right small"></i>
                    </a>
                </div>
            </section>
        </div>
    </main>

    <script>
        (function () {
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const toggleIcon = document.getElementById('togglePasswordIcon');

            if (passwordInput && toggleBtn && toggleIcon) {
                toggleBtn.addEventListener('click', function () {
                    const isHidden = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isHidden ? 'text' : 'password');
                    toggleIcon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
                });
            }
        })();
    </script>
</body>
</html>
