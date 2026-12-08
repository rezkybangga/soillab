<?php

namespace App\Http\Controllers;

use App\Exports\RegistrationsExport;
use App\Models\AnalysisFormItem;
use App\Models\AnalysisParameter;
use App\Models\Chemical;
use App\Models\LabEquipment;
use App\Models\LabRegistration;
use App\Models\LabRoom;
use App\Services\ActivityNoteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class LabRegistrationController extends Controller
{
    public function index(): View
    {
        return view('registrations.index');
    }

    public function create(): View
    {
        $parameters = AnalysisParameter::where('is_active', true)->orderBy('code')->get();
        $rooms = LabRoom::where('is_active', true)->orderBy('code')->get();
        return view('registrations.create', compact('parameters', 'rooms'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_name' => ['required', 'string', 'max:255'],
            'student_nim' => ['required', 'string', 'max:40'],
            'prodi' => ['required', 'string', 'max:100'],
            'institution_type' => ['required', 'in:unej,other'],
            'university_other' => ['required_if:institution_type,other', 'nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'research_title' => ['required', 'string', 'max:255'],
            'supervisor_name' => ['required', 'string', 'max:255'],
            'sample_type' => ['required', 'string', 'max:100'],
            'sample_origin' => ['required', 'string', 'max:255'],
            'sample_count' => ['required', 'integer', 'min:1', 'max:500'],
            'lab_room_id' => ['nullable', 'exists:lab_rooms,id'],
            'planned_start_date' => ['required', 'date'],
            'planned_end_date' => ['required', 'date', 'after_or_equal:planned_start_date'],
        ]);

        $seq = LabRegistration::count() + 1;
        $code = 'SL-' . date('Y') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        while (LabRegistration::where('registration_code', $code)->exists()) {
            $seq++;
            $code = 'SL-' . date('Y') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        }

        $university = $data['institution_type'] === 'other'
            ? trim((string) $data['university_other'])
            : 'Universitas Jember';

        $registration = LabRegistration::create([
            'registration_code' => $code,
            'user_id' => Auth::id(),
            'student_name' => $data['student_name'],
            'student_nim' => $data['student_nim'],
            'prodi' => $data['prodi'],
            'university' => $university,
            'phone' => $data['phone'] ?? null,
            'research_title' => $data['research_title'],
            'supervisor_name' => $data['supervisor_name'],
            'sample_type' => $data['sample_type'],
            'sample_origin' => $data['sample_origin'],
            'sample_count' => $data['sample_count'],
            'lab_room_id' => $data['lab_room_id'] ?? null,
            'planned_start_date' => $data['planned_start_date'],
            'planned_end_date' => $data['planned_end_date'],
            'status' => 'pending_plp',
        ]);

        ActivityNoteService::record(
            'aktivitas',
            'Pendaftaran Lab Baru: ' . $registration->registration_code,
            $registration->student_name . ' (' . $registration->student_nim . ') mendaftar masuk Lab Ilmu Tanah. Menunggu persetujuan PLP / Kepala Lab.',
            'registrations',
            $registration->id
        );

        return redirect()
            ->route('registrations.show', $registration)
            ->with('success', 'Pendaftaran laboratorium berhasil dikirim dengan kode ' . $registration->registration_code . '. Menunggu persetujuan PLP / Kepala Lab.');
    }

    public function show(LabRegistration $registration): View
    {
        $registration->load([
            'student',
            'labRoom',
            'plpApprover',
            'kpsApprover',
            'rejector',
            'items.parameter',
            'items.tester',
            'chemicalItems.chemical',
            'chemicalItems.parameter',
            'logbooks.user',
            'logbooks.equipment',
            'logbooks.chemical',
            'logbooks.extraChemicals.chemical',
            'logbooks.verifier',
            'invoice.issuer',
            'invoice.verifier',
            'fines.equipment',
            'equipmentReports.submitter',
            'equipmentReports.verifier',
            'clearanceForm.plpSigner',
            'clearanceForm.bendaharaSigner',
            'clearanceForm.kpsSigner',
        ]);

        $chemicals = Chemical::where('stock_qty', '>', 0)->orderBy('name')->get();
        $equipments = LabEquipment::orderBy('name')->get();

        return view('registrations.show', compact('registration', 'chemicals', 'equipments'));
    }

    public function approvePlp(Request $request, LabRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canApprovePlp()) {
            abort(403, 'Hanya PLP, Kepala Lab, atau Admin yang dapat menyetujui tahap ini.');
        }

        if ($registration->status !== 'pending_plp') {
            return back()->with('error', 'Status permohonan tidak berada pada tahap menunggu persetujuan PLP.');
        }

        $data = $request->validate([
            'plp_note' => ['nullable', 'string', 'max:500'],
        ]);

        $registration->update([
            'status' => 'pending_kps',
            'plp_approved_by' => $user->id,
            'plp_approved_at' => now(),
            'plp_note' => $data['plp_note'] ?? 'Disetujui oleh PLP / Kepala Lab.',
        ]);

        ActivityNoteService::record(
            'approval',
            'Persetujuan PLP/Ka.Lab: ' . $registration->registration_code,
            $user->name . ' menyetujui permohonan ' . $registration->student_name . '. Diteruskan ke Ketua Program Studi (KPS).',
            'registrations',
            $registration->id
        );

        return back()->with('success', 'Permohonan disetujui PLP / Kepala Lab dan diteruskan ke Ketua Program Studi (KPS).');
    }

    public function approveKps(Request $request, LabRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canApproveKps()) {
            abort(403, 'Hanya Ketua Program Studi (KPS) atau Admin yang dapat menyetujui tahap ini.');
        }

        if ($registration->status !== 'pending_kps') {
            return back()->with('error', 'Permohonan belum disetujui PLP atau sudah diproses.');
        }

        $data = $request->validate([
            'kps_note' => ['nullable', 'string', 'max:500'],
        ]);

        $registration->update([
            'status' => 'approved_for_form',
            'kps_approved_by' => $user->id,
            'kps_approved_at' => now(),
            'kps_note' => $data['kps_note'] ?? 'Disetujui oleh Ketua Program Studi.',
        ]);

        ActivityNoteService::record(
            'approval',
            'Persetujuan KPS: ' . $registration->registration_code,
            $user->name . ' menyetujui permohonan ' . $registration->student_name . '. Mahasiswa dipersilakan mengisi FORM Analisis.',
            'registrations',
            $registration->id
        );

        return back()->with('success', 'Permohonan disetujui KPS! Selanjutnya silakan isi FORM Analisis Sampel Tanah.');
    }

    public function reject(Request $request, LabRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->isStaff()) {
            abort(403, 'Anda tidak memiliki hak akses menolak permohonan.');
        }

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $registration->update([
            'status' => 'rejected',
            'rejected_by' => $user->id,
            'rejected_at' => now(),
            'rejection_reason' => $data['rejection_reason'],
        ]);

        ActivityNoteService::record(
            'peringatan',
            'Permohonan Ditolak: ' . $registration->registration_code,
            'Ditolak oleh ' . $user->name . '. Alasan: ' . $data['rejection_reason'],
            'registrations',
            $registration->id,
            'high'
        );

        return back()->with('success', 'Permohonan telah ditandai sebagai ditolak.');
    }

    public function editForm(LabRegistration $registration): View|RedirectResponse
    {
        if (in_array($registration->status, ['pending_plp', 'pending_kps', 'rejected'], true)) {
            return redirect()
                ->route('registrations.show', $registration)
                ->with('error', 'FORM Analisis hanya dapat diisi setelah disetujui oleh PLP/Ka.Lab dan Ketua Program Studi.');
        }

        return view('registrations.form', compact('registration'));
    }

    public function saveResults(Request $request, LabRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || (!$user->canApprovePlp() && !$user->isAdmin())) {
            abort(403, 'Hanya PLP / Kepala Lab / Admin yang dapat menginput hasil analisa lab.');
        }

        $data = $request->validate([
            'results' => ['required', 'array'],
            'results.*.result_value' => ['nullable', 'string', 'max:100'],
            'results.*.result_interpretation' => ['nullable', 'string', 'max:100'],
            'results.*.notes' => ['nullable', 'string', 'max:500'],
            'analysis_summary' => ['nullable', 'string', 'max:2000'],
            'mark_completed' => ['nullable', 'boolean'],
        ]);

        foreach ($data['results'] as $itemId => $values) {
            $item = AnalysisFormItem::where('lab_registration_id', $registration->id)->find($itemId);
            if ($item) {
                $item->update([
                    'result_value' => $values['result_value'] ?? null,
                    'result_interpretation' => $values['result_interpretation'] ?? null,
                    'notes' => $values['notes'] ?? null,
                    'tested_by' => $user->id,
                    'tested_at' => now(),
                ]);
            }
        }

        $updates = [
            'analysis_summary' => $data['analysis_summary'] ?? $registration->analysis_summary,
        ];

        if ($request->boolean('mark_completed')) {
            if (!$registration->certificate_number) {
                $seq = LabRegistration::whereNotNull('certificate_number')->count() + 1;
                $updates['certificate_number'] = 'SERT/SL-IT/' . date('Y') . '/' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            }
            $updates['analysis_completed_at'] = now();
            if ($registration->status === 'in_lab') {
                $updates['status'] = 'analysis_completed';
            }
        }

        $registration->update($updates);

        ActivityNoteService::record(
            'aktivitas',
            'Hasil Uji Analisa Disimpan: ' . $registration->registration_code,
            'Hasil pengujian sampel tanah diperbarui oleh ' . $user->name . '.',
            'registrations',
            $registration->id
        );

        return back()->with('success', 'Hasil uji analisis tanah berhasil disimpan.');
    }

    public function exportPdfCertificate(LabRegistration $registration)
    {
        $registration->load(['items.parameter', 'items.tester', 'plpApprover', 'kpsApprover']);

        $pdf = Pdf::loadView('pdf.certificate', compact('registration'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream('Sertifikat-Hasil-Uji-' . $registration->registration_code . '.pdf');
    }

    public function exportExcel()
    {
        return Excel::download(new RegistrationsExport(), 'rekap-pendaftaran-soillab-' . date('Ymd') . '.xlsx');
    }
}
