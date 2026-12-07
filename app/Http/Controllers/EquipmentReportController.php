<?php

namespace App\Http\Controllers;

use App\Exports\EquipmentReportsExport;
use App\Models\EquipmentReport;
use App\Models\LabRegistration;
use App\Services\ActivityNoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class EquipmentReportController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $query = EquipmentReport::with(['registration', 'submitter', 'verifier'])->latest('submitted_at');
        if ($user && $user->role === 'mahasiswa') {
            $query->where('submitted_by', $user->id);
        }

        $reports = $query->paginate(12);
        $registrations = LabRegistration::whereIn('status', ['in_lab', 'analysis_completed', 'completed'])
            ->when($user && $user->role === 'mahasiswa', fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('id')
            ->get();

        return view('equipment-reports.index', compact('reports', 'registrations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'lab_registration_id' => ['required', 'exists:lab_registrations,id'],
            'equipment_name' => ['required', 'string', 'max:255'],
            'equipment_code' => ['nullable', 'string', 'max:60'],
            'quantity' => ['required', 'integer', 'min:1'],
            'condition_before' => ['required', 'in:baik,rusak_ringan,rusak_berat,hilang'],
            'condition_after' => ['required', 'in:baik,rusak_ringan,rusak_berat,hilang'],
            'condition_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $report = EquipmentReport::create([
            'lab_registration_id' => $data['lab_registration_id'],
            'submitted_by' => Auth::id(),
            'submitted_at' => now(),
            'equipment_name' => $data['equipment_name'],
            'equipment_code' => $data['equipment_code'] ?? null,
            'quantity' => $data['quantity'],
            'condition_before' => $data['condition_before'],
            'condition_after' => $data['condition_after'],
            'condition_notes' => $data['condition_notes'] ?? null,
            'verification_status' => 'pending',
        ]);

        ActivityNoteService::record(
            'aktivitas',
            'Laporan Alat Diserahkan: ' . $report->equipment_name,
            Auth::user()?->name . ' menyerahkan laporan alat kondisi akhir: ' . $report->conditionLabel($report->condition_after) . '.',
            'equipment_reports',
            $report->id
        );

        return back()->with('success', 'Laporan pengembalian alat & kondisinya berhasil dikirim. Menunggu verifikasi PLP.');
    }

    public function verify(Request $request, EquipmentReport $equipmentReport): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canApprovePlp()) {
            abort(403, 'Hanya PLP, Kepala Lab, atau Admin yang dapat memverifikasi laporan alat.');
        }

        $data = $request->validate([
            'verification_status' => ['required', 'in:verified,needs_replacement'],
            'condition_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $equipmentReport->update([
            'verification_status' => $data['verification_status'],
            'condition_notes' => $data['condition_notes'] ?? $equipmentReport->condition_notes,
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);

        ActivityNoteService::record(
            'approval',
            'Verifikasi Alat: ' . $equipmentReport->equipment_name,
            'Status verifikasi: ' . $equipmentReport->verificationLabel() . ' oleh ' . $user->name . '.',
            'equipment_reports',
            $equipmentReport->id
        );

        return back()->with('success', 'Laporan kondisi alat berhasil diverifikasi.');
    }

    public function exportExcel()
    {
        return Excel::download(new EquipmentReportsExport(), 'rekap-laporan-alat-soillab-' . date('Ymd') . '.xlsx');
    }
}
