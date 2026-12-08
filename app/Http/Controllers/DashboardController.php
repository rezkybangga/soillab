<?php

namespace App\Http\Controllers;

use App\Models\Chemical;
use App\Models\ClearanceForm;
use App\Models\EquipmentFine;
use App\Models\EquipmentReport;
use App\Models\Invoice;
use App\Models\LabLogbook;
use App\Models\LabRegistration;
use App\Models\User;
use App\Models\UserNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->isStaff()) {
            return redirect()->route('calendar.index');
        }

        $regQuery = LabRegistration::query();
        if ($user && $user->role === 'mahasiswa') {
            $regQuery->where('user_id', $user->id);
        }

        $totalRegistrations = (clone $regQuery)->count();
        $pendingPlpCount = LabRegistration::where('status', 'pending_plp')->count();
        $pendingKpsCount = LabRegistration::where('status', 'pending_kps')->count();
        $activeInLabCount = LabRegistration::whereIn('status', ['approved_for_form', 'in_lab'])->count();
        $completedCount = LabRegistration::where('status', 'completed')->count();

        $unpaidInvoicesTotal = (float) Invoice::where('status', '!=', 'paid')->sum('total_amount');
        $paidInvoicesTotal = (float) Invoice::where('status', 'paid')->sum('paid_amount');

        $allChemicals = Chemical::all();
        $lowStockChemicals = $allChemicals->filter->isLowStock()->values();
        $chemicalValuation = $allChemicals->sum->totalValue();

        $recentRegistrations = (clone $regQuery)
            ->with(['invoice', 'clearanceForm'])
            ->latest()
            ->take(6)
            ->get();

        $pendingApprovals = LabRegistration::whereIn('status', ['pending_plp', 'pending_kps'])
            ->latest()
            ->take(6)
            ->get();

        $recentLogbooks = LabLogbook::with(['registration', 'user'])
            ->latest('log_date')
            ->latest('id')
            ->take(5)
            ->get();

        $recentNotes = UserNote::with('user')
            ->orderByDesc('is_pinned')
            ->latest()
            ->take(6)
            ->get();

        $statusChartData = [
            'labels' => [
                'Menunggu PLP',
                'Menunggu KPS',
                'Isi Form',
                'Aktif di Lab',
                'Analisa Selesai',
                'Bebas Tanggungan',
            ],
            'counts' => [
                LabRegistration::where('status', 'pending_plp')->count(),
                LabRegistration::where('status', 'pending_kps')->count(),
                LabRegistration::where('status', 'approved_for_form')->count(),
                LabRegistration::where('status', 'in_lab')->count(),
                LabRegistration::where('status', 'analysis_completed')->count(),
                LabRegistration::where('status', 'completed')->count(),
            ],
        ];

        $pendingEquipmentCount = EquipmentReport::where('verification_status', 'pending')->count();
        $pendingClearanceCount = ClearanceForm::where('status', '!=', 'approved')->count();
        $pendingStudentAccountsCount = User::where('approval_status', 'pending')->count();
        $totalFinesAmount = (float) EquipmentFine::sum('amount');
        $unpaidFinesAmount = (float) EquipmentFine::where('status', 'unpaid')->sum('amount');
        $unpaidFinesCount = EquipmentFine::where('status', 'unpaid')->count();
        $calendarBookings = LabRegistration::with('student')
            ->where('status', '!=', 'rejected')
            ->orderBy('planned_start_date')
            ->take(8)
            ->get();

        return view('dashboard', compact(
            'totalRegistrations',
            'pendingPlpCount',
            'pendingKpsCount',
            'activeInLabCount',
            'completedCount',
            'unpaidInvoicesTotal',
            'paidInvoicesTotal',
            'lowStockChemicals',
            'chemicalValuation',
            'recentRegistrations',
            'pendingApprovals',
            'recentLogbooks',
            'recentNotes',
            'statusChartData',
            'pendingEquipmentCount',
            'pendingClearanceCount',
            'pendingStudentAccountsCount',
            'totalFinesAmount',
            'unpaidFinesAmount',
            'unpaidFinesCount',
            'calendarBookings',
            'allChemicals'
        ));
    }
}
