@extends('layouts.app')

@section('title', 'Kalender Monitoring Lab')
@section('header_title', 'Kalender Monitoring Pengguna Laboratorium')
@section('header_subtitle', 'Pantau jadwal pemakaian lab secara real-time: Hijau (Sudah ACC PLP) & Kuning (Menunggu ACC PLP)')

@push('styles')
<style>
    .cal-hero {
        background: linear-gradient(120deg, #0f3d21 0%, #15803d 60%, #166534 100%);
        color: #fff;
        border-radius: 16px;
        padding: 1.25rem 1.5rem;
        box-shadow: 0 10px 28px rgba(20, 83, 45, 0.18);
        animation: fadeInUp 0.45s ease both;
    }
    .pulse-dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .pulse-dot-green {
        background: #16a34a;
        box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.7);
        animation: pulseGreen 2s infinite;
    }
    .pulse-dot-amber {
        background: #f59e0b;
        box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7);
        animation: pulseAmber 2s infinite;
    }
    @keyframes pulseGreen {
        0% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(22, 163, 74, 0); }
        100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
    }
    @keyframes pulseAmber {
        0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(245, 158, 11, 0); }
        100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
    }
    .cal-kpi-card {
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }
    .cal-kpi-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
    }
    .fc .fc-event.soillab-cal-event {
        border-radius: 8px;
        padding: 3px 7px;
        font-weight: 600;
        font-size: 0.78rem;
        cursor: pointer;
        transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
    }
    .fc .fc-event.soillab-cal-event:hover {
        transform: translateY(-2px) scale(1.01);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.18);
        filter: brightness(1.04);
    }
    .fc .fc-toolbar-title {
        font-size: 1.15rem !important;
        font-weight: 800;
        color: #14532d;
    }
    .fc .fc-button-primary {
        background-color: #14532d !important;
        border-color: #14532d !important;
    }
    .fc .fc-button-primary:hover, .fc .fc-button-active {
        background-color: #15803d !important;
        border-color: #15803d !important;
    }
    .booking-item-card {
        transition: transform 0.2s ease, background-color 0.2s ease;
    }
    .booking-item-card:hover {
        transform: translateX(4px);
        background-color: #f8fafc;
    }
</style>
@endpush

@section('content')
<!-- Animated Hero Legend -->
<div class="cal-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="bi bi-calendar-range-fill text-warning me-2"></i>Monitoring Jadwal &amp; Booking Pengguna Lab</h5>
            <p class="small mb-0 text-white-50">
                Menampilkan seluruh mahasiswa/peneliti yang menjadwalkan pemakaian Laboratorium Ilmu Tanah. Klik acara di kalender untuk melihat detail lengkap.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('registrations.create') }}" class="btn btn-warning btn-sm fw-bold text-dark shadow-sm">
                <i class="bi bi-calendar-plus me-1"></i> Booking Jadwal Lab
            </a>
        </div>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card cal-kpi-card animate-rise border-start border-4 border-primary h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted fw-semibold">Total Jadwal Terdaftar</div>
                    <div class="fs-3 fw-bold">{{ $totalBookings }}</div>
                    <small class="text-muted">Seluruh pengguna lab aktif &amp; terjadwal</small>
                </div>
                <span class="badge bg-primary bg-opacity-10 text-primary p-3 rounded-3"><i class="bi bi-calendar2-check fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card cal-kpi-card animate-rise border-start border-4 border-success h-100" style="animation-delay: 0.08s;">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted fw-semibold d-flex align-items-center gap-2">
                        <span class="pulse-dot pulse-dot-green"></span> Sudah di-ACC PLP (Hijau)
                    </div>
                    <div class="fs-3 fw-bold text-success">{{ $approvedCount }}</div>
                    <small class="text-success fw-semibold">Booking Sah &amp; Nama Terkonfirmasi</small>
                </div>
                <span class="badge bg-success bg-opacity-10 text-success p-3 rounded-3"><i class="bi bi-check2-circle fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card cal-kpi-card animate-rise border-start border-4 border-warning h-100" style="animation-delay: 0.16s;">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted fw-semibold d-flex align-items-center gap-2">
                        <span class="pulse-dot pulse-dot-amber"></span> Belum di-ACC PLP (Kuning)
                    </div>
                    <div class="fs-3 fw-bold text-warning">{{ $pendingCount }}</div>
                    <small class="text-muted">Menunggu persetujuan PLP / Kepala Lab</small>
                </div>
                <span class="badge bg-warning bg-opacity-15 text-warning p-3 rounded-3"><i class="bi bi-hourglass-split fs-4"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Keterangan Warna & Filter Cepat -->
