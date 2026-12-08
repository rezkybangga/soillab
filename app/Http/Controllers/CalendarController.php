<?php

namespace App\Http\Controllers;

use App\Models\LabRegistration;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(): View
    {
        $bookings = LabRegistration::with(['student', 'plpApprover'])
            ->where('status', '!=', 'rejected')
            ->orderBy('planned_start_date')
            ->get();

        $totalBookings = $bookings->count();
        $approvedCount = $bookings->filter(fn ($r) => $r->plp_approved_at !== null)->count();
        $pendingCount = $bookings->filter(fn ($r) => $r->plp_approved_at === null)->count();

        return view('calendar.index', compact(
            'bookings',
            'totalBookings',
            'approvedCount',
            'pendingCount'
        ));
    }

    public function events(): JsonResponse
    {
        $user = Auth::user();

        $bookings = LabRegistration::with(['student', 'plpApprover'])
            ->where('status', '!=', 'rejected')
            ->orderBy('planned_start_date')
            ->get();

        $events = $bookings->map(function (LabRegistration $reg) use ($user) {
            $isApprovedByPlp = $reg->plp_approved_at !== null;
            $student = $reg->student;

            return [
                'id' => (string) $reg->id,
                'title' => $isApprovedByPlp
                    ? '✓ ' . $reg->student_name . ' (' . $reg->registration_code . ')'
                    : '⏳ ' . $reg->student_name . ' (Menunggu ACC PLP)',
                'start' => $reg->planned_start_date->toDateString(),
                'end' => $reg->planned_end_date->copy()->addDay()->toDateString(),
                'backgroundColor' => $isApprovedByPlp ? '#16a34a' : '#f59e0b',
                'borderColor' => $isApprovedByPlp ? '#15803d' : '#d97706',
                'textColor' => $isApprovedByPlp ? '#ffffff' : '#1e293b',
                'classNames' => [
                    'soillab-cal-event',
                    $isApprovedByPlp ? 'cal-event-approved' : 'cal-event-pending',
                ],
                'extendedProps' => [
                    'acc_status' => $isApprovedByPlp ? 'approved' : 'pending',
                    'acc_label' => $isApprovedByPlp
                        ? 'Sudah di-ACC PLP / Kepala Lab'
                        : 'Menunggu ACC PLP / Kepala Lab',
                    'registration_code' => $reg->registration_code,
                    'student_name' => $reg->student_name,
                    'student_nim' => $reg->student_nim,
                    'university' => $reg->university ?? 'Universitas Jember',
                    'prodi' => $reg->prodi,
                    'research_title' => $reg->research_title,
                    'sample_type' => $reg->sample_type,
                    'sample_count' => $reg->sample_count,
                    'date_range' => $reg->planned_start_date->format('d/m/Y') . ' s/d ' . $reg->planned_end_date->format('d/m/Y'),
                    'status_label' => $reg->statusLabel(),
                    'plp_approver' => $reg->plpApprover?->name,
                    'plp_approved_at' => $reg->plp_approved_at?->format('d/m/Y H:i') . ($reg->plp_approved_at ? ' WIB' : ''),
                    'plp_note' => $reg->plp_note,
                    'avatar' => $student?->profilePhotoUrl(),
                    'initials' => $student ? $student->initials() : mb_strtoupper(mb_substr($reg->student_name, 0, 2)),
                    'can_view_detail' => $user ? ($user->isStaff() || $reg->user_id === $user->id) : false,
                    'detail_url' => route('registrations.show', $reg),
                ],
            ];
        })->values();

        return response()->json($events);
    }
}
