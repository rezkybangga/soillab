<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Praktikum Lab — SoilLab Universitas Jember</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --tv-bg: #050807;
            --tv-card: #0b110f;
            --tv-card-inner: #0f1815;
            --tv-text: #f8fafc;
            --tv-muted: #94a3b8;
            --tv-green: #22c55e;
            --tv-cyan: #38bdf8;
            --tv-amber: #f59e0b;
            --tv-red: #ef4444;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            min-height: 100vh;
            margin: 0;
            background-color: var(--tv-bg);
            color: var(--tv-text);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            overflow-x: hidden;
        }

        /* Subtle laboratory equipment & botanical watermark backdrop */
        .tv-backdrop {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            background:
                radial-gradient(circle at 18% 12%, rgba(34, 197, 94, 0.08) 0%, transparent 45%),
                radial-gradient(circle at 82% 85%, rgba(56, 189, 248, 0.06) 0%, transparent 45%),
                radial-gradient(circle at 50% 50%, rgba(16, 185, 129, 0.03) 0%, transparent 65%);
            overflow: hidden;
        }

        .tv-watermark-grid {
            position: absolute;
            inset: 0;
            opacity: 0.045;
            background-image:
                radial-gradient(#22c55e 1px, transparent 1px),
                radial-gradient(#94a3b8 1px, transparent 1px);
            background-size: 46px 46px;
            background-position: 0 0, 23px 23px;
        }

        .tv-shell {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding-bottom: 54px;
        }

        /* Top Bar */
        .tv-header {
            padding: 1.15rem 2rem 0.9rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            background: linear-gradient(180deg, rgba(5, 8, 7, 0.96) 0%, rgba(5, 8, 7, 0.78) 100%);
            backdrop-filter: blur(8px);
        }

        .tv-brand {
            display: flex;
            align-items: center;
            gap: 0.95rem;
        }

        .tv-logo-box {
            width: 52px;
            height: 52px;
            background: rgba(255, 255, 255, 0.96);
            border-radius: 13px;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 22px rgba(34, 197, 94, 0.2);
            flex-shrink: 0;
        }

        .tv-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .tv-title {
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            margin: 0;
            line-height: 1.1;
            color: #ffffff;
        }

        .tv-subtitle {
            font-size: 0.88rem;
            color: var(--tv-muted);
            margin-top: 0.2rem;
        }

        .tv-right-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 1.4rem;
        }

        .tv-stat-pills {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.55rem;
        }

        .tv-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.38rem 0.85rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #e2e8f0;
        }

        .tv-pill--green {
            background: rgba(34, 197, 94, 0.12);
            border-color: rgba(34, 197, 94, 0.45);
            color: #4ade80;
            box-shadow: 0 0 18px rgba(34, 197, 94, 0.16);
        }

        .tv-pill--cyan {
            background: rgba(56, 189, 248, 0.12);
            border-color: rgba(56, 189, 248, 0.4);
            color: #7dd3fc;
        }

        .tv-pill--amber {
            background: rgba(245, 158, 11, 0.12);
            border-color: rgba(245, 158, 11, 0.4);
            color: #fcd34d;
        }

        .tv-clock-wrap {
            text-align: right;
            line-height: 1.1;
        }

        .tv-clock {
            font-family: 'JetBrains Mono', monospace;
            font-size: 2.35rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            color: #ffffff;
        }

        .tv-date {
            font-size: 0.82rem;
            color: var(--tv-muted);
            margin-top: 0.25rem;
        }

        /* Main Cards Grid */
        .tv-content {
            flex: 1;
            padding: 1.5rem 2rem 1.25rem;
        }

        .tv-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.25rem;
        }

        .tv-card {
            background: var(--tv-card);
            border-radius: 16px;
            padding: 0.8rem;
            display: flex;
            flex-direction: column;
            position: relative;
            transition: transform 0.22s ease, box-shadow 0.22s ease;
        }

        .tv-card:hover {
            transform: translateY(-3px);
        }

        .tv-card--in_lab {
            border: 1.5px solid rgba(34, 197, 94, 0.6);
            box-shadow: 0 0 26px rgba(34, 197, 94, 0.16), inset 0 0 18px rgba(34, 197, 94, 0.05);
        }

        .tv-card--finished {
            border: 1.5px solid rgba(56, 189, 248, 0.5);
            box-shadow: 0 0 24px rgba(56, 189, 248, 0.12), inset 0 0 16px rgba(56, 189, 248, 0.04);
        }

        .tv-card--scheduled {
            border: 1.5px solid rgba(245, 158, 11, 0.45);
            box-shadow: 0 0 20px rgba(245, 158, 11, 0.1);
        }

        .tv-portrait-box {
            position: relative;
            width: 100%;
            height: 205px;
            border-radius: 12px;
            overflow: hidden;
            background: linear-gradient(135deg, #277362 0%, #5da181 55%, #b5c79b 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.85rem;
        }

        .tv-portrait-box::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, transparent 58%, rgba(5, 8, 7, 0.42) 100%);
            pointer-events: none;
        }

        .tv-portrait-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: top center;
        }

        .tv-portrait-initials {
            font-size: 3.4rem;
            font-weight: 800;
            color: rgba(255, 255, 255, 0.92);
            text-shadow: 0 6px 20px rgba(0, 0, 0, 0.28);
            letter-spacing: 0.04em;
        }

        .tv-reg-chip {
            position: absolute;
            top: 0.55rem;
            left: 0.55rem;
            z-index: 2;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.7rem;
            font-weight: 700;
            background: rgba(5, 8, 7, 0.78);
            backdrop-filter: blur(6px);
            color: #e2e8f0;
            border: 1px solid rgba(255, 255, 255, 0.16);
            padding: 0.2rem 0.52rem;
            border-radius: 7px;
        }

        .tv-card-name {
            font-size: 1.05rem;
            font-weight: 800;
            color: #ffffff;
            line-height: 1.2;
            margin-bottom: 0.18rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tv-card-id {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.74rem;
            color: var(--tv-muted);
            margin-bottom: 0.65rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tv-usage-panel {
            background: var(--tv-card-inner);
            border: 1px solid rgba(255, 255, 255, 0.07);
            border-radius: 10px;
            padding: 0.55rem 0.65rem;
            margin-bottom: 0.72rem;
            display: flex;
            flex-direction: column;
            gap: 0.42rem;
            flex: 1;
        }

        .tv-usage-row {
            display: flex;
            align-items: flex-start;
            gap: 0.45rem;
            font-size: 0.76rem;
            line-height: 1.32;
            color: #cbd5e1;
        }

        .tv-usage-row i {
            margin-top: 2px;
            flex-shrink: 0;
        }

        .tv-usage-label {
            color: #64748b;
            font-weight: 600;
            font-size: 0.69rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            display: block;
        }

        .tv-status-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.46rem 0.75rem;
            border-radius: 9px;
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.04em;
        }

        .tv-status-bar--in_lab {
            background: rgba(34, 197, 94, 0.15);
            border: 1px solid rgba(34, 197, 94, 0.36);
            color: #4ade80;
        }

        .tv-status-bar--finished {
            background: rgba(56, 189, 248, 0.14);
            border: 1px solid rgba(56, 189, 248, 0.36);
            color: #7dd3fc;
        }

        .tv-status-bar--scheduled {
            background: rgba(245, 158, 11, 0.14);
            border: 1px solid rgba(245, 158, 11, 0.35);
            color: #fcd34d;
        }

        .tv-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
        }

        .tv-status-dot--in_lab {
            background: #22c55e;
            box-shadow: 0 0 10px #22c55e;
            animation: tvPulse 1.5s infinite;
        }

        .tv-status-dot--finished {
            background: #38bdf8;
        }

        .tv-status-dot--scheduled {
            background: #f59e0b;
        }

        .tv-time-stamp {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.75rem;
            font-weight: 600;
            color: #94a3b8;
        }

        @keyframes tvPulse {
            0%, 100% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.45;
                transform: scale(1.28);
            }
        }

        /* Floating Kiosk Controls */
        .tv-floating-controls {
            position: fixed;
            right: 1.5rem;
            bottom: 3.45rem;
            z-index: 20;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.45rem;
        }

        .tv-ctrl-btn {
            background: rgba(11, 17, 15, 0.9);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #e2e8f0;
            border-radius: 999px;
            padding: 0.34rem 0.85rem;
            font-size: 0.76rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            transition: background-color 0.16s ease, border-color 0.16s ease;
        }

        .tv-ctrl-btn:hover, .tv-ctrl-btn.active {
            background: rgba(34, 197, 94, 0.2);
            border-color: rgba(34, 197, 94, 0.55);
            color: #4ade80;
        }

        /* Bottom Broadcast Ticker */
        .tv-footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            height: 44px;
            z-index: 15;
            background: rgba(6, 10, 9, 0.96);
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            gap: 1.5rem;
        }

        .tv-ticker-wrap {
            flex: 1;
            overflow: hidden;
            white-space: nowrap;
            mask-image: linear-gradient(to right, transparent 0%, #000 3%, #000 97%, transparent 100%);
        }

        .tv-ticker-track {
            display: inline-block;
            white-space: nowrap;
            font-size: 0.82rem;
            color: #cbd5e1;
            animation: tvMarquee 36s linear infinite;
        }

        .tv-ticker-track:hover {
            animation-play-state: paused;
        }

        @keyframes tvMarquee {
            0% {
                transform: translateX(35%);
            }
            100% {
                transform: translateX(-100%);
            }
        }

        .tv-live-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            flex-shrink: 0;
            font-size: 0.8rem;
            color: #94a3b8;
        }

        .tv-live-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.38rem;
            font-weight: 800;
            font-size: 0.74rem;
            letter-spacing: 0.08em;
            color: #4ade80;
        }

        .tv-empty-box {
            grid-column: 1 / -1;
            background: var(--tv-card);
            border: 1px dashed rgba(255, 255, 255, 0.16);
            border-radius: 16px;
            padding: 3.5rem 1.5rem;
            text-align: center;
            color: var(--tv-muted);
        }

        @media (max-width: 768px) {
            .tv-header {
                padding: 1rem 1rem 0.8rem;
            }
            .tv-content {
                padding: 1rem;
            }
            .tv-clock {
                font-size: 1.65rem;
            }
            .tv-floating-controls {
                right: 0.75rem;
                bottom: 3.35rem;
            }
        }
    </style>
