<?php

namespace App\Livewire;

use App\Models\AnalysisFormItem;
use App\Models\AnalysisParameter;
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

    public float $chemicalFee = 0;
    public float $equipmentFee = 0;
    public float $discount = 0;
    public string $invoiceNotes = '';

    public function mount(LabRegistration $registration): void
    {
        $this->registration = $registration;

        $existingItems = $registration->items()->with('parameter')->get();
        if ($existingItems->isNotEmpty()) {
            foreach ($existingItems as $item) {
                $this->rows[] = [
                    'analysis_parameter_id' => (string) $item->analysis_parameter_id,
                    'sample_code' => $item->sample_code,
                    'sample_quantity' => (int) $item->sample_quantity,
                    'unit_price' => (float) $item->unit_price,
                    'notes' => (string) ($item->notes ?? ''),
                ];
            }
        } else {
            $firstParam = AnalysisParameter::where('is_active', true)->orderBy('id')->first();
            $this->rows[] = [
                'analysis_parameter_id' => $firstParam ? (string) $firstParam->id : '',
                'sample_code' => 'SMP-01..0' . max(1, (int) $registration->sample_count),
                'sample_quantity' => max(1, (int) $registration->sample_count),
                'unit_price' => $firstParam ? (float) $firstParam->price : 0,
                'notes' => '',
            ];
        }

        $invoice = $registration->invoice;
        if ($invoice) {
            $this->chemicalFee = (float) $invoice->chemical_fee;
            $this->equipmentFee = (float) $invoice->equipment_fee;
            $this->discount = (float) $invoice->discount;
            $this->invoiceNotes = (string) ($invoice->notes ?? '');
        }
    }

    public function addRow(): void
    {
        $firstParam = AnalysisParameter::where('is_active', true)->orderBy('id')->first();
        $this->rows[] = [
            'analysis_parameter_id' => $firstParam ? (string) $firstParam->id : '',
            'sample_code' => 'SMP-0' . (count($this->rows) + 1),
            'sample_quantity' => max(1, (int) $this->registration->sample_count),
            'unit_price' => $firstParam ? (float) $firstParam->price : 0,
            'notes' => '',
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
                $this->rows[$idx]['unit_price'] = (float) $param->price;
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

    public function getGrandTotalProperty(): float
    {
        return max(0, $this->analysisTotal + $this->chemicalFee + $this->equipmentFee - $this->discount);
    }

    public function saveForm()
    {
        $this->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.analysis_parameter_id' => ['required', 'exists:analysis_parameters,id'],
            'rows.*.sample_code' => ['required', 'string', 'max:60'],
            'rows.*.sample_quantity' => ['required', 'integer', 'min:1'],
            'chemicalFee' => ['numeric', 'min:0'],
            'equipmentFee' => ['numeric', 'min:0'],
            'discount' => ['numeric', 'min:0'],
        ], [
            'rows.*.analysis_parameter_id.required' => 'Pilih parameter uji pada setiap baris.',
            'rows.*.sample_code.required' => 'Kode sampel wajib diisi.',
        ]);

        DB::transaction(function () {
            $this->registration->items()->delete();

            $analysisTotal = 0;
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
            }

            $newStatus = in_array($this->registration->status, ['approved_for_form', 'pending_kps', 'pending_plp'], true)
                ? 'in_lab'
                : $this->registration->status;

            $this->registration->update([
                'form_submitted_at' => $this->registration->form_submitted_at ?? now(),
                'status' => $newStatus,
            ]);

            $totalAmount = max(0, $analysisTotal + $this->chemicalFee + $this->equipmentFee - $this->discount);
            $existingInvoice = $this->registration->invoice;
            if ($existingInvoice) {
                $existingInvoice->update([
                    'analysis_fee' => $analysisTotal,
                    'chemical_fee' => $this->chemicalFee,
                    'equipment_fee' => $this->equipmentFee,
                    'discount' => $this->discount,
                    'total_amount' => $totalAmount,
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
                    'chemical_fee' => $this->chemicalFee,
                    'equipment_fee' => $this->equipmentFee,
                    'discount' => $this->discount,
                    'total_amount' => $totalAmount,
                    'status' => 'unpaid',
                    'paid_amount' => 0,
                    'notes' => $this->invoiceNotes ?: 'Tagihan resmi Prodi Ilmu Tanah berdasarkan FORM Analisis.',
                ]);
            }

            ActivityNoteService::record(
                'aktivitas',
                'FORM Analisis Disimpan: ' . $this->registration->registration_code,
                'FORM Analisis & Invoice Prodi sebesar Rp ' . number_format($totalAmount, 0, ',', '.') . ' dibuat/diperbarui. Mahasiswa wajib mengisi Logbook lab.',
                'registrations',
                $this->registration->id
            );
        });

        session()->flash('success', 'FORM Analisis berhasil disimpan, status beralih ke Aktif di Lab, dan Invoice Prodi otomatis diperbarui.');

        return redirect()->route('registrations.show', $this->registration);
    }

    public function render()
    {
        return view('livewire.analysis-form-builder', [
            'parameters' => AnalysisParameter::where('is_active', true)->orderBy('code')->get(),
        ]);
    }
}
