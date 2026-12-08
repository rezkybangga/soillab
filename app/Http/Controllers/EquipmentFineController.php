<?php

namespace App\Http\Controllers;

use App\Models\EquipmentFine;
use App\Models\Invoice;
use App\Models\LabEquipment;
use App\Models\LabRegistration;
use App\Services\ActivityNoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EquipmentFineController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        if (!$user || !$user->canAccessFines()) {
            abort(403, 'Fitur Denda Alat hanya dapat diakses oleh PLP, Kepala Lab, Bendahara, dan Admin.');
        }

        $query = EquipmentFine::with(['registration', 'equipment', 'issuer', 'verifier'])->latest('issued_at');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $fines = $query->paginate(15)->withQueryString();
        $totalFinesAmount = (float) EquipmentFine::sum('amount');
        $unpaidFinesAmount = (float) EquipmentFine::where('status', 'unpaid')->sum('amount');
        $paidFinesAmount = (float) EquipmentFine::where('status', 'paid')->sum('amount');

        $registrations = LabRegistration::where('status', '!=', 'rejected')->latest()->get();
        $equipments = LabEquipment::orderBy('name')->get();
        $damageLevels = EquipmentFine::DAMAGE_LEVELS;

        return view('fines.index', compact(
            'fines',
            'totalFinesAmount',
            'unpaidFinesAmount',
            'paidFinesAmount',
            'registrations',
            'equipments',
            'damageLevels'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canAccessFines()) {
            abort(403, 'Anda tidak memiliki akses untuk membebankan denda.');
        }

        $data = $request->validate([
            'lab_registration_id' => ['required', 'exists:lab_registrations,id'],
            'lab_equipment_id' => ['nullable', 'exists:lab_equipments,id'],
            'equipment_name' => ['nullable', 'string', 'max:255'],
            'damage_level' => ['required', 'in:rusak_ringan,rusak_berat,hilang'],
            'description' => ['required', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'min:1000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $equipment = !empty($data['lab_equipment_id']) ? LabEquipment::find($data['lab_equipment_id']) : null;
        $equipmentName = $equipment ? ('[' . $equipment->code . '] ' . $equipment->name) : ($data['equipment_name'] ?: 'Peralatan Lab');

        DB::transaction(function () use ($data, $user, $equipment, $equipmentName) {
            $seq = EquipmentFine::count() + 1;
            $fineCode = 'DND/SL/' . date('Y') . '/' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            while (EquipmentFine::where('fine_code', $fineCode)->exists()) {
                $seq++;
                $fineCode = 'DND/SL/' . date('Y') . '/' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            }

            $fine = EquipmentFine::create([
                'fine_code' => $fineCode,
                'lab_registration_id' => $data['lab_registration_id'],
                'lab_equipment_id' => $equipment?->id,
                'equipment_name' => $equipmentName,
                'damage_level' => $data['damage_level'],
                'description' => $data['description'],
                'amount' => $data['amount'],
                'status' => 'unpaid',
                'issued_by' => $user->id,
                'issued_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            if ($equipment && in_array($data['damage_level'], ['rusak_ringan', 'rusak_berat'], true)) {
                $equipment->update(['condition' => $data['damage_level']]);
            }

            $reg = LabRegistration::with('invoice')->findOrFail($data['lab_registration_id']);
            if ($reg->invoice) {
                $reg->invoice->syncExtrasAndFines();
            } else {
                $invSeq = Invoice::count() + 1;
                Invoice::create([
                    'invoice_number' => 'INV/PRODI-IT/' . date('Y') . '/' . str_pad((string) $invSeq, 4, '0', STR_PAD_LEFT),
                    'lab_registration_id' => $reg->id,
                    'issued_by' => $user->id,
                    'issued_at' => now()->toDateString(),
                    'due_date' => now()->addDays(14)->toDateString(),
                    'analysis_fee' => $reg->totalAnalysisCost(),
                    'chemical_fee' => (float) $reg->chemicalItems()->sum('subtotal'),
                    'extra_chemical_fee' => (float) $reg->logbookExtraChemicals()->sum('subtotal'),
                    'equipment_fee' => 0,
                    'fine_fee' => (float) $reg->fines()->sum('amount'),
                    'discount' => 0,
                    'total_amount' => $reg->totalAnalysisCost() + (float) $reg->chemicalItems()->sum('subtotal') + (float) $reg->logbookExtraChemicals()->sum('subtotal') + (float) $reg->fines()->sum('amount'),
                    'status' => 'unpaid',
                    'paid_amount' => 0,
                    'notes' => 'Invoice otomatis termasuk denda kerusakan alat.',
                ]);
            }

            ActivityNoteService::record(
                'peringatan',
                'Denda Kerusakan Alat: ' . $fineCode,
                'Denda Rp ' . number_format((float) $fine->amount, 0, ',', '.') . ' dibebankan kepada ' . $reg->student_name . ' (' . $equipmentName . ').',
                'fines',
                $fine->id,
                'high'
            );
        });

        return response()->redirectToRoute('fines.index')->with('success', 'Denda kerusakan alat berhasil dibebankan ke mahasiswa dan masuk ke Invoice.');
    }

    public function markPaid(Request $request, EquipmentFine $fine): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canAccessFines()) {
            abort(403);
        }

        $data = $request->validate([
            'payment_method' => ['required', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $fine->update([
            'status' => 'paid',
            'paid_at' => now(),
            'verified_by' => $user->id,
            'payment_method' => $data['payment_method'],
            'notes' => $data['notes'] ?? $fine->notes,
        ]);

        return response()->redirectToRoute('fines.index')->with('success', 'Denda ' . $fine->fine_code . ' ditandai Lunas.');
    }

    public function destroy(EquipmentFine $fine): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canAccessFines()) {
            abort(403);
        }

        $reg = $fine->registration;
        $fine->delete();

        if ($reg && $reg->invoice) {
            $reg->invoice->syncExtrasAndFines();
        }

        return response()->redirectToRoute('fines.index')->with('success', 'Data denda berhasil dihapus dan Invoice disinkronkan.');
    }
}
