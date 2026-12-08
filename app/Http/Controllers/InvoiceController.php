<?php

namespace App\Http\Controllers;

use App\Exports\InvoicesExport;
use App\Models\Invoice;
use App\Models\LabRegistration;
use App\Services\ActivityNoteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $query = Invoice::with(['registration', 'issuer', 'verifier'])->latest('issued_at');

        if ($user && $user->role === 'mahasiswa') {
            $query->whereHas('registration', fn ($q) => $q->where('user_id', $user->id));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $invoices = $query->paginate(12)->withQueryString();
        $registrations = LabRegistration::whereDoesntHave('invoice')
            ->whereIn('status', ['approved_for_form', 'in_lab', 'analysis_completed', 'completed'])
            ->get();

        return view('invoices.index', compact('invoices', 'registrations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->isStaff()) {
            abort(403, 'Hanya staf Prodi / Lab yang dapat menerbitkan invoice.');
        }

        $data = $request->validate([
            'lab_registration_id' => ['required', 'exists:lab_registrations,id'],
            'analysis_fee' => ['required', 'numeric', 'min:0'],
            'chemical_fee' => ['nullable', 'numeric', 'min:0'],
            'equipment_fee' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $chemFee = (float) ($data['chemical_fee'] ?? 0);
        $eqFee = (float) ($data['equipment_fee'] ?? 0);
        $discount = (float) ($data['discount'] ?? 0);
        $total = max(0, (float) $data['analysis_fee'] + $chemFee + $eqFee - $discount);

        $seq = Invoice::count() + 1;
        $invNumber = 'INV/PRODI-IT/' . date('Y') . '/' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        while (Invoice::where('invoice_number', $invNumber)->exists()) {
            $seq++;
            $invNumber = 'INV/PRODI-IT/' . date('Y') . '/' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        }

        $invoice = Invoice::create([
            'invoice_number' => $invNumber,
            'lab_registration_id' => $data['lab_registration_id'],
            'issued_by' => $user->id,
            'issued_at' => now()->toDateString(),
            'due_date' => $data['due_date'],
            'analysis_fee' => $data['analysis_fee'],
            'chemical_fee' => $chemFee,
            'equipment_fee' => $eqFee,
            'discount' => $discount,
            'total_amount' => $total,
            'status' => 'unpaid',
            'paid_amount' => 0,
            'notes' => $data['notes'] ?? null,
        ]);

        ActivityNoteService::record(
            'aktivitas',
            'Invoice Prodi Diterbitkan: ' . $invoice->invoice_number,
            'Tagihan sebesar Rp ' . number_format($total, 0, ',', '.') . ' diterbitkan untuk mahasiswa.',
            'invoices',
            $invoice->id
        );

        return redirect()->route('invoices.show', $invoice)->with('success', 'Invoice Prodi berhasil diterbitkan.');
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load([
            'registration.items.parameter',
            'registration.chemicalItems.chemical',
            'registration.logbookExtraChemicals.chemical',
            'registration.logbookExtraChemicals.logbook',
            'registration.fines.equipment',
            'issuer',
            'verifier',
        ]);
        return view('invoices.show', compact('invoice'));
    }

    public function markPaid(Request $request, Invoice $invoice): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canApproveBendahara()) {
            abort(403, 'Hanya Bendahara Prodi atau Admin yang dapat memverifikasi pembayaran invoice.');
        }

        $data = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $paid = (float) $data['paid_amount'];
        $status = $paid >= (float) $invoice->total_amount ? 'paid' : 'partial';

        $invoice->update([
            'paid_amount' => $paid,
            'status' => $status,
            'paid_at' => now(),
            'payment_method' => $data['payment_method'],
            'verified_by' => $user->id,
            'notes' => $data['notes'] ?? $invoice->notes,
        ]);

        ActivityNoteService::record(
            'approval',
            'Pembayaran Invoice: ' . $invoice->invoice_number,
            'Status: ' . $invoice->statusLabel() . ' (Rp ' . number_format($paid, 0, ',', '.') . ') diverifikasi oleh ' . $user->name . '.',
            'invoices',
            $invoice->id
        );

        return back()->with('success', 'Pembayaran invoice berhasil diverifikasi (' . $invoice->statusLabel() . ').');
    }

    public function exportPdf(Invoice $invoice)
    {
        $invoice->load([
            'registration.items.parameter',
            'registration.chemicalItems.chemical',
            'registration.logbookExtraChemicals.chemical',
            'registration.logbookExtraChemicals.logbook',
            'registration.fines.equipment',
            'issuer',
            'verifier',
        ]);
        $pdf = Pdf::loadView('pdf.invoice', compact('invoice'))->setPaper('a4', 'portrait');
        return $pdf->stream('Invoice-' . str_replace('/', '-', $invoice->invoice_number) . '.pdf');
    }

    public function exportExcel()
    {
        return Excel::download(new InvoicesExport(), 'rekap-invoice-soillab-' . date('Ymd') . '.xlsx');
    }
}
