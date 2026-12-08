<div>
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="Cari kode, nama mahasiswa, NIM, atau judul penelitian...">
                    </div>
                </div>
                <div class="col-md-4">
                    <select wire:model.live="statusFilter" class="form-select">
                        <option value="">-- Semua Status Alur --</option>
                        @foreach($statuses as $key => $meta)
                            <option value="{{ $key }}">{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex justify-content-md-end gap-2">
                    <a href="{{ route('registrations.export.excel') }}" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-file-earmark-excel me-1"></i> Excel
                    </a>
                    <a href="{{ route('registrations.create') }}" class="btn btn-soil btn-sm">
                        <i class="bi bi-plus-circle me-1"></i> Daftar Baru
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Mahasiswa &amp; Penelitian</th>
                        <th>Sampel</th>
                        <th>Persetujuan</th>
                        <th>Status Alur</th>
                        <th>Invoice</th>
                        <th>Bebas Tanggungan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($registrations as $reg)
                        <tr>
                            <td class="font-mono fw-bold text-success">{{ $reg->registration_code }}</td>
                            <td>
                                <div class="fw-semibold">{{ $reg->student_name }} <span class="text-muted small">({{ $reg->student_nim }})</span></div>
                                <div class="small text-success fw-semibold">{{ $reg->university }} &middot; {{ $reg->prodi }}</div>
                                @if($reg->labRoom)
                                    <div class="small text-primary fw-semibold"><i class="bi bi-door-open me-1"></i>{{ $reg->labRoom->name }}</div>
                                @endif
                                <div class="small text-muted">{{ mb_strimwidth($reg->research_title, 0, 65, '...') }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $reg->sample_type }}</div>
                                <span class="badge bg-light text-dark border">{{ $reg->sample_count }} sampel</span>
                            </td>
                            <td class="small">
                                <div>PLP: {!! $reg->plp_approved_at ? '<span class="text-success fw-semibold">OK</span>' : '<span class="text-muted">Belum</span>' !!}</div>
                                <div>KPS: {!! $reg->kps_approved_at ? '<span class="text-success fw-semibold">OK</span>' : '<span class="text-muted">Belum</span>' !!}</div>
                            </td>
                            <td>
                                <span class="badge bg-{{ $reg->statusBadgeClass() }}">{{ $reg->statusShort() }}</span>
                            </td>
                            <td class="small">
                                @if($reg->invoice)
                                    <span class="badge bg-{{ $reg->invoice->statusBadgeClass() }}">{{ $reg->invoice->statusLabel() }}</span>
                                    <div class="text-muted mt-1">Rp {{ number_format((float)$reg->invoice->total_amount, 0, ',', '.') }}</div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="small">
                                @if($reg->clearanceForm)
                                    <span class="badge {{ $reg->clearanceForm->isFullySigned() ? 'bg-success' : 'bg-warning text-dark' }}">
                                        {{ $reg->clearanceForm->signedCount() }}/3 Paraf
                                    </span>
                                @else
                                    <span class="text-muted">Belum</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('registrations.show', $reg) }}" class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-eye me-1"></i> Kelola
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Tidak ada data permohonan laboratorium yang sesuai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($registrations->hasPages())
            <div class="card-footer bg-white">
                {{ $registrations->links() }}
            </div>
        @endif
    </div>
</div>
