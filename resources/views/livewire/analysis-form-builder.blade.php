<div>
    <form wire:submit="saveForm">
        <!-- 1. Parameter Uji Analisis Tanah -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-ui-checks-grid text-success me-2"></i>FORM Analisis Parameter Sampel Tanah ({{ $registration->registration_code }})</span>
                <button type="button" wire:click="addRow" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Parameter Uji
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead>
                            <tr>
                                <th style="width: 34%">Parameter Analisis</th>
                                <th style="width: 20%">Kode Sampel</th>
                                <th style="width: 12%">Jml Sampel</th>
                                <th style="width: 15%">Tarif / Sampel</th>
                                <th style="width: 14%">Subtotal</th>
                                <th style="width: 5%"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $index => $row)
                                @php
                                    $qty = max(1, (int)($row['sample_quantity'] ?? 1));
                                    $price = (float)($row['unit_price'] ?? 0);
                                @endphp
                                <tr wire:key="form-row-{{ $index }}">
                                    <td>
                                        <select wire:model.live="rows.{{ $index }}.analysis_parameter_id" class="form-select form-select-sm">
                                            <option value="">-- Pilih Parameter --</option>
                                            @foreach($parameters as $param)
                                                <option value="{{ $param->id }}">
                                                    [{{ $param->code }}] {{ $param->name }} ({{ $param->unit }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" wire:model.live="rows.{{ $index }}.sample_code" class="form-control form-control-sm" placeholder="Contoh: ULT-01..06">
                                    </td>
                                    <td>
                                        <input type="number" min="1" wire:model.live="rows.{{ $index }}.sample_quantity" class="form-control form-control-sm">
                                    </td>
                                    <td class="font-mono small">
                                        Rp {{ number_format($price, 0, ',', '.') }}
                                    </td>
                                    <td class="font-mono fw-bold small text-success">
                                        Rp {{ number_format($qty * $price, 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        <button type="button" wire:click="removeRow({{ $index }})" class="btn btn-sm btn-outline-danger" @if(count($rows) <= 1) disabled @endif>
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 2. Pilihan Bahan Kimia dari Stok Menu Bahan Kimia (Otomatis Jumlahkan) -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-eyedropper text-primary me-2"></i>Kebutuhan Bahan Kimia (Dari Menu Stok Bahan Kimia — Hitung Otomatis)</span>
                <button type="button" wire:click="addChemicalRow" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Bahan Kimia
                </button>
            </div>
            <div class="card-body">
                @if(count($chemicalRows) === 0)
                    <div class="text-muted small text-center py-3 border rounded bg-light">
                        Belum ada bahan kimia yang dipilih. Klik tombol <strong>+ Tambah Bahan Kimia</strong> di atas jika analisis membutuhkan bahan dari stok laboratorium.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle small">
                            <thead>
                                <tr>
                                    <th style="width: 36%">Pilih Bahan Kimia (Stok Tersedia)</th>
                                    <th style="width: 14%">Jumlah Dipakai</th>
                                    <th style="width: 10%">Satuan</th>
                                    <th style="width: 16%">Harga / Satuan</th>
                                    <th style="width: 18%">Subtotal Otomatis</th>
                                    <th style="width: 6%"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($chemicalRows as $cIdx => $cRow)
                                    @php
                                        $cQty = max(0, (float)($cRow['quantity'] ?? 0));
                                        $cPrice = (float)($cRow['unit_price'] ?? 0);
                                        $cSub = $cQty * $cPrice;
                                    @endphp
                                    <tr wire:key="chem-row-{{ $cIdx }}">
                                        <td>
                                            <select wire:model.live="chemicalRows.{{ $cIdx }}.chemical_id" class="form-select form-select-sm">
                                                <option value="">-- Pilih Bahan dari Stok --</option>
                                                @foreach($chemicals as $chem)
                                                    <option value="{{ $chem->id }}">
                                                        [{{ $chem->code }}] {{ $chem->name }} — Stok: {{ number_format((float)$chem->stock_qty, 0, ',', '.') }} {{ $chem->unit }} (Rp {{ number_format((float)$chem->unit_price, 0, ',', '.') }}/{{ $chem->unit }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error("chemicalRows.{$cIdx}.chemical_id")
                                                <small class="text-danger d-block">{{ $message }}</small>
                                            @enderror
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0.01" wire:model.live="chemicalRows.{{ $cIdx }}.quantity" class="form-control form-control-sm">
                                            @if(!empty($cRow['chemical_id']))
                                                <small class="text-muted">Maks: {{ number_format((float)($cRow['stock_qty'] ?? 0), 2, ',', '.') }}</small>
                                            @endif
                                            @error("chemicalRows.{$cIdx}.quantity")
                                                <small class="text-danger d-block">{{ $message }}</small>
                                            @enderror
                                        </td>
                                        <td class="fw-semibold">{{ $cRow['unit'] ?? '-' }}</td>
                                        <td class="font-mono">Rp {{ number_format($cPrice, 0, ',', '.') }}</td>
                                        <td class="font-mono fw-bold text-primary">Rp {{ number_format($cSub, 0, ',', '.') }}</td>
                                        <td class="text-center">
                                            <button type="button" wire:click="removeChemicalRow({{ $cIdx }})" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="row g-3 mt-2">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Biaya Pemakaian Alat Tambahan (Rp)</label>
                        <input type="number" min="0" wire:model.live="equipmentFee" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Diskon / Subsidi Prodi (Rp)</label>
                        <input type="number" min="0" wire:model.live="discount" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Catatan Invoice</label>
                        <input type="text" wire:model="invoiceNotes" class="form-control" placeholder="Catatan tagihan...">
                    </div>
                </div>
            </div>

            <div class="card-footer bg-light d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="small text-muted">
                        Subtotal Uji Parameter: <strong>Rp {{ number_format($this->analysisTotal, 0, ',', '.') }}</strong>
                        &middot;
                        Subtotal Bahan Kimia Terpilih: <strong class="text-primary">Rp {{ number_format($this->chemicalTotal, 0, ',', '.') }}</strong>
                    </div>
                    <div class="fs-5 fw-bold text-success">Total Estimasi Invoice Prodi: Rp {{ number_format($this->grandTotal, 0, ',', '.') }}</div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('registrations.show', $registration) }}" class="btn btn-light border">Batal</a>
                    <button type="submit" class="btn btn-soil fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan FORM Analisis &amp; Terbitkan Invoice Prodi
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