</head>
<body>
    <div class="tv-backdrop">
        <div class="tv-watermark-grid"></div>
    </div>

    <div class="tv-shell">
        <!-- Header Layar TV -->
        <header class="tv-header">
            <div class="tv-brand">
                <div class="tv-logo-box">
                    <img src="{{ asset('images/logo-unej.png') }}" alt="Logo Universitas Jember">
                </div>
                <div>
                    <h1 class="tv-title">Monitoring Praktikum Lab</h1>
                    <div class="tv-subtitle">Laboratorium Ilmu Tanah &bull; Fakultas Pertanian Universitas Jember</div>
                </div>
            </div>

            <div class="tv-right-meta">
                <div class="tv-stat-pills" id="tvStatPills">
                    <span class="tv-pill" id="pillTotal">
                        <i class="bi bi-people-fill"></i> Total {{ $summary['total'] }}
                    </span>
                    <span class="tv-pill tv-pill--green" id="pillInLab">
                        <span class="tv-status-dot tv-status-dot--in_lab"></span> Di Dalam Lab {{ $summary['in_lab_count'] }}
                    </span>
                    <span class="tv-pill tv-pill--cyan" id="pillFinished">
                        <i class="bi bi-check-circle-fill"></i> Selesai {{ $summary['finished_count'] }}
                    </span>
                    <span class="tv-pill tv-pill--amber" id="pillScheduled">
                        <i class="bi bi-hourglass-split"></i> Terjadwal {{ $summary['scheduled_count'] }}
                    </span>
                    <span class="tv-pill" id="pillEquip">
                        <i class="bi bi-wrench-adjustable"></i> Alat Baik {{ $summary['equipment_ready_count'] }}/{{ $summary['equipment_total_count'] }}
                    </span>
                </div>

                <div class="tv-clock-wrap">
                    <div class="tv-clock" id="tvClock">{{ $server_time }}</div>
                    <div class="tv-date" id="tvDate">Memuat tanggal...</div>
                </div>
            </div>
        </header>

        <!-- Grid Kartu Praktikan / Pengguna Lab -->
        <main class="tv-content">
            <div class="tv-grid" id="tvCardsGrid">
                @forelse($cards as $card)
                    <article class="tv-card tv-card--{{ $card['state'] }}" data-state="{{ $card['state'] }}">
                        <div class="tv-portrait-box">
                            <span class="tv-reg-chip">{{ $card['registration_code'] }}@if(!empty($card['lab_room'])) &bull; {{ \Illuminate\Support\Str::limit($card['lab_room'], 22) }}@endif</span>
                            @if($card['photo_url'])
                                <img src="{{ $card['photo_url'] }}" alt="{{ $card['student_name'] }}" class="tv-portrait-img">
                            @else
                                <div class="tv-portrait-initials">{{ $card['initials'] }}</div>
                            @endif
                        </div>

                        <div class="tv-card-name" title="{{ $card['student_name'] }}">{{ $card['student_name'] }}</div>
                        <div class="tv-card-id" title="NIM {{ $card['student_nim'] }} &bull; {{ $card['university'] }}">
                            NIM {{ $card['student_nim'] }} &bull; {{ $card['university'] }}
                        </div>

                        <div class="tv-usage-panel">
                            <div class="tv-usage-row">
                                <i class="bi bi-wrench-adjustable {{ $card['equipment_condition'] === 'rusak_berat' ? 'text-danger' : ($card['equipment_condition'] === 'rusak_ringan' ? 'text-warning' : 'text-success') }}"></i>
                                <div>
                                    <span class="tv-usage-label">Alat Digunakan</span>
                                    <span>{{ $card['equipment_summary'] }}</span>
                                </div>
                            </div>
                            <div class="tv-usage-row">
                                <i class="bi bi-eyedropper text-info"></i>
                                <div>
                                    <span class="tv-usage-label">Bahan Kimia</span>
                                    <span>{{ $card['chemical_summary'] }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="tv-status-bar tv-status-bar--{{ $card['state'] }}">
                            <span class="d-inline-flex align-items-center gap-2">
                                <span class="tv-status-dot tv-status-dot--{{ $card['state'] }}"></span>
                                <span>{{ $card['status_label'] }}</span>
                            </span>
                            <span class="tv-time-stamp">{{ $card['time_label'] }}</span>
                        </div>
                    </article>
                @empty
                    <div class="tv-empty-box">
                        <i class="bi bi-tv fs-1 d-block mb-2"></i>
                        <div class="fw-bold text-white mb-1">Belum Ada Aktivitas Praktikum Lab Terjadwal</div>
                        <div class="small">Data pengguna, alat, bahan kimia, dan status kehadiran lab akan tampil otomatis secara real-time di layar ini.</div>
                    </div>
                @endforelse
            </div>
        </main>
    </div>

    <!-- Kontrol Cepat Kiosk (Filter + Fullscreen) -->
    <div class="tv-floating-controls">
        <button type="button" class="tv-ctrl-btn active" data-filter="all">Semua</button>
        <button type="button" class="tv-ctrl-btn" data-filter="in_lab">Di Dalam Lab</button>
        <button type="button" class="tv-ctrl-btn" data-filter="finished">Selesai</button>
        <button type="button" class="tv-ctrl-btn" id="btnTvFullscreen" title="Tampilkan Layar Penuh di TV">
            <i class="bi bi-arrows-fullscreen"></i> <span id="lblTvFullscreen">Layar Penuh</span>
        </button>
        @auth
            <a href="{{ auth()->user()->isStaff() ? route('dashboard') : route('calendar.index') }}" class="tv-ctrl-btn">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        @endauth
    </div>

    <!-- Footer Running Text & Live Indicator -->
    <footer class="tv-footer">
        <div class="tv-ticker-wrap">
            <div class="tv-ticker-track" id="tvTickerTrack">
                {{ implode('   •   ', $ticker_messages) }}
            </div>
        </div>
        <div class="tv-live-tag">
            <span class="d-none d-md-inline">Laboratorium Ilmu Tanah &ndash; Universitas Jember</span>
            <span class="tv-live-badge" title="Sinkronisasi otomatis setiap 15 detik">
                <span class="tv-status-dot tv-status-dot--in_lab"></span> LIVE
            </span>
        </div>
    </footer>

    <script>
        (function () {
            const clockEl = document.getElementById('tvClock');
            const dateEl = document.getElementById('tvDate');
            const gridEl = document.getElementById('tvCardsGrid');
            const tickerEl = document.getElementById('tvTickerTrack');
            const btnFullscreen = document.getElementById('btnTvFullscreen');
            const lblFullscreen = document.getElementById('lblTvFullscreen');

            let activeFilter = 'all';
            let latestCards = @json($cards);

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function updateClock() {
                const now = new Date();
                try {
                    if (clockEl) {
                        clockEl.textContent = new Intl.DateTimeFormat('id-ID', {
                            timeZone: 'Asia/Jakarta',
                            hour: '2-digit',
                            minute: '2-digit',
                            second: '2-digit',
                            hour12: false
                        }).format(now).replace(/\./g, ':');
                    }
                    if (dateEl) {
                        dateEl.textContent = new Intl.DateTimeFormat('id-ID', {
                            timeZone: 'Asia/Jakarta',
                            weekday: 'long',
                            day: 'numeric',
                            month: 'long',
                            year: 'numeric'
                        }).format(now);
                    }
                } catch (e) {}
            }

            function renderCards(cards) {
                if (!gridEl) return;
                const filtered = activeFilter === 'all'
                    ? cards
                    : cards.filter(c => c.state === activeFilter);

                if (filtered.length === 0) {
                    gridEl.innerHTML = `
                        <div class="tv-empty-box">
                            <i class="bi bi-tv fs-1 d-block mb-2"></i>
                            <div class="fw-bold text-white mb-1">Tidak Ada Data Untuk Filter Ini</div>
                            <div class="small">Menunggu praktikan masuk atau menyelesaikan kegiatan laboratorium.</div>
                        </div>
                    `;
                    return;
                }

                gridEl.innerHTML = filtered.map(card => {
                    const eqColor = card.equipment_condition === 'rusak_berat'
                        ? 'text-danger'
                        : (card.equipment_condition === 'rusak_ringan' ? 'text-warning' : 'text-success');

                    const portraitInner = card.photo_url
                        ? `<img src="${escapeHtml(card.photo_url)}" alt="${escapeHtml(card.student_name)}" class="tv-portrait-img">`
                        : `<div class="tv-portrait-initials">${escapeHtml(card.initials)}</div>`;

                    const roomTag = card.lab_room ? ` &bull; ${escapeHtml(String(card.lab_room).slice(0, 22))}` : '';

                    return `
                        <article class="tv-card tv-card--${escapeHtml(card.state)}" data-state="${escapeHtml(card.state)}">
                            <div class="tv-portrait-box">
                                <span class="tv-reg-chip">${escapeHtml(card.registration_code)}${roomTag}</span>
                                ${portraitInner}
                            </div>
                            <div class="tv-card-name" title="${escapeHtml(card.student_name)}">${escapeHtml(card.student_name)}</div>
                            <div class="tv-card-id">NIM ${escapeHtml(card.student_nim)} &bull; ${escapeHtml(card.university)}</div>
                            <div class="tv-usage-panel">
                                <div class="tv-usage-row">
                                    <i class="bi bi-wrench-adjustable ${eqColor}"></i>
                                    <div>
                                        <span class="tv-usage-label">Alat Digunakan</span>
                                        <span>${escapeHtml(card.equipment_summary)}</span>
                                    </div>
                                </div>
                                <div class="tv-usage-row">
                                    <i class="bi bi-eyedropper text-info"></i>
                                    <div>
                                        <span class="tv-usage-label">Bahan Kimia</span>
                                        <span>${escapeHtml(card.chemical_summary)}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="tv-status-bar tv-status-bar--${escapeHtml(card.state)}">
                                <span class="d-inline-flex align-items-center gap-2">
                                    <span class="tv-status-dot tv-status-dot--${escapeHtml(card.state)}"></span>
                                    <span>${escapeHtml(card.status_label)}</span>
                                </span>
                                <span class="tv-time-stamp">${escapeHtml(card.time_label)}</span>
                            </div>
                        </article>
                    `;
                }).join('');
            }

            async function syncData() {
                try {
                    const res = await fetch('{{ route('tv.monitoring.data') }}', {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();

                    if (data.summary) {
                        const pTotal = document.getElementById('pillTotal');
                        const pInLab = document.getElementById('pillInLab');
                        const pFinished = document.getElementById('pillFinished');
                        const pScheduled = document.getElementById('pillScheduled');
                        const pEquip = document.getElementById('pillEquip');

                        if (pTotal) pTotal.innerHTML = `<i class="bi bi-people-fill"></i> Total ${data.summary.total}`;
                        if (pInLab) pInLab.innerHTML = `<span class="tv-status-dot tv-status-dot--in_lab"></span> Di Dalam Lab ${data.summary.in_lab_count}`;
                        if (pFinished) pFinished.innerHTML = `<i class="bi bi-check-circle-fill"></i> Selesai ${data.summary.finished_count}`;
                        if (pScheduled) pScheduled.innerHTML = `<i class="bi bi-hourglass-split"></i> Terjadwal ${data.summary.scheduled_count}`;
                        if (pEquip) pEquip.innerHTML = `<i class="bi bi-wrench-adjustable"></i> Alat Baik ${data.summary.equipment_ready_count}/${data.summary.equipment_total_count}`;
                    }

                    if (Array.isArray(data.cards)) {
                        latestCards = data.cards;
                        renderCards(latestCards);
                    }

                    if (tickerEl && Array.isArray(data.ticker_messages)) {
                        const newText = data.ticker_messages.join('   •   ');
                        if (tickerEl.textContent.trim() !== newText.trim()) {
                            tickerEl.textContent = newText;
                        }
                    }
                } catch (e) {}
            }

            document.querySelectorAll('.tv-ctrl-btn[data-filter]').forEach(btn => {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('.tv-ctrl-btn[data-filter]').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    activeFilter = btn.dataset.filter || 'all';
                    renderCards(latestCards);
                });
            });

            if (btnFullscreen) {
                btnFullscreen.addEventListener('click', function () {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen?.().catch(() => {});
                    } else {
                        document.exitFullscreen?.().catch(() => {});
                    }
                });
                document.addEventListener('fullscreenchange', function () {
                    if (lblFullscreen) {
                        lblFullscreen.textContent = document.fullscreenElement ? 'Keluar Fullscreen' : 'Layar Penuh';
                    }
                });
            }

            updateClock();
            setInterval(updateClock, 1000);
            setInterval(syncData, 15000);
        })();
    </script>
</body>
</html>
