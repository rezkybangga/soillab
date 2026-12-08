<?php

namespace App\Http\Controllers;

use App\Exports\LogbooksExport;
use App\Models\Chemical;
use App\Models\ChemicalStockLog;
use App\Models\Invoice;
use App\Models\LabEquipment;
use App\Models\LabLogbook;
use App\Models\LabRegistration;
use App\Models\LogbookExtraChemical;
use App\Services\ActivityNoteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class LogbookController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $query = LabLogbook::with(['registration', 'user', 'equipment', 'chemical', 'extraChemicals.chemical', 'verifier'])
            ->orderByDesc('log_date')
            ->orderByDesc('check_in_time');

        if ($user && $user->role === 'mahasiswa') {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('registration_id')) {
            $query->where('lab_registration_id', $request->integer('registration_id'));
        }

        $logbooks = $query->paginate(12)->withQueryString();

        $activeRegistrations = LabRegistration::with(['chemicalItems.chemical'])
            ->whereIn('status', ['in_lab', 'analysis_completed'])
            ->when($user && $user->role === 'mahasiswa', fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('id')
            ->get();

        $equipments = LabEquipment::orderBy('name')->get();
        $chemicals = Chemical::where('stock_qty', '>', 0)->orderBy('name')->get();
        $chemicalsJs = $chemicals->map(fn ($c) => [
            'id' => $c->id,
            'code' => $c->code,
            'name' => $c->name,
            'unit' => $c->unit,
            'stock' => (float) $c->stock_qty,
            'price' => (float) $c->unit_price,
        ])->values();

        $registrationChemicalsMap = [];
        foreach ($activeRegistrations as $reg) {
            $registrationChemicalsMap[$reg->id] = $reg->chemicalItems->map(fn ($item) => [
                'code' => $item->chemical?->code ?? '-',
                'name' => $item->chemical?->name ?? 'Bahan Kimia',
                'quantity' => (float) $item->quantity,
                'unit' => $item->unit,
                'subtotal' => (float) $item->subtotal,
            ])->values()->all();
        }

        return view('logbooks.index', compact(
            'logbooks',
            'activeRegistrations',
            'equipments',
            'chemicals',
            'chemicalsJs',
            'registrationChemicalsMap'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'lab_registration_id' => ['required', 'exists:lab_registrations,id'],
            'log_date' => ['required', 'date'],
            'check_in_time' => ['required', 'string', 'max:10'],
            'check_out_time' => ['nullable', 'string', 'max:10'],
            'activity' => ['required', 'string', 'max:2000'],
            'lab_equipment_id' => ['nullable', 'exists:lab_equipments,id'],
            'equipment_used' => ['nullable', 'string', 'max:500'],
            'equipment_condition' => ['nullable', 'in:baik,rusak_ringan,rusak_berat'],
            'chemicals_used' => ['nullable', 'string', 'max:500'],
            'chemical_id' => ['nullable', 'exists:chemicals,id'],
            'chemical_qty_used' => ['nullable', 'numeric', 'min:0.01'],
            'extra_chemicals' => ['nullable', 'array'],
            'extra_chemicals.*.chemical_id' => ['nullable', 'exists:chemicals,id'],
            'extra_chemicals.*.quantity' => ['nullable', 'numeric', 'min:0.01'],
            'lab_condition' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $registration = LabRegistration::with(['chemicalItems.chemical', 'invoice'])->findOrFail($data['lab_registration_id']);
        if (!in_array($registration->status, ['in_lab', 'analysis_completed', 'completed'], true)) {
            return back()->with('error', 'Logbook hanya dapat diisi setelah pendaftaran disetujui dan FORM Analisis dikirim.');
        }

        // Kumpulkan tambahan bahan kimia opsional dari tombol "+"
        $extraItems = [];
        foreach ($data['extra_chemicals'] ?? [] as $row) {
            if (!empty($row['chemical_id']) && !empty($row['quantity']) && (float) $row['quantity'] > 0) {
                $extraItems[] = [
                    'chemical_id' => (int) $row['chemical_id'],
                    'quantity' => (float) $row['quantity'],
                ];
            }
        }

        // Validasi stok untuk single chemical (legacy) dan extra_chemicals (+)
        if (!empty($data['chemical_id']) && !empty($data['chemical_qty_used'])) {
            $chem = Chemical::findOrFail($data['chemical_id']);
            if ((float) $data['chemical_qty_used'] > (float) $chem->stock_qty) {
                return back()->withInput()->with('error', 'Pemakaian bahan kimia melebihi stok tersedia (' . $chem->stock_qty . ' ' . $chem->unit . ').');
            }
        }

        $neededByChem = [];
        foreach ($extraItems as $item) {
            $neededByChem[$item['chemical_id']] = ($neededByChem[$item['chemical_id']] ?? 0) + $item['quantity'];
        }
        foreach ($neededByChem as $chemId => $totalNeed) {
            $chem = Chemical::findOrFail($chemId);
            if ($totalNeed > (float) $chem->stock_qty) {
                return back()->withInput()->with('error', 'Tambahan bahan kimia "' . $chem->name . '" melebihi stok tersedia (' . $chem->stock_qty . ' ' . $chem->unit . ').');
            }
        }

        DB::transaction(function () use ($data, $registration, $extraItems) {
            $equipment = !empty($data['lab_equipment_id'])
                ? LabEquipment::find($data['lab_equipment_id'])
                : null;

            $equipmentLabel = $equipment
                ? '[' . $equipment->code . '] ' . $equipment->name
                : ($data['equipment_used'] ?? null);

            $formChemSummary = $registration->chemicalItems
                ->map(fn ($i) => ($i->chemical?->name ?? '-') . ' (' . $i->quantity . ' ' . $i->unit . ')')
                ->implode(', ');

            $logbook = LabLogbook::create([
                'lab_registration_id' => $registration->id,
                'user_id' => Auth::id(),
                'log_date' => $data['log_date'],
                'check_in_time' => $data['check_in_time'],
                'check_out_time' => $data['check_out_time'] ?? null,
                'activity' => $data['activity'],
                'lab_equipment_id' => $equipment?->id,
                'equipment_used' => $equipmentLabel,
                'equipment_condition' => $data['equipment_condition'] ?? 'baik',
                'chemicals_used' => !empty($data['chemicals_used']) ? $data['chemicals_used'] : ($formChemSummary ?: null),
                'chemical_id' => $data['chemical_id'] ?? null,
                'chemical_qty_used' => $data['chemical_qty_used'] ?? null,
                'lab_condition' => $data['lab_condition'],
                'notes' => $data['notes'] ?? null,
            ]);

            if (!empty($data['chemical_id']) && !empty($data['chemical_qty_used'])) {
                $chem = Chemical::lockForUpdate()->findOrFail($data['chemical_id']);
                $qty = (float) $data['chemical_qty_used'];
                $before = (float) $chem->stock_qty;
                $after = max(0, $before - $qty);
                $chem->update(['stock_qty' => $after]);

                ChemicalStockLog::create([
                    'chemical_id' => $chem->id,
                    'user_id' => Auth::id(),
                    'type' => 'out',
                    'quantity' => $qty,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'reference' => 'LOGBOOK-' . $registration->registration_code,
                    'notes' => 'Pemakaian dari Logbook Lab #' . $logbook->id,
                ]);
            }

            $extraSubtotalSum = 0;
            foreach ($extraItems as $item) {
                $chem = Chemical::lockForUpdate()->findOrFail($item['chemical_id']);
                $qty = $item['quantity'];
                $before = (float) $chem->stock_qty;
                $after = max(0, $before - $qty);
                $chem->update(['stock_qty' => $after]);

                $unitPrice = (float) $chem->unit_price;
                $subtotal = round($qty * $unitPrice, 2);
                $extraSubtotalSum += $subtotal;

                LogbookExtraChemical::create([
                    'lab_logbook_id' => $logbook->id,
                    'lab_registration_id' => $registration->id,
                    'chemical_id' => $chem->id,
                    'quantity' => $qty,
                    'unit' => $chem->unit,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);

                ChemicalStockLog::create([
                    'chemical_id' => $chem->id,
                    'user_id' => Auth::id(),
                    'type' => 'out',
                    'quantity' => $qty,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'reference' => 'LOGBOOK-EXTRA-' . $registration->registration_code,
                    'notes' => 'Tambahan bahan kimia (+) di Logbook Lab #' . $logbook->id,
                ]);
            }

            if ($extraSubtotalSum > 0) {
                $invoice = $registration->invoice;
                if (!$invoice) {
                    $seq = Invoice::count() + 1;
                    $invoice = Invoice::create([
                        'invoice_number' => 'INV/PRODI-IT/' . date('Y') . '/' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                        'lab_registration_id' => $registration->id,
                        'issued_by' => Auth::id(),
                        'issued_at' => now()->toDateString(),
                        'due_date' => now()->addDays(14)->toDateString(),
                        'analysis_fee' => $registration->totalAnalysisCost(),
                        'chemical_fee' => (float) $registration->chemicalItems()->sum('subtotal'),
                        'extra_chemical_fee' => $extraSubtotalSum,
                        'equipment_fee' => 0,
                        'fine_fee' => (float) $registration->fines()->sum('amount'),
                        'discount' => 0,
                        'total_amount' => $registration->totalAnalysisCost() + (float) $registration->chemicalItems()->sum('subtotal') + $extraSubtotalSum,
                        'status' => 'unpaid',
                        'paid_amount' => 0,
                        'notes' => 'Invoice otomatis termasuk tambahan bahan kimia di Logbook.',
                    ]);
                } else {
                    $invoice->syncExtrasAndFines();
                }
            }

            ActivityNoteService::record(
                'aktivitas',
                'Logbook Lab Diisi: ' . $registration->registration_code,
                Auth::user()?->name . ' mencatat kegiatan lab' . ($extraSubtotalSum > 0 ? ' + tambahan bahan kimia (Rp ' . number_format($extraSubtotalSum, 0, ',', '.') . ' otomatis masuk Invoice).' : '.'),
                'logbooks',
                $logbook->id
            );
        });

        return back()->with('success', 'Logbook aktivitas laboratorium berhasil dicatat.' . (count($extraItems) > 0 ? ' Tambahan bahan kimia otomatis ditambahkan ke Invoice.' : ''));
    }

    public function verify(LabLogbook $logbook): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canApprovePlp()) {
            abort(403, 'Hanya PLP, Kepala Lab, atau Admin yang dapat memverifikasi logbook.');
        }

        $logbook->update([
            'plp_verified_by' => $user->id,
            'plp_verified_at' => now(),
        ]);

        return back()->with('success', 'Entri logbook berhasil diverifikasi PLP.');
    }

    public function destroy(LabLogbook $logbook): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || (!$user->isAdmin() && $logbook->user_id !== $user->id)) {
            abort(403);
        }

        $reg = $logbook->registration;
        $logbook->delete();

        if ($reg && $reg->invoice) {
            $reg->invoice->syncExtrasAndFines();
        }

        return back()->with('success', 'Entri logbook dihapus dan total invoice disinkronkan.');
    }

    public function exportPdf()
    {
        $logbooks = LabLogbook::with(['registration', 'user', 'equipment', 'chemical', 'extraChemicals.chemical', 'verifier'])
            ->orderByDesc('log_date')
            ->get();

        $pdf = Pdf::loadView('pdf.logbooks', compact('logbooks'))->setPaper('a4', 'landscape');
        return $pdf->stream('rekap-logbook-soillab-' . date('Ymd') . '.pdf');
    }

    public function exportExcel()
    {
        return Excel::download(new LogbooksExport(), 'rekap-logbook-soillab-' . date('Ymd') . '.xlsx');
    }
}
