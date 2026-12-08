<?php

namespace App\Livewire;

use App\Models\AnalysisChemicalItem;
use App\Models\AnalysisFormItem;
use App\Models\AnalysisParameter;
use App\Models\Chemical;
use App\Models\Invoice;
use App\Models\LabRegistration;
use App\Services\ActivityNoteService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AnalysisFormBuilder extends Component
{
    public LabRegistration $registration;

    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    /** @var array<int, array<string, mixed>> */
    public array $chemicalRows = [];

    public float $equipmentFee = 0;
    public float $discount = 0;
    public string $invoiceNotes = '';

    public function mount(LabRegistration $registration): void
    {
        $this->registration = $registration;

        $existingItems = $registration->items()->with('parameter')->get();
        $existingChemicals = $registration->chemicalItems()->with('chemical')->get();

        if ($existingItems->isNotEmpty()) {
            foreach ($existingItems as $item) {
                $paramChems = $existingChemicals
                    ->where('analysis_parameter_id', $item->analysis_parameter_id)
                    ->map(fn (AnalysisChemicalItem $chemItem) => [
                        'chemical_id' => (string) $chemItem->chemical_id,
                        'quantity' => (float) $chemItem->quantity,
                        'unit' => $chemItem->unit,
                        'unit_price' => (float) $chemItem->unit_price,
                        'stock_qty' => (float) ($chemItem->chemical?->stock_qty ?? 0),
                        'notes' => (string) ($chemItem->notes ?? ''),
                    ])
                    ->values()
                    ->all();

                $this->rows[] = [
                    'analysis_parameter_id' => (string) $item->analysis_parameter_id,
                    'sample_code' => $item->sample_code,
                    'sample_quantity' => (int) $item->sample_quantity,
                    'unit_price' => (float) $item->unit_price,
                    'notes' => (string) ($item->notes ?? ''),
                    'chemicals' => $paramChems,
                ];
            }
        } else {
            $firstParam = AnalysisParameter::with('chemicals')->where('is_active', true)->orderBy('id')->first();
            $sampleQty = max(1, (int) $registration->sample_count);
            $this->rows[] = [
                'analysis_parameter_id' => $firstParam ? (string) $firstParam->id : '',
                'sample_code' => 'SMP-01..0' . $sampleQty,
                'sample_quantity' => $sampleQty,
                'unit_price' => $firstParam ? (float) $firstParam->price : 0,
                'notes' => '',
                'chemicals' => $firstParam ? $this->defaultChemicalsForParameter($firstParam->id, $sampleQty) : [],
            ];
        }

        // Bahan kimia tambahan umum yang tidak terikat ke parameter tertentu
        foreach ($existingChemicals->whereNull('analysis_parameter_id') as $chemItem) {
            $this->chemicalRows[] = [
                'chemical_id' => (string) $chemItem->chemical_id,
                'quantity' => (float) $chemItem->quantity,
                'unit' => $chemItem->unit,
                'unit_price' => (float) $chemItem->unit_price,
                'stock_qty' => (float) ($chemItem->chemical?->stock_qty ?? 0),
                'notes' => (string) ($chemItem->notes ?? ''),
            ];
        }

        $invoice = $registration->invoice;
        if ($invoice) {
            $this->equipmentFee = (float) $invoice->equipment_fee;
            $this->discount = (float) $invoice->discount;
            $this->invoiceNotes = (string) ($invoice->notes ?? '');
        }
    }

    public function addRow(): void
    {
        $usedParamIds = collect($this->rows)
            ->pluck('analysis_parameter_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        $nextParam = AnalysisParameter::with('chemicals')
            ->where('is_active', true)
            ->when(!empty($usedParamIds), fn ($q) => $q->whereNotIn('id', $usedParamIds))
            ->orderBy('id')
            ->first()
            ?? AnalysisParameter::with('chemicals')->where('is_active', true)->orderBy('id')->first();

        $sampleQty = max(1, (int) $this->registration->sample_count);

        $this->rows[] = [
            'analysis_parameter_id' => $nextParam ? (string) $nextParam->id : '',
            'sample_code' => 'SMP-0' . (count($this->rows) + 1),
            'sample_quantity' => $sampleQty,
            'unit_price' => $nextParam ? (float) $nextParam->price : 0,
            'notes' => '',
            'chemicals' => $nextParam ? $this->defaultChemicalsForParameter($nextParam->id, $sampleQty) : [],
        ];
    }

    public function removeRow(int $index): void
    {
        if (count($this->rows) <= 1) {
            return;
        }
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
    }

    public function addParameterChemical(int $rowIndex): void
    {
        if (!isset($this->rows[$rowIndex])) {
            return;
        }

        $chemicals = $this->rows[$rowIndex]['chemicals'] ?? [];
        $chemicals[] = [
            'chemical_id' => '',
            'quantity' => 1,
            'unit' => '-',
            'unit_price' => 0,
            'stock_qty' => 0,
            'notes' => '',
        ];
        $this->rows[$rowIndex]['chemicals'] = $chemicals;
    }

    public function removeParameterChemical(int $rowIndex, int $chemIndex): void
    {
        if (!isset($this->rows[$rowIndex]['chemicals'][$chemIndex])) {
            return;
        }

        unset($this->rows[$rowIndex]['chemicals'][$chemIndex]);
        $this->rows[$rowIndex]['chemicals'] = array_values($this->rows[$rowIndex]['chemicals']);
    }

    public function addChemicalRow(): void
    {
        $this->chemicalRows[] = [
            'chemical_id' => '',
            'quantity' => 1,
            'unit' => '-',
            'unit_price' => 0,
            'stock_qty' => 0,
            'notes' => '',
        ];
    }

    public function removeChemicalRow(int $index): void
    {
        unset($this->chemicalRows[$index]);
        $this->chemicalRows = array_values($this->chemicalRows);
    }

    public function updatedRows(mixed $value, ?string $key = null): void
    {
        if (!$key) {
            return;
        }
        $parts = explode('.', $key);
        if (count($parts) === 2 && $parts[1] === 'analysis_parameter_id') {
            $idx = (int) $parts[0];
            $param = AnalysisParameter::find($value);
            if ($param && isset($this->rows[$idx])) {
                $sampleQty = max(1, (int) ($this->rows[$idx]['sample_quantity'] ?? 1));
                $this->rows[$idx]['unit_price'] = (float) $param->price;
                $this->rows[$idx]['chemicals'] = $this->defaultChemicalsForParameter($param->id, $sampleQty);
            }
        } elseif (count($parts) === 4 && $parts[1] === 'chemicals' && $parts[3] === 'chemical_id') {
            $rowIdx = (int) $parts[0];
            $chemIdx = (int) $parts[2];
            if (!isset($this->rows[$rowIdx]['chemicals'][$chemIdx])) {
                return;
            }
            $chem = Chemical::find($value);
            if ($chem) {
                $this->rows[$rowIdx]['chemicals'][$chemIdx]['unit'] = $chem->unit;
                $this->rows[$rowIdx]['chemicals'][$chemIdx]['unit_price'] = (float) $chem->unit_price;
                $this->rows[$rowIdx]['chemicals'][$chemIdx]['stock_qty'] = (float) $chem->stock_qty;
                if ((float) ($this->rows[$rowIdx]['chemicals'][$chemIdx]['quantity'] ?? 0) <= 0) {
                    $this->rows[$rowIdx]['chemicals'][$chemIdx]['quantity'] = 1;
                }
            } else {
                $this->rows[$rowIdx]['chemicals'][$chemIdx]['unit'] = '-';
                $this->rows[$rowIdx]['chemicals'][$chemIdx]['unit_price'] = 0;
                $this->rows[$rowIdx]['chemicals'][$chemIdx]['stock_qty'] = 0;
            }
        }
    }

    public function updatedChemicalRows(mixed $value, ?string $key = null): void
    {
        if (!$key) {
            return;
        }
        $parts = explode('.', $key);
        if (count($parts) === 2 && $parts[1] === 'chemical_id') {
            $idx = (int) $parts[0];
            $chem = Chemical::find($value);
            if ($chem && isset($this->chemicalRows[$idx])) {
                $this->chemicalRows[$idx]['unit'] = $chem->unit;
                $this->chemicalRows[$idx]['unit_price'] = (float) $chem->unit_price;
                $this->chemicalRows[$idx]['stock_qty'] = (float) $chem->stock_qty;
                if ((float) ($this->chemicalRows[$idx]['quantity'] ?? 0) <= 0) {
                    $this->chemicalRows[$idx]['quantity'] = 1;
                }
            } elseif (isset($this->chemicalRows[$idx])) {
                $this->chemicalRows[$idx]['unit'] = '-';
                $this->chemicalRows[$idx]['unit_price'] = 0;
                $this->chemicalRows[$idx]['stock_qty'] = 0;
            }
        }
    }

    public function getAnalysisTotalProperty(): float
    {
        $sum = 0;
        foreach ($this->rows as $row) {
            $qty = max(1, (int) ($row['sample_quantity'] ?? 1));
            $price = (float) ($row['unit_price'] ?? 0);
            $sum += $qty * $price;
        }
        return $sum;
    }

    public function getChemicalTotalProperty(): float
    {
        $sum = 0;
        foreach ($this->rows as $row) {
            foreach ($row['chemicals'] ?? [] as $cRow) {
                if (empty($cRow['chemical_id'])) {
                    continue;
                }
                $qty = max(0, (float) ($cRow['quantity'] ?? 0));
                $price = (float) ($cRow['unit_price'] ?? 0);
                $sum += $qty * $price;
            }
        }
        foreach ($this->chemicalRows as $row) {
            if (empty($row['chemical_id'])) {
                continue;
            }
            $qty = max(0, (float) ($row['quantity'] ?? 0));
            $price = (float) ($row['unit_price'] ?? 0);
            $sum += $qty * $price;
        }
        return $sum;
    }

    public function getGrandTotalProperty(): float
    {
        return max(0, $this->analysisTotal + $this->chemicalTotal + $this->equipmentFee - $this->discount);
    }

    public function saveForm()
    {
        // Filter baris bahan kimia kosong di tiap parameter maupun bahan tambahan umum
        foreach ($this->rows as $idx => $row) {
            $this->rows[$idx]['chemicals'] = array_values(array_filter(
                $row['chemicals'] ?? [],
                fn ($cRow) => !empty($cRow['chemical_id'])
            ));
        }

        $this->chemicalRows = array_values(array_filter(
            $this->chemicalRows,
            fn ($row) => !empty($row['chemical_id'])
        ));

        $this->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.analysis_parameter_id' => ['required', 'exists:analysis_parameters,id'],
            'rows.*.sample_code' => ['required', 'string', 'max:60'],
            'rows.*.sample_quantity' => ['required', 'integer', 'min:1'],
            'rows.*.chemicals' => ['nullable', 'array'],
            'rows.*.chemicals.*.chemical_id' => ['required', 'exists:chemicals,id'],
            'rows.*.chemicals.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'chemicalRows.*.chemical_id' => ['required', 'exists:chemicals,id'],
            'chemicalRows.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'equipmentFee' => ['numeric', 'min:0'],
            'discount' => ['numeric', 'min:0'],
        ], [
            'rows.*.analysis_parameter_id.required' => 'Pilih parameter uji pada setiap baris.',
            'rows.*.sample_code.required' => 'Kode sampel wajib diisi.',
            'rows.*.chemicals.*.chemical_id.required' => 'Pilih bahan kimia atau hapus baris yang kosong.',
            'rows.*.chemicals.*.quantity.min' => 'Jumlah pemakaian bahan kimia minimal > 0.',
            'chemicalRows.*.chemical_id.required' => 'Pilih bahan kimia atau hapus baris yang kosong.',
            'chemicalRows.*.quantity.min' => 'Jumlah pemakaian bahan kimia minimal > 0.',
        ]);

        // Validasi agregat ketersediaan stok bahan kimia (termasuk jika beberapa parameter memakai bahan yang sama)
        $requestedTotals = [];
        foreach ($this->rows as $idx => $row) {
            foreach ($row['chemicals'] ?? [] as $cIdx => $cRow) {
                $cid = (int) $cRow['chemical_id'];
                $qty = (float) $cRow['quantity'];
                $requestedTotals[$cid] = ($requestedTotals[$cid] ?? 0) + $qty;
                $chem = Chemical::findOrFail($cid);
                if ($requestedTotals[$cid] > (float) $chem->stock_qty) {
                    $this->addError(
                        "rows.{$idx}.chemicals.{$cIdx}.quantity",
                        "Total kebutuhan {$chem->name} ({$requestedTotals[$cid]} {$chem->unit}) melebihi stok tersedia ({$chem->stock_qty} {$chem->unit})."
                    );
                    return;
                }
            }
        }
        foreach ($this->chemicalRows as $idx => $row) {
            $cid = (int) $row['chemical_id'];
            $qty = (float) $row['quantity'];
            $requestedTotals[$cid] = ($requestedTotals[$cid] ?? 0) + $qty;
            $chem = Chemical::findOrFail($cid);
            if ($requestedTotals[$cid] > (float) $chem->stock_qty) {
                $this->addError(
                    "chemicalRows.{$idx}.quantity",
                    "Total kebutuhan {$chem->name} ({$requestedTotals[$cid]} {$chem->unit}) melebihi stok tersedia ({$chem->stock_qty} {$chem->unit})."
                );
                return;
            }
        }

        DB::transaction(function () {
            $this->registration->items()->delete();
            $this->registration->chemicalItems()->delete();

            $analysisTotal = 0;
            $chemicalTotal = 0;

            foreach ($this->rows as $row) {
                $param = AnalysisParameter::findOrFail($row['analysis_parameter_id']);
                $qty = max(1, (int) $row['sample_quantity']);
                $unitPrice = (float) $param->price;
                $subtotal = $qty * $unitPrice;
                $analysisTotal += $subtotal;

                AnalysisFormItem::create([
                    'lab_registration_id' => $this->registration->id,
                    'analysis_parameter_id' => $param->id,
                    'sample_code' => trim($row['sample_code']),
                    'sample_quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                    'result_unit' => $param->unit,
                    'notes' => $row['notes'] ?? null,
                ]);

                foreach ($row['chemicals'] ?? [] as $cRow) {
                    $chem = Chemical::findOrFail($cRow['chemical_id']);
                    $cQty = (float) $cRow['quantity'];
                    $cUnitPrice = (float) $chem->unit_price;
                    $cSubtotal = round($cQty * $cUnitPrice, 2);
                    $chemicalTotal += $cSubtotal;

                    AnalysisChemicalItem::create([
                        'lab_registration_id' => $this->registration->id,
                        'analysis_parameter_id' => $param->id,
                        'chemical_id' => $chem->id,
                        'quantity' => $cQty,
                        'unit' => $chem->unit,
                        'unit_price' => $cUnitPrice,
                        'subtotal' => $cSubtotal,
                        'notes' => $cRow['notes'] ?? ('Kebutuhan untuk parameter ' . $param->code),
                    ]);
                }
            }

            foreach ($this->chemicalRows as $row) {
                $chem = Chemical::findOrFail($row['chemical_id']);
                $qty = (float) $row['quantity'];
                $unitPrice = (float) $chem->unit_price;
                $subtotal = round($qty * $unitPrice, 2);
                $chemicalTotal += $subtotal;

                AnalysisChemicalItem::create([
                    'lab_registration_id' => $this->registration->id,
                    'analysis_parameter_id' => null,
                    'chemical_id' => $chem->id,
                    'quantity' => $qty,
                    'unit' => $chem->unit,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                    'notes' => $row['notes'] ?? null,
                ]);
            }

            $newStatus = in_array($this->registration->status, ['approved_for_form', 'pending_kps', 'pending_plp'], true)
                ? 'in_lab'
                : $this->registration->status;

            $this->registration->update([
                'form_submitted_at' => $this->registration->form_submitted_at ?? now(),
                'status' => $newStatus,
            ]);

            $totalAmount = max(0, $analysisTotal + $chemicalTotal + $this->equipmentFee - $this->discount);
            $existingInvoice = $this->registration->invoice;
            if ($existingInvoice) {
                $extraFee = (float) $existingInvoice->extra_chemical_fee;
                $fineFee = (float) $existingInvoice->fine_fee;
                $existingInvoice->update([
                    'analysis_fee' => $analysisTotal,
                    'chemical_fee' => $chemicalTotal,
                    'equipment_fee' => $this->equipmentFee,
                    'discount' => $this->discount,
                    'total_amount' => max(0, $analysisTotal + $chemicalTotal + $extraFee + $this->equipmentFee + $fineFee - $this->discount),
                    'notes' => $this->invoiceNotes ?: $existingInvoice->notes,
                ]);
            } else {
                $seq = Invoice::count() + 1;
                Invoice::create([
                    'invoice_number' => 'INV/PRODI-IT/' . date('Y') . '/' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                    'lab_registration_id' => $this->registration->id,
                    'issued_by' => Auth::id(),
                    'issued_at' => now()->toDateString(),
                    'due_date' => now()->addDays(14)->toDateString(),
                    'analysis_fee' => $analysisTotal,
                    'chemical_fee' => $chemicalTotal,
                    'equipment_fee' => $this->equipmentFee,
                    'discount' => $this->discount,
                    'total_amount' => $totalAmount,
                    'status' => 'unpaid',
                    'paid_amount' => 0,
                    'notes' => $this->invoiceNotes ?: 'Tagihan resmi Prodi Ilmu Tanah berdasarkan FORM Analisis & kebutuhan bahan kimia.',
                ]);
            }

            ActivityNoteService::record(
                'aktivitas',
                'FORM Analisis Disimpan: ' . $this->registration->registration_code,
                'FORM Analisis (' . count($this->rows) . ' parameter) & kebutuhan bahan kimia (Invoice Prodi Rp ' . number_format($totalAmount, 0, ',', '.') . ') disimpan. Mahasiswa wajib mengisi Logbook lab.',
                'registrations',
                $this->registration->id
            );
        });

        session()->flash('success', 'FORM Analisis & pilihan bahan kimia berhasil disimpan, status beralih ke Aktif di Lab, dan Invoice Prodi otomatis diperbarui.');

        return redirect()->route('registrations.show', $this->registration);
    }

    public function render()
    {
        return view('livewire.analysis-form-builder', [
            'parameters' => AnalysisParameter::where('is_active', true)->orderBy('code')->get(),
            'chemicals' => Chemical::where('stock_qty', '>', 0)->orderBy('name')->get(),
        ]);
    }

    /**
     * Load default chemical requirements linked to a parameter, scaled by sample quantity.
     *
     * @return array<int, array<string, mixed>>
     */
    private function defaultChemicalsForParameter(int $paramId, int $sampleQty): array
    {
        $param = AnalysisParameter::with('chemicals')->find($paramId);
        if (!$param || $param->chemicals->isEmpty()) {
            return [];
        }

        $multiplier = max(1, $sampleQty);

        return $param->chemicals
            ->map(function (Chemical $chem) use ($multiplier) {
                $baseQty = max(0.01, (float) ($chem->pivot->default_quantity ?? 1));
                $calcQty = round($baseQty * $multiplier, 2);
                if ((float) $chem->stock_qty > 0 && $calcQty > (float) $chem->stock_qty) {
                    $calcQty = (float) $chem->stock_qty;
                }

                return [
                    'chemical_id' => (string) $chem->id,
                    'quantity' => $calcQty,
                    'unit' => $chem->unit,
                    'unit_price' => (float) $chem->unit_price,
                    'stock_qty' => (float) $chem->stock_qty,
                    'notes' => (string) ($chem->pivot->notes ?? ''),
                ];
            })
            ->values()
            ->all();
    }
}
