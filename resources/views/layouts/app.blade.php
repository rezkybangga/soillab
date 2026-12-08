@php
    $initialMetrics = app(\App\Services\SystemMetricsService::class)->getMetrics();
    $user = auth()->user();
    $pendingStudentCount = $user && $user->canManageLabData()
        ? \App\Models\User::where('approval_status', 'pending')->count()
        : 0;
    $unpaidFinesSidebarCount = $user && $user->canAccessFines()
        ? \App\Models\EquipmentFine::where('status', 'unpaid')->count()
        : 0;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SoilLab | Laboratorium Ilmu Tanah</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @livewireStyles

    <style>
        :root {
            --soil-primary: #14532d;
            --soil-primary-dark: #0f3d21;
            --soil-accent: #16a34a;
            --soil-earth: #854d0e;
            --soil-bg: #f4f6f4;
            --soil-card: #ffffff;
            --soil-border: #e2e8e4;
        }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: var(--soil-bg);
            color: #1e293b;
            font-size: 0.92rem;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        .soillab-wrapper {
            display: flex;
            min-height: 100vh;
        }
        .soillab-sidebar {
            width: 268px;
            background: linear-gradient(180deg, #0f3d21 0%, #14532d 55%, #194a2b 100%);
            color: #ecfdf5;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 20px rgba(15, 61, 33, 0.12);
            z-index: 1030;
        }
        .soillab-brand {
            padding: 1.15rem 1.25rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .soillab-brand-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, #22c55e, #ca8a04);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
        }
        .sidebar-section {
            font-size: 0.68rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: rgba(236, 253, 245, 0.55);
            padding: 0.95rem 1.25rem 0.35rem;
            font-weight: 700;
        }
        .soillab-nav .nav-link {
            color: rgba(236, 253, 245, 0.84);
            padding: 0.56rem 1rem;
            margin: 0.12rem 0.75rem;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 0.68rem;
            font-weight: 500;
            transition: all 0.16s ease;
        }
        .soillab-nav .nav-link:hover {
            background: rgba(255, 255, 255, 0.11);
            color: #ffffff;
        }
        .soillab-nav .nav-link.active {
            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;
            font-weight: 700;
            box-shadow: inset 3px 0 0 #86efac;
        }
        .soillab-main {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }
        .soillab-header {
            position: sticky;
            top: 0;
            z-index: 1020;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--soil-border);
            padding: 0.65rem 1.35rem;
        }
        .telemetry-pill {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.35rem 0.7rem;
            display: flex;
            align-items: center;
            gap: 0.55rem;
            min-width: 148px;
        }
        .telemetry-label {
            font-size: 0.66rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            font-weight: 700;
            line-height: 1.1;
        }
        .telemetry-val {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.82rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
        }
        .telemetry-progress {
            height: 5px;
            border-radius: 99px;
            background: #e2e8f0;
            overflow: hidden;
            margin-top: 3px;
        }
        .card {
            border: 1px solid var(--soil-border);
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }
        .card-header {
            background-color: #ffffff;
            border-bottom: 1px solid var(--soil-border);
            border-top-left-radius: 14px !important;
            border-top-right-radius: 14px !important;
            font-weight: 700;
        }
        .bg-teal {
            background-color: #0d9488 !important;
            color: #ffffff !important;
        }
        .btn-soil {
            background-color: var(--soil-primary);
            border-color: var(--soil-primary);
            color: #fff;
        }
        .btn-soil:hover {
            background-color: var(--soil-primary-dark);
            border-color: var(--soil-primary-dark);
            color: #fff;
        }
        .table thead th {
            font-size: 0.76rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            background-color: #f8faf9;
            border-bottom-width: 1px;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-rise {
            animation: fadeInUp 0.42s ease both;
        }
        .card {
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }
        @media (max-width: 991.98px) {
            .soillab-sidebar {
                display: none;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="soillab-wrapper">
    <!-- Desktop Sidebar -->
    <aside class="soillab-sidebar">
        <div class="soillab-brand">
            <div class="soillab-brand-icon bg-white rounded-3 p-1 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                <img src="{{ asset('images/logo-unej.png') }}" alt="Logo UNEJ" style="width: 36px; height: 36px; object-fit: contain;">
            </div>
            <div>
                <div class="fw-bold fs-5 lh-1 text-white">SoilLab</div>
                <small class="text-white-50" style="font-size: 0.72rem;">Lab Ilmu Tanah UNEJ</small>
            </div>
        </div>

        <nav class="soillab-nav nav flex-column flex-grow-1 pb-3 overflow-auto">
            <div class="sidebar-section">Utama</div>
            @if($user && $user->isStaff())
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <i class="bi bi-grid-1x2-fill"></i> Dashboard
            </a>
            @endif
            <a class="nav-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}" href="{{ route('calendar.index') }}">
                <i class="bi bi-calendar-week-fill"></i> Kalender Lab
            </a>
            <a class="nav-link" href="{{ route('tv.monitoring') }}" target="_blank">
                <i class="bi bi-tv-fill"></i> Monitor TV Lab
            </a>
            <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}">
                <i class="bi bi-person-circle"></i> Profil Saya
            </a>

            <div class="sidebar-section">Alur Lab Tanah</div>
            <a class="nav-link {{ request()->routeIs('registrations.*') ? 'active' : '' }}" href="{{ route('registrations.index') }}">
                <i class="bi bi-journal-check"></i> Daftar & Analisa
            </a>
            <a class="nav-link {{ request()->routeIs('logbooks.*') ? 'active' : '' }}" href="{{ route('logbooks.index') }}">
                <i class="bi bi-book-half"></i> Logbook Lab
            </a>
            <a class="nav-link {{ request()->routeIs('invoices.*') ? 'active' : '' }}" href="{{ route('invoices.index') }}">
                <i class="bi bi-receipt-cutoff"></i> Invoice Prodi
            </a>
            <a class="nav-link {{ request()->routeIs('equipment-reports.*') ? 'active' : '' }}" href="{{ route('equipment-reports.index') }}">
                <i class="bi bi-tools"></i> Laporan Alat
            </a>
            @if($user && $user->canAccessFines())
            <a class="nav-link {{ request()->routeIs('fines.*') ? 'active' : '' }} d-flex justify-content-between align-items-center" href="{{ route('fines.index') }}">
                <span><i class="bi bi-hammer me-2"></i>Denda Alat</span>
                @if($unpaidFinesSidebarCount > 0)
                    <span class="badge bg-danger rounded-pill">{{ $unpaidFinesSidebarCount }}</span>
                @endif
            </a>
            @endif
            <a class="nav-link {{ request()->routeIs('clearance.*') ? 'active' : '' }}" href="{{ route('clearance.index') }}">
                <i class="bi bi-patch-check-fill"></i> Bebas Tanggungan
            </a>

            <div class="sidebar-section">{{ ($user && $user->isStaff()) ? 'Inventaris & Tarif' : 'Inventaris Lab' }}</div>
            @if($user && $user->isStaff())
            <a class="nav-link {{ request()->routeIs('chemicals.*') ? 'active' : '' }}" href="{{ route('chemicals.index') }}">
                <i class="bi bi-eyedropper"></i> Stok Bahan Kimia
            </a>
            @endif
            <a class="nav-link {{ request()->routeIs('equipments.*') ? 'active' : '' }}" href="{{ route('equipments.index') }}">
                <i class="bi bi-wrench-adjustable-circle"></i> Aset Alat Lab
            </a>
            @if($user && $user->isStaff())
            <a class="nav-link {{ request()->routeIs('lab-rooms.*') ? 'active' : '' }}" href="{{ route('lab-rooms.index') }}">
                <i class="bi bi-door-open-fill"></i> Ruang Lab
            </a>
            <a class="nav-link {{ request()->routeIs('parameters.*') ? 'active' : '' }}" href="{{ route('parameters.index') }}">
                <i class="bi bi-sliders"></i> Parameter & Tarif Uji
            </a>
            @endif

            <div class="sidebar-section">Sistem & Catatan</div>
            <a class="nav-link {{ request()->routeIs('notes.*') ? 'active' : '' }}" href="{{ route('notes.index') }}">
                <i class="bi bi-sticky-fill"></i> Catatan Pengguna
            </a>
            @if($user && $user->canManageLabData())
            <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }} d-flex justify-content-between align-items-center" href="{{ route('users.index') }}">
                <span><i class="bi bi-people-fill me-2"></i>Pengguna &amp; Approval</span>
                @if($pendingStudentCount > 0)
                    <span class="badge bg-danger rounded-pill">{{ $pendingStudentCount }}</span>
                @endif
            </a>
            @endif
        </nav>

        <div class="p-3 border-top border-white border-opacity-10">
            <div class="small text-white-50">Versi Aplikasi</div>
            <div class="small fw-semibold text-white">SoilLab v1.0 &middot; Laravel 12</div>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="soillab-main">
        <!-- Sticky Top Header with Live CPU, Storage, Date & Time -->
        <header class="soillab-header">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-outline-success btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <div>
                        <div class="fw-bold text-dark lh-sm">@yield('header_title', 'Dashboard Laboratorium Ilmu Tanah')</div>
                        <small class="text-muted d-none d-sm-inline">@yield('header_subtitle', 'Sistem Terpadu Layanan Analisis Tanah, Logbook, Inventaris & Bebas Tanggungan')</small>
                    </div>
                </div>

                <!-- System Telemetry Widgets: CPU %, Storage %, Tanggal & Jam Update -->
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="telemetry-pill" title="Penggunaan CPU Server Real-Time">
                        <i class="bi bi-cpu-fill text-success fs-5"></i>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="telemetry-label">CPU Usage</span>
                                <span class="telemetry-val" id="cpu-percent">{{ number_format($initialMetrics['cpu_percent'], 1) }}%</span>
                            </div>
                            <div class="telemetry-progress">
                                <div id="cpu-bar" class="bg-success h-100" style="width: {{ min(100, $initialMetrics['cpu_percent']) }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="telemetry-pill" title="Terpakai {{ $initialMetrics['storage_used_gb'] }} GB / {{ $initialMetrics['storage_total_gb'] }} GB">
                        <i class="bi bi-hdd-stack-fill text-primary fs-5"></i>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="telemetry-label">Storage</span>
                                <span class="telemetry-val" id="storage-percent">{{ number_format($initialMetrics['storage_percent'], 1) }}%</span>
                            </div>
                            <div class="telemetry-progress">
                                <div id="storage-bar" class="bg-primary h-100" style="width: {{ min(100, $initialMetrics['storage_percent']) }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="telemetry-pill" style="min-width: 190px;">
                        <i class="bi bi-calendar2-week-fill text-warning fs-5"></i>
                        <div>
                            <div class="telemetry-val" id="live-date" style="font-size: 0.76rem;">{{ $initialMetrics['server_date'] }}</div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="telemetry-val text-success" id="live-clock">{{ $initialMetrics['server_time'] }} WIB</span>
                                <span class="text-muted" id="metrics-updated" style="font-size: 0.65rem;">Sync: {{ $initialMetrics['server_time'] }}</span>
                            </div>
                        </div>
                    </div>

                    @if($user)
                    <div class="dropdown">
                        <button class="btn btn-light border btn-sm dropdown-toggle d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown">
                            @if($user->hasProfilePhoto())
                                <img src="{{ $user->profilePhotoUrl() }}" alt="{{ $user->name }}" class="rounded-circle object-fit-cover border" style="width: 28px; height: 28px;">
                            @else
                                <span class="badge bg-success rounded-pill">{{ $user->initials() }}</span>
                            @endif
                            <div class="text-start d-none d-xl-block">
                                <div class="fw-bold lh-1" style="font-size: 0.8rem;">{{ $user->name }}</div>
                                <small class="text-muted" style="font-size: 0.68rem;">{{ $user->roleLabel() }}</small>
                            </div>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-bold small">{{ $user->name }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ '@' . $user->username }} &middot; {{ $user->roleLabel() }}</div>
                            </li>
                            <li>
                                <a class="dropdown-item small" href="{{ route('profile.edit') }}">
                                    <i class="bi bi-person-circle me-2"></i>Profil &amp; Foto Saya
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item small" href="{{ route('notes.index') }}">
                                    <i class="bi bi-sticky me-2"></i>Catatan Pengguna
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item small text-danger">
                                        <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                    @endif
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="p-3 p-md-4 flex-grow-1">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <div class="fw-bold mb-1"><i class="bi bi-x-circle me-1"></i> Terdapat kesalahan input:</div>
                    <ul class="mb-0 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<!-- Mobile Offcanvas Sidebar -->
