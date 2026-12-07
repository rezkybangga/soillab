@php $canManage = auth()->user()?->canManageLabData(); @endphp
<div>
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card border-start border-4 border-success">
                <div class="card-body py-2 px-3">
                    <small class="text-muted">Total Nilai Inventaris Kimia</small>
                    <div class="fs-5 fw-bold text-success">Rp {{ number_format($totalValuation, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-start border-4 border-danger">
                <div class="card-body py-2 px-3">
                    <small class="text-muted">Item Stok Menipis (&le; Min. Stok)</small>
                    <div class="fs-5 fw-bold text-danger">{{ $lowStockCount }} Bahan Kimia</div>
                </div>
            </div>
        </div>
        <div class="col-md-4 d-flex align-items-center justify-content-md-end gap-2">
            @if($canManage)
                <a href="{{ route('chemicals.logs') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-clock-history me-1"></i> Riwayat Mutasi
                </a>
                <a href="{{ route('chemicals.export.excel') }}" class="btn btn-outline-success btn-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
                </a>
                <a href="{{ route('chemicals.create') }}" class="btn btn-soil btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Bahan
                </a>
            @else
                <span class="badge bg-light text-dark border py-2 px-3">
                    <i class="bi bi-eye me-1 text-success"></i> Mode Lihat Stok (Mahasiswa)
                </span>
            @endif
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="Cari kode, nama bahan, rumus, atau lokasi rak...">
                    </div>
                </div>
                <div class="col-md-4">
                    <select wire:model.live="category" class="form-select">
                        <option value="">-- Semua Kategori --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="lowStockSwitch" wire:model.live="onlyLowStock">
                        <label class="form-check-label small fw-semibold" for="lowStockSwitch">Hanya Stok Menipis</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success small py-2">{{ session('success') }}</div>
    @endif

    @if($adjustId && $canManage)
        <div class="card border-primary mb-3 shadow-sm">
            <div class="card-header bg-primary bg-opacity-10 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-primary">
                    <i class="bi bi-arrow-left-right me-1"></i> Mutasi Cepat Stok: {{ $adjustName }}
                </span>
                <button type="button" wire:click="closeAdjust" class="btn-close"></button>
            </div>
            <div class="card-body">
                <form wire:submit="saveAdjust" class="row g-2 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Jenis Mutasi</label>
                        <select wire:model="adjustType" class="form-select form-select-sm">
                            <option value="in">Stok Masuk (+)</option>
                            <option value="out">Stok Keluar (-)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Jumlah ({{ $adjustUnit }})</label>
                        <input type="number" step="0.01" wire:model="adjustQty" class="form-control form-control-sm" required>
                        @error('adjustQty')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Referensi / No. Nota</label>
                        <input type="text" wire:model="adjustRef" class="form-control form-control-sm" placeholder="Misal: PO-2026-01">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Catatan</label>
                        <input type="text" wire:model="adjustNotes" class="form-control form-control-sm" placeholder="Keterangan pemakaian/restock">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Simpan Mutasi</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Bahan &amp; Rumus</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Satuan</th>
                        <th>Harga / Satuan</th>
                        <th>Total Nilai</th>
                        <th>Lokasi &amp; Exp</th>
                        @if($canManage)
                            <th class="text-end">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($chemicals as $chem)
                        <tr class="{{ $chem->isLowStock() ? 'table-danger bg-opacity-25' : '' }}">
                            <td class="font-mono fw-bold">{{ $chem->code }}</td>
                            <td>
                                <div class="fw-semibold">{{ $chem->name }}</div>
                                <small class="text-muted">{{ $chem->formula ?? '-' }}</small>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $chem->category }}</span></td>
                            <td>
                                <span class="badge {{ $chem->isLowStock() ? 'bg-danger' : 'bg-success' }}">
                                    {{ number_format((float)$chem->stock_qty, 2, ',', '.') }}
                                </span>
                                <div class="text-muted" style="font-size: 0.7rem;">Min: {{ number_format((float)$chem->min_stock, 0, ',', '.') }}</div>
                            </td>
                            <td class="fw-semibold">{{ $chem->unit }}</td>
                            <td class="font-mono">Rp {{ number_format((float)$chem->unit_price, 0, ',', '.') }}</td>
                            <td class="font-mono fw-semibold text-success">Rp {{ number_format($chem->totalValue(), 0, ',', '.') }}</td>
                            <td>
                                <div>{{ $chem->storage_location ?? '-' }}</div>
                                <small class="text-muted">Exp: {{ optional($chem->expired_at)->format('d/m/Y') ?? '-' }}</small>
                            </td>
                            @if($canManage)
                                <td class="text-end text-nowrap">
                                    <button type="button" wire:click="openAdjust({{ $chem->id }}, 'in')" class="btn btn-sm btn-outline-success" title="Tambah Stok">+</button>
                                    <button type="button" wire:click="openAdjust({{ $chem->id }}, 'out')" class="btn btn-sm btn-outline-warning" title="Kurangi Stok">-</button>
                                    <a href="{{ route('chemicals.edit', $chem) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada bahan kimia ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($chemicals->hasPages())
            <div class="card-footer bg-white">{{ $chemicals->links() }}</div>
        @endif
    </div>
</div>
