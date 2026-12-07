<?php

namespace App\Http\Controllers;

use App\Models\ClearanceForm;
use App\Models\LabRegistration;
use App\Services\ActivityNoteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ClearanceFormController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $query = ClearanceForm::with([
            'registration.invoice',
            'registration.equipmentReports',
            'plpSigner',
            'bendaharaSigner',
            'kpsSigner',
        ])->latest('requested_at');

        if ($user && $user->role === 'mahasiswa') {
            $query->whereHas('registration', fn ($q) => $q->where('user_id', $user->id));
        }

        $clearances = $query->paginate(12);
        $eligibleRegistrations = LabRegistration::whereDoesntHave('clearanceForm')
            ->whereIn('status', ['in_lab', 'analysis_completed', 'completed'])
            ->when($user && $user->role === 'mahasiswa', fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('id')
            ->get();

        return view('clearance.index', compact('clearances', 'eligibleRegistrations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'lab_registration_id' => ['required', 'exists:lab_registrations,id'],
        ]);

        $registration = LabRegistration::findOrFail($data['lab_registration_id']);
        $existing = $registration->clearanceForm;
        if ($existing) {
            return redirect()->route('clearance.show', $existing);
        }

        $seq = ClearanceForm::count() + 1;
        $number = 'BT/SL-IT/' . date('Y') . '/' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        while (ClearanceForm::where('clearance_number', $number)->exists()) {
            $seq++;
            $number = 'BT/SL-IT/' . date('Y') . '/' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        }

        $clearance = ClearanceForm::create([
            'clearance_number' => $number,
            'lab_registration_id' => $registration->id,
            'requested_at' => now(),
            'status' => 'pending',
        ]);

        ActivityNoteService::record(
            'aktivitas',
            'Form Bebas Tanggungan Diajukan: ' . $clearance->clearance_number,
            'Menunggu paraf PLP, Bendahara Prodi, dan Ketua Program Studi (KPS).',
            'clearance',
            $clearance->id
        );

        return redirect()
            ->route('clearance.show', $clearance)
            ->with('success', 'Form Bebas Tanggungan berhasil dibuat. Silakan mintakan paraf PLP, Bendahara, dan KPS.');
    }

    public function show(ClearanceForm $clearance): View
    {
        $clearance->load([
            'registration.invoice',
            'registration.equipmentReports.verifier',
            'registration.logbooks',
            'plpSigner',
            'bendaharaSigner',
            'kpsSigner',
        ]);

        return view('clearance.show', compact('clearance'));
    }

    public function signParaf(Request $request, ClearanceForm $clearance, string $role): RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        $allowed = match ($role) {
            'plp' => $user->canApprovePlp(),
            'bendahara' => $user->canApproveBendahara(),
            'kps' => $user->canApproveKps(),
            default => false,
        };

        if (!$allowed) {
            abort(403, 'Anda tidak berwenang memberikan paraf ' . strtoupper($role) . '.');
        }

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $prefix = match ($role) {
            'plp' => 'PLP',
            'bendahara' => 'BND',
            'kps' => 'KPS',
        };
        $parafCode = 'PRF-' . $prefix . '-' . date('Y') . str_pad((string) $clearance->id, 4, '0', STR_PAD_LEFT);

        $clearance->update([
            "{$role}_signed_by" => $user->id,
            "{$role}_signed_at" => now(),
            "{$role}_paraf_code" => $parafCode,
            "{$role}_note" => $data['note'] ?? ('Diparaf oleh ' . $user->name),
        ]);

        $clearance->refresh();
        if ($clearance->isFullySigned()) {
            $clearance->update(['status' => 'approved']);
            $clearance->registration->update(['status' => 'completed']);
        } else {
            $clearance->update(['status' => 'in_progress']);
        }

        ActivityNoteService::record(
            'approval',
            'Paraf ' . strtoupper($role) . ' Bebas Tanggungan: ' . $clearance->clearance_number,
            $user->name . ' membubuhkan paraf (' . $parafCode . '). Progress: ' . $clearance->signedCount() . '/3 paraf.',
            'clearance',
            $clearance->id
        );

        return back()->with('success', 'Paraf ' . strtoupper($role) . ' berhasil dibubuhkan (' . $parafCode . ').');
    }

    public function exportPdf(ClearanceForm $clearance)
    {
        $clearance->load([
            'registration.invoice',
            'registration.equipmentReports',
            'plpSigner',
            'bendaharaSigner',
            'kpsSigner',
        ]);

        $pdf = Pdf::loadView('pdf.clearance', compact('clearance'))->setPaper('a4', 'portrait');
        return $pdf->stream('Bebas-Tanggungan-' . str_replace('/', '-', $clearance->clearance_number) . '.pdf');
    }
}
