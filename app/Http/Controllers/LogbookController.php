<?php

namespace App\Http\Controllers;

use App\Exports\LogbooksExport;
use App\Models\Chemical;
use App\Models\ChemicalStockLog;
use App\Models\LabLogbook;
use App\Models\LabRegistration;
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
        $query = LabLogbook::with(['registration', 'user', 'chemical', 'verifier'])
            ->orderByDesc('log_date')
            ->orderByDesc('check_in_time');

        if ($user && $user->role === 'mahasiswa') {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('registration_id')) {
            $query->where('lab_registration_id', $request->integer('registration_id'));
        }

        $logbooks = $query->paginate(12)->withQueryString();

        $activeRegistrations = LabRegistration::whereIn('status', ['in_lab', 'analysis_completed'])
            ->when($user && $user->role === 'mahasiswa', fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('id')
            ->get();

        $chemicals = Chemical::orderBy('name')->get();

        return view('logbooks.index', compact('logbooks', 'activeRegistrations', 'chemicals'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'lab_registration_id' => ['required', 'exists:lab_registrations,id'],
            'log_date' => ['required', 'date'],
            'check_in_time' => ['required', 'string', 'max:10'],
            'check_out_time' => ['nullable', 'string', 'max:10'],
            'activity' => ['required', 'string', 'max:2000'],
            'equipment_used' => ['nullable', 'string', 'max:500'],
            'chemicals_used' => ['nullable', 'string', 'max:500'],
            'chemical_id' => ['nullable', 'exists:chemicals,id'],
            'chemical_qty_used' => ['nullable', 'numeric', 'min:0.01'],
            'lab_condition' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $registration = LabRegistration::findOrFail($data['lab_registration_id']);
        if (!in_array($registration->status, ['in_lab', 'analysis_completed', 'completed'], true)) {
            return back()->with('error', 'Logbook hanya dapat diisi setelah pendaftaran disetujui dan FORM Analisis dikirim.');
        }

        if (!empty($data['chemical_id']) && !empty($data['chemical_qty_used'])) {
            $chem = Chemical::findOrFail($data['chemical_id']);
            if ((float) $data['chemical_qty_used'] > (float) $chem->stock_qty) {
                return back()->withInput()->with('error', 'Pemakaian bahan kimia melebihi stok tersedia (' . $chem->stock_qty . ' ' . $chem->unit . ').');
            }
        }

        DB::transaction(function () use ($data, $registration) {
            $logbook = LabLogbook::create([
                'lab_registration_id' => $registration->id,
                'user_id' => Auth::id(),
                'log_date' => $data['log_date'],
                'check_in_time' => $data['check_in_time'],
                'check_out_time' => $data['check_out_time'] ?? null,
                'activity' => $data['activity'],
                'equipment_used' => $data['equipment_used'] ?? null,
                'chemicals_used' => $data['chemicals_used'] ?? null,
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
                    'notes' => 'Pemakaian otomatis dari Logbook Lab #' . $logbook->id,
                ]);
            }

            ActivityNoteService::record(
                'aktivitas',
                'Logbook Lab Diisi: ' . $registration->registration_code,
                Auth::user()?->name . ' mencatat kegiatan lab: ' . mb_strimwidth($data['activity'], 0, 100, '...'),
                'logbooks',
                $logbook->id
            );
        });

        return back()->with('success', 'Logbook aktivitas laboratorium berhasil dicatat.');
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

        $logbook->delete();
        return back()->with('success', 'Entri logbook dihapus.');
    }

    public function exportPdf()
    {
        $logbooks = LabLogbook::with(['registration', 'user', 'chemical', 'verifier'])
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