<div class="card mb-4 animate-rise" style="animation-delay: 0.2s;">
    <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex flex-wrap align-items-center gap-3 small">
            <strong class="text-dark"><i class="bi bi-info-circle-fill text-success me-1"></i>Keterangan Tanda Kalender:</strong>
            <span class="d-inline-flex align-items-center gap-2 px-2 py-1 rounded bg-success text-white fw-semibold">
                <i class="bi bi-check-circle-fill"></i> Hijau (&check;) = Sudah di-ACC PLP / Ka.Lab
            </span>
            <span class="d-inline-flex align-items-center gap-2 px-2 py-1 rounded bg-warning text-dark fw-semibold">
                <i class="bi bi-clock-fill"></i> Kuning (&\#9203;) = Belum di-ACC PLP (Menunggu)
            </span>
        </div>

        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-dark active cal-filter-btn" data-filter="all">Semua</button>
            <button type="button" class="btn btn-outline-success cal-filter-btn" data-filter="approved">Sudah ACC (Hijau)</button>
            <button type="button" class="btn btn-outline-warning text-dark cal-filter-btn" data-filter="pending">Menunggu ACC (Kuning)</button>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- FullCalendar Grid -->
    <div class="col-lg-8">
        <div class="card animate-rise" style="animation-delay: 0.25s;">
            <div class="card-body">
                <div id="soilLabCalendar"></div>
            </div>
        </div>
    </div>

    <!-- Daftar Pengguna Terjadwal di Samping Kalender -->
    <div class="col-lg-4">
        <div class="card h-100 animate-rise" style="animation-delay: 0.3s;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-people-fill text-success me-2"></i>Daftar Pengguna Terjadwal</span>
                <span class="badge bg-light text-dark border">{{ $bookings->count() }}</span>
            </div>
            <div class="list-group list-group-flush overflow-auto" style="max-height: 620px;">
                @forelse($bookings as $b)
                    @php
                        $acc = $b->plp_approved_at !== null;
                        $stu = $b->student;
                    @endphp
                    <div class="list-group-item booking-item-card py-3">
                        <div class="d-flex align-items-start gap-2">
                            @if($stu && $stu->hasProfilePhoto())
                                <img src="{{ $stu->profilePhotoUrl() }}" alt="{{ $b->student_name }}" class="rounded-circle object-fit-cover border flex-shrink-0" style="width: 38px; height: 38px;">
                            @else
                                <span class="badge {{ $acc ? 'bg-success' : 'bg-warning text-dark' }} rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                                    {{ $stu ? $stu->initials() : mb_strtoupper(mb_substr($b->student_name, 0, 2)) }}
                                </span>
                            @endif

                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between align-items-center gap-1">
                                    <div class="fw-bold text-truncate">{{ $b->student_name }}</div>
                                    <span class="badge {{ $acc ? 'bg-success' : 'bg-warning text-dark' }}" style="font-size: 0.68rem;">
                                        {{ $acc ? '✓ ACC PLP' : '⏳ Pending' }}
                                    </span>
                                </div>
                                <div class="small text-success fw-semibold">{{ $b->university }}</div>
                                <div class="small text-muted">
                                    <i class="bi bi-calendar3 me-1"></i>{{ $b->planned_start_date->format('d/m/Y') }} - {{ $b->planned_end_date->format('d/m/Y') }}
                                </div>
                                <div class="small text-muted text-truncate">{{ $b->registration_code }} &middot; {{ $b->research_title }}</div>
                                @if(auth()->user()?->isStaff() || $b->user_id === auth()->id())
                                    <a href="{{ route('registrations.show', $b) }}" class="btn btn-sm btn-outline-success py-0 mt-2" style="font-size: 0.72rem;">
                                        Lihat Detail
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-center text-muted small">Belum ada jadwal booking laboratorium.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Animated Event Detail Modal -->
<div class="modal fade" id="calendarEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white" id="calModalHeader">
                <h6 class="modal-title fw-bold" id="calModalTitle">Detail Booking Lab</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="" id="calModalAvatar" class="rounded-circle object-fit-cover border d-none" style="width: 56px; height: 56px;">
                    <div id="calModalInitials" class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 56px; height: 56px; font-size: 1.2rem;"></div>
                    <div>
                        <div class="fw-bold fs-6" id="calModalStudent">-</div>
                        <div class="small text-muted" id="calModalUniv">-</div>
                        <span class="badge mt-1" id="calModalAccBadge">-</span>
                    </div>
                </div>
                <dl class="row small mb-0">
                    <dt class="col-4 text-muted">Kode Booking</dt>
                    <dd class="col-8 font-mono fw-bold" id="calModalCode">-</dd>
                    <dt class="col-4 text-muted">Jadwal Lab</dt>
                    <dd class="col-8 fw-semibold" id="calModalDates">-</dd>
                    <dt class="col-4 text-muted">Judul Penelitian</dt>
                    <dd class="col-8" id="calModalTitleResearch">-</dd>
                    <dt class="col-4 text-muted">Sampel</dt>
                    <dd class="col-8" id="calModalSample">-</dd>
                    <dt class="col-4 text-muted">Status Alur</dt>
                    <dd class="col-8" id="calModalStatus">-</dd>
                    <dt class="col-4 text-muted">ACC PLP/Ka.Lab</dt>
                    <dd class="col-8" id="calModalApprover">-</dd>
                </dl>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Tutup</button>
                <a href="#" id="calModalDetailBtn" class="btn btn-sm btn-soil fw-bold d-none">
                    <i class="bi bi-eye me-1"></i> Buka Halaman Detail
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const calEl = document.getElementById('soilLabCalendar');
        if (!calEl || typeof FullCalendar === 'undefined') return;

        let activeFilter = 'all';
        let rawEvents = [];

        const calendar = new FullCalendar.Calendar(calEl, {
            initialView: 'dayGridMonth',
            locale: 'id',
            height: 'auto',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,listMonth'
            },
            buttonText: {
                today: 'Hari Ini',
                month: 'Bulan',
                list: 'Daftar Jadwal'
            },
            events: function (info, successCallback, failureCallback) {
                fetch('{{ route('calendar.events') }}', { headers: { 'Accept': 'application/json' } })
                    .then(r => r.json())
                    .then(data => {
                        rawEvents = data;
                        successCallback(filterEvents(rawEvents));
                    })
                    .catch(failureCallback);
            },
            eventClick: function (info) {
                const props = info.event.extendedProps;
                const isApproved = props.acc_status === 'approved';

                const header = document.getElementById('calModalHeader');
                header.className = 'modal-header text-white ' + (isApproved ? 'bg-success' : 'bg-warning text-dark');

                document.getElementById('calModalTitle').textContent = (isApproved ? '✓ Booking Disetujui PLP' : '⏳ Menunggu ACC PLP');
                document.getElementById('calModalStudent').textContent = props.student_name + ' (' + props.student_nim + ')';
                document.getElementById('calModalUniv').textContent = props.university + ' — ' + props.prodi;

                const badge = document.getElementById('calModalAccBadge');
                badge.textContent = props.acc_label;
                badge.className = 'badge mt-1 ' + (isApproved ? 'bg-success' : 'bg-warning text-dark');

                const avatar = document.getElementById('calModalAvatar');
                const initials = document.getElementById('calModalInitials');
                if (props.avatar) {
                    avatar.src = props.avatar;
                    avatar.classList.remove('d-none');
                    initials.classList.add('d-none');
                } else {
                    avatar.classList.add('d-none');
                    initials.classList.remove('d-none');
                    initials.textContent = props.initials || 'SL';
                }

                document.getElementById('calModalCode').textContent = props.registration_code;
                document.getElementById('calModalDates').textContent = props.date_range;
                document.getElementById('calModalTitleResearch').textContent = props.research_title;
                document.getElementById('calModalSample').textContent = props.sample_type + ' (' + props.sample_count + ' sampel)';
                document.getElementById('calModalStatus').textContent = props.status_label;
                document.getElementById('calModalApprover').textContent = props.plp_approver
                    ? (props.plp_approver + ' (' + props.plp_approved_at + ')')
                    : 'Belum di-ACC oleh PLP / Kepala Lab';

                const detailBtn = document.getElementById('calModalDetailBtn');
                if (props.can_view_detail && props.detail_url) {
                    detailBtn.href = props.detail_url;
                    detailBtn.classList.remove('d-none');
                } else {
                    detailBtn.classList.add('d-none');
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('calendarEventModal')).show();
            }
        });

        calendar.render();

        function filterEvents(list) {
            if (activeFilter === 'all') return list;
            return list.filter(e => e.extendedProps && e.extendedProps.acc_status === activeFilter);
        }

        document.querySelectorAll('.cal-filter-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.cal-filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                activeFilter = this.dataset.filter;
                calendar.removeAllEvents();
                calendar.addEventSource(filterEvents(rawEvents));
            });
        });
    });
</script>
@endpush
