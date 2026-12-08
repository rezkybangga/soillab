<div>
    <form wire:submit="saveForm">
        <!-- 1. Multi-Parameter Uji Analisis Tanah + Bahan Kimia Per Parameter -->
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-ui-checks-grid text-success me-2"></i>FORM Analisis Multi-Parameter &amp; Bahan Kimia ({{ $registration->registration_code }})</span>
                <button type="button" wire:click="addRow" class="btn btn-sm btn-soil fw-bold">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Parameter Uji Lainnya
                </button>
            </div>
            <div class="card-body">
                @foreach($rows as $index => $row)
                    @php
                        $qty = max(1, (int)($row['sample_quantity'] ?? 1));
                        $price = (float)($row['unit_price'] ?? 0);
                        $paramSub = $qty * $price;
                        $paramChems = $row['chemicals'] ?? [];
                        $paramChemSub = collect($paramChems)->sum(function ($c) {
                            return empty($c['chemical_id']) ? 0 : max(0, (float)($c['quantity'] ?? 0)) * (float)($c['unit_price'] ?? 0);
                        });
                    @endphp
                    <div class="border rounded-3 p-3 mb-3 bg-white shadow-sm" wire:key="form-row-{{ $index }}">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-success">Parameter Uji #{{ $index + 1 }}</span>
                                <span class="small text-muted">
                                    Biaya Parameter: <strong class="text-success font-mono">Rp {{ number_format($paramSub, 0, ',', '.') }}</strong>
                                    @if($paramChemSub > 0)
                                        &middot; Bahan Kimia: <strong class="text-primary font-mono">Rp {{ number_format($paramChemSub, 0, ',', '.') }}</strong>
                                    @endif
                                </span>
                            </div>
                            <button type="button" wire:click="removeRow({{ $index }})" class="btn btn-sm btn-outline-danger py-0" @if(count($rows) <= 1) disabled @endif>
                                <i class="bi bi-trash me-1"></i> Hapus Parameter
                            </button>
                        </div>

                        <div class="row g-2 align-items-end mb-3">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Parameter Analisis</label>
                                <select wire:model.live="rows.{{ $index }}.analysis_parameter_id" class="form-select form-select-sm">
                                    <option value="">-- Pilih Parameter --</option>
                                    @foreach($parameters as $param)
                                        <option value="{{ $param->id }}">
                                            [{{ $param->code }}] {{ $param->name }} ({{ $param->unit }}) — Rp {{ number_format((float)$param->price, 0, ',', '.') }}
                                        </option>
                                    @endforeach
                                </select>
                                @error("rows.{$index}.analysis_parameter_id")
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Kode Sampel</label>
                                <input type="text" wire:model.live="rows.{{ $index }}.sample_code" class="form-control form-control-sm" placeholder="Contoh: ULT-01..06">
                                @error("rows.{$index}.sample_code")
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Jml Sampel</label>
                                <input type="number" min="1" wire:model.live="rows.{{ $index }}.sample_quantity" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Subtotal</label>
                                <div class="form-control form-control-sm bg-light font-mono fw-bold text-success">
                                    Rp {{ number_format($paramSub, 0, ',', '.') }}
                                </div>
                            </div>
                        </div>

                        <!-- Bahan Kimia yang Dibutuhkan untuk Parameter Ini -->
                        <div class="rounded-3 p-2.5 border border-primary border-opacity-25 bg-primary bg-opacity-10">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="small fw-bold text-primary">
                                    <i class="bi bi-eyedropper me-1"></i>Bahan Kimia Dibutuhkan untuk Parameter #{{ $index + 1 }}
                                </span>
                                <button type="button" wire:click="addParameterChemical({{ $index }})" class="btn btn-sm btn-primary py-0">
                                    <i class="bi bi-plus-lg me-1"></i> Tambah Bahan Kimia Parameter
                                </button>
                            </div>

                            @if(count($paramChems) === 0)
                                <div class="small text-muted py-1">
                                    Belum ada bahan kimia pada parameter ini. Klik <strong>+ Tambah Bahan Kimia Parameter</strong> untuk memilih bahan yang dibutuhkan.
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered bg-white align-middle mb-0 small">
                                        <thead>
                                            <tr>
                                                <th style="width: 40%">Bahan Kimia (Stok Lab)</th>
                                                <th style="width: 16%">Jumlah</th>
                                                <th style="width: 10%">Satuan</th>
                                                <th style="width: 14%">Harga/Sat</th>
                                                <th style="width: 14%">Subtotal</th>
                                                <th style="width: 6%"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($paramChems as $pcIdx => $pcRow)
                                                @php
                                                    $pcQty = max(0, (float)($pcRow['quantity'] ?? 0));
                                                    $pcPrice = (float)($pcRow['unit_price'] ?? 0);
                                                    $pcSub = $pcQty * $pcPrice;
                                                @endphp
                                                <tr wire:key="param-{{ $index }}-chem-{{ $pcIdx }}">
                                                    <td>
                                                        <select wire:model.live="rows.{{ $index }}.chemicals.{{ $pcIdx }}.chemical_id" class="form-select form-select-sm">
                                                            <option value="">-- Pilih Bahan Kimia --</option>
                                                            @foreach($chemicals as $chem)
                                                                <option value="{{ $chem->id }}">
                                                                    [{{ $chem->code }}] {{ $chem->name }} (Stok: {{ number_format((float)$chem->stock_qty, 0, ',', '.') }} {{ $chem->unit }} &middot; Rp {{ number_format((float)$chem->unit_price, 0, ',', '.') }}/{{ $chem->unit }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        @error("rows.{$index}.chemicals.{$pcIdx}.chemical_id")
                                                            <small class="text-danger d-block">{{ $message }}</small>
                                                        @enderror
                                                    </td>
                                                    <td>
                                                        <input type="number" step="0.01" min="0.01" wire:model.live="rows.{{ $index }}.chemicals.{{ $pcIdx }}.quantity" class="form-control form-control-sm">
                                                        @error("rows.{$index}.chemicals.{$pcIdx}.quantity")
                                                            <small class="text-danger d-block">{{ $message }}</small>
                                                        @enderror
                                                    </td>
                                                    <td class="fw-semibold">{{ $pcRow['unit'] ?? '-' }}</td>
                                                    <td class="font-mono">Rp {{ number_format($pcPrice, 0, ',', '.') }}</td>
                                                    <td class="font-mono fw-bold text-primary">Rp {{ number_format($pcSub, 0, ',', '.') }}</td>
                                                    <td class="text-center">
                                                        <button type="button" wire:click="removeParameterChemical({{ $index }}, {{ $pcIdx }})" class="btn btn-sm btn-outline-danger py-0">
                                                            <i class="bi bi-x-lg"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="d-flex justify-content-center mt-2">
                    <button type="button" wire:click="addRow" class="btn btn-outline-success btn-sm fw-bold">
                        <i class="bi bi-plus-circle me-1"></i> + Tambah Parameter Uji Lainnya (Bisa Lebih dari 1 Parameter)
                    </button>
                </div>
            </div>
        </div>

        <!-- 2. Pilihan Bahan Kimia Tambahan Umum + Biaya & Ringkasan Invoice -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-eyedropper text-primary me-2"></i>Bahan Kimia Tambahan Umum (Opsional) &amp; Ringkasan Invoice</span>
                <button type="button" wire:click="addChemicalRow" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Bahan Kimia
                </button>
            </div>
            <div class="card-body">
                @if(count($chemicalRows) === 0)
                    <div class="text-muted small text-center py-2 border rounded bg-light">
                        Tidak ada bahan kimia tambahan di luar daftar parameter. Klik <strong>+ Tambah Bahan Kimia</strong> di atas jika perlu tambahan bahan umum.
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
                        Total Parameter ({{ count($rows) }}): <strong>Rp {{ number_format($this->analysisTotal, 0, ',', '.') }}</strong>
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