<div class="offcanvas offcanvas-start text-bg-dark" tabindex="-1" id="mobileSidebar" style="background: #14532d !important;">
    <div class="offcanvas-header border-bottom border-white border-opacity-10">
        <h5 class="offcanvas-title fw-bold"><i class="bi bi-moisture me-2"></i>SoilLab</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
        <nav class="soillab-nav nav flex-column py-2">
            @if($user && $user->isStaff())
            <a class="nav-link" href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            @endif
            <a class="nav-link" href="{{ route('calendar.index') }}"><i class="bi bi-calendar-week-fill"></i> Kalender Lab</a>
            <a class="nav-link" href="{{ route('tv.monitoring') }}" target="_blank"><i class="bi bi-tv-fill"></i> Monitor TV Lab</a>
            <a class="nav-link" href="{{ route('profile.edit') }}"><i class="bi bi-person-circle"></i> Profil Saya</a>
            <a class="nav-link" href="{{ route('registrations.index') }}"><i class="bi bi-journal-check"></i> Daftar & Analisa</a>
            <a class="nav-link" href="{{ route('logbooks.index') }}"><i class="bi bi-book-half"></i> Logbook Lab</a>
            <a class="nav-link" href="{{ route('invoices.index') }}"><i class="bi bi-receipt-cutoff"></i> Invoice Prodi</a>
            <a class="nav-link" href="{{ route('equipment-reports.index') }}"><i class="bi bi-tools"></i> Laporan Alat</a>
            @if($user && $user->canAccessFines())
            <a class="nav-link" href="{{ route('fines.index') }}"><i class="bi bi-hammer"></i> Denda Alat</a>
            @endif
            <a class="nav-link" href="{{ route('clearance.index') }}"><i class="bi bi-patch-check-fill"></i> Bebas Tanggungan</a>
            @if($user && $user->isStaff())
            <a class="nav-link" href="{{ route('chemicals.index') }}"><i class="bi bi-eyedropper"></i> Stok Bahan Kimia</a>
            @endif
            <a class="nav-link" href="{{ route('equipments.index') }}"><i class="bi bi-wrench-adjustable-circle"></i> Aset Alat Lab</a>
            @if($user && $user->isStaff())
            <a class="nav-link" href="{{ route('lab-rooms.index') }}"><i class="bi bi-door-open-fill"></i> Ruang Lab</a>
            <a class="nav-link" href="{{ route('parameters.index') }}"><i class="bi bi-sliders"></i> Parameter & Tarif</a>
            @endif
            <a class="nav-link" href="{{ route('notes.index') }}"><i class="bi bi-sticky-fill"></i> Catatan Pengguna</a>
            @if($user && $user->canManageLabData())
            <a class="nav-link" href="{{ route('users.index') }}">
                <i class="bi bi-people-fill"></i> Pengguna &amp; Approval
                @if($pendingStudentCount > 0)
                    <span class="badge bg-danger ms-1">{{ $pendingStudentCount }}</span>
                @endif
            </a>
            @endif
        </nav>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
@livewireScripts

<script>
    (function () {
        const cpuText = document.getElementById('cpu-percent');
        const cpuBar = document.getElementById('cpu-bar');
        const storageText = document.getElementById('storage-percent');
        const storageBar = document.getElementById('storage-bar');
        const liveDate = document.getElementById('live-date');
        const liveClock = document.getElementById('live-clock');
        const metricsUpdated = document.getElementById('metrics-updated');

        function updateLiveClock() {
            const now = new Date();
            try {
                const timeStr = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                }).format(now).replace(/\./g, ':');

                const dateStr = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta',
                    weekday: 'long',
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                }).format(now);

                if (liveClock) liveClock.textContent = timeStr + ' WIB';
                if (liveDate) liveDate.textContent = dateStr;
            } catch (e) {}
        }

        async function fetchSystemMetrics() {
            try {
                const res = await fetch('{{ route('system.metrics') }}', {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();

                if (cpuText && typeof data.cpu_percent === 'number') {
                    cpuText.textContent = data.cpu_percent.toFixed(1) + '%';
                    if (cpuBar) {
                        cpuBar.style.width = Math.min(100, data.cpu_percent) + '%';
                        cpuBar.className = 'h-100 ' + (data.cpu_percent > 80 ? 'bg-danger' : (data.cpu_percent > 55 ? 'bg-warning' : 'bg-success'));
                    }
                }
                if (storageText && typeof data.storage_percent === 'number') {
                    storageText.textContent = data.storage_percent.toFixed(1) + '%';
                    if (storageBar) {
                        storageBar.style.width = Math.min(100, data.storage_percent) + '%';
                        storageBar.className = 'h-100 ' + (data.storage_percent > 85 ? 'bg-danger' : (data.storage_percent > 70 ? 'bg-warning' : 'bg-primary'));
                    }
                }
                if (metricsUpdated && data.server_time) {
                    metricsUpdated.textContent = 'Sync: ' + data.server_time;
                }
            } catch (e) {}
        }

        updateLiveClock();
        setInterval(updateLiveClock, 1000);
        setInterval(fetchSystemMetrics, 10000);
    })();

    window.soillabAttachImageCompressor = function (inputEl, maxSide, quality, onPreview) {
        if (!inputEl) return;
        inputEl.addEventListener('change', function () {
            const file = inputEl.files && inputEl.files[0];
            if (!file || !file.type || !file.type.startsWith('image/')) return;

            const objectUrl = URL.createObjectURL(file);
            const img = new Image();
            img.onload = function () {
                try {
                    const srcW = Math.max(1, img.naturalWidth || img.width);
                    const srcH = Math.max(1, img.naturalHeight || img.height);
                    const limit = maxSide || 480;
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
                    ctx.drawImage(img, 0, 0, dstW, dstH);

                    if (typeof onPreview === 'function') {
                        onPreview(canvas.toDataURL('image/jpeg', quality || 0.82));
                    }

                    canvas.toBlob(function (blob) {
                        URL.revokeObjectURL(objectUrl);
                        if (!blob || typeof DataTransfer === 'undefined') return;
                        if (blob.size < file.size || scale < 1) {
                            const compressedName = (file.name || 'photo').replace(/\.[^.]+$/, '') + '.jpg';
                            const compressedFile = new File([blob], compressedName, {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            });
                            const dt = new DataTransfer();
                            dt.items.add(compressedFile);
                            inputEl.files = dt.files;
                        }
                    }, 'image/jpeg', quality || 0.82);
                } catch (err) {
                    URL.revokeObjectURL(objectUrl);
                }
            };
            img.onerror = function () {
                URL.revokeObjectURL(objectUrl);
            };
            img.src = objectUrl;
        });
    };
</script>
@stack('scripts')
</body>
</html>
