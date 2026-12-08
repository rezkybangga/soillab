<?php

namespace App\Http\Controllers;

use App\Models\LabEquipment;
use App\Models\LabRegistration;
use App\Models\User;
use App\Models\UserNote;
use App\Services\ProfilePhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TvMonitoringController extends Controller
{
    public function index(): View
    {
        return view('tv.monitoring', $this->buildPayload());
    }

    public function data(): JsonResponse
    {
        return response()->json($this->buildPayload());
    }

    public function userPhoto(User $user): Response
    {
        $decoded = ProfilePhotoService::decodeDataUri($user->profile_photo);
        if (!$decoded) {
            abort(404);
        }

        return response($decoded['binary'], 200, [
            'Content-Type' => $decoded['mime'],
            'Content-Length' => (string) strlen($decoded['binary']),
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function buildPayload(): array
    {
        $priorityOrder = [
            'in_lab' => 1,
            'approved_for_form' => 2,
            'analysis_completed' => 3,
            'completed' => 4,
            'pending_kps' => 5,
            'pending_plp' => 6,
        ];

        $registrations = LabRegistration::with([
            'student',
            'labRoom',
            'logbooks.equipment',
            'logbooks.chemical',
            'chemicalItems.chemical',
            'logbookExtraChemicals.chemical',
        ])
            ->where('status', '!=', 'rejected')
            ->get()
            ->sortBy(function (LabRegistration $reg) use ($priorityOrder) {
                $prio = $priorityOrder[$reg->status] ?? 99;
                $ts = $reg->updated_at?->timestamp ?? 0;
                return sprintf('%02d-%012d', $prio, 999999999999 - $ts);
            })
            ->values();

        $inLabCount = $registrations->where('status', 'in_lab')->count();
        $finishedCount = $registrations->whereIn('status', ['analysis_completed', 'completed'])->count();
        $scheduledCount = $registrations->whereIn('status', ['approved_for_form', 'pending_plp', 'pending_kps'])->count();

        $cards = $registrations->take(12)->map(function (LabRegistration $reg) {
            $student = $reg->student;
            $latestLog = $reg->logbooks->first();

            // Daftar alat yang dipakai dari logbook
            $equipmentNames = collect();
            foreach ($reg->logbooks as $log) {
                if ($log->equipment?->name) {
                    $equipmentNames->push($log->equipment->name);
                } elseif (!empty($log->equipment_used)) {
                    $equipmentNames->push($log->equipment_used);
                }
            }
            $equipmentNames = $equipmentNames
                ->map(fn ($v) => trim((string) $v))
                ->filter()
                ->unique()
                ->values();

            $latestEqCondition = $latestLog?->equipment_condition;
            $eqCondLabel = match ($latestEqCondition) {
                'baik' => 'Baik',
                'rusak_ringan' => 'Rusak Ringan',
                'rusak_berat' => 'Rusak Berat',
                default => null,
            };

            $equipmentText = $equipmentNames->isNotEmpty()
                ? Str::limit($equipmentNames->implode(', '), 58) . ($eqCondLabel ? " ({$eqCondLabel})" : '')
                : 'Belum ada entri alat';

            // Daftar bahan kimia yang dipakai dari FORM Analisis, tambahan logbook (+), dan logbook
            $chemicalNames = collect();
            foreach ($reg->chemicalItems as $item) {
                if ($item->chemical?->name) {
                    $chemicalNames->push($item->chemical->name);
                }
            }
            foreach ($reg->logbookExtraChemicals as $extra) {
                if ($extra->chemical?->name) {
                    $chemicalNames->push($extra->chemical->name);
                }
            }
            foreach ($reg->logbooks as $log) {
                if ($log->chemical?->name) {
                    $chemicalNames->push($log->chemical->name);
                } elseif (!empty($log->chemicals_used)) {
                    $chemicalNames->push($log->chemicals_used);
                }
            }
            $chemicalNames = $chemicalNames
                ->map(fn ($v) => trim((string) $v))
                ->filter()
                ->unique()
                ->values();

            $chemicalText = $chemicalNames->isNotEmpty()
                ? Str::limit($chemicalNames->implode(', '), 60)
                : 'Belum ada pemakaian bahan';

            $state = match ($reg->status) {
                'in_lab' => 'in_lab',
                'analysis_completed', 'completed' => 'finished',
                default => 'scheduled',
            };

            $statusLabel = match ($reg->status) {
                'in_lab' => 'DI DALAM LAB',
                'analysis_completed', 'completed' => 'SELESAI',
                'approved_for_form' => 'SIAP MASUK LAB',
                default => 'MENUNGGU ACC',
            };

            if ($state === 'in_lab') {
                if ($latestLog && $latestLog->check_in_time) {
                    $inTime = substr((string) $latestLog->check_in_time, 0, 5);
                    $outTime = $latestLog->check_out_time ? substr((string) $latestLog->check_out_time, 0, 5) : null;
                    $timeLabel = $outTime ? "{$inTime} - {$outTime}" : $inTime;
                } else {
                    $timeLabel = 'Aktif';
                }
            } elseif ($state === 'finished') {
                if ($latestLog && $latestLog->check_out_time) {
                    $timeLabel = substr((string) $latestLog->check_out_time, 0, 5);
                } elseif ($reg->analysis_completed_at) {
                    $timeLabel = $reg->analysis_completed_at->timezone('Asia/Jakarta')->format('d/m');
                } else {
                    $timeLabel = 'Selesai';
                }
            } else {
                $timeLabel = $reg->planned_start_date?->format('d/m') ?? 'Terjadwal';
            }

            $photoUrl = ($student && $student->hasProfilePhoto())
                ? URL::temporarySignedRoute('tv.user-photo', now()->addHours(2), [
                    'user' => $student->id,
                    'v' => $student->updated_at?->timestamp ?? 1,
                ])
                : null;

            $initials = $student
                ? $student->initials()
                : mb_strtoupper(mb_substr(trim((string) $reg->student_name), 0, 2));

            return [
                'id' => $reg->id,
                'registration_code' => $reg->registration_code,
                'lab_room' => $reg->labRoom?->name,
                'student_name' => $reg->student_name,
                'student_nim' => $reg->student_nim,
                'university' => $reg->university ?? 'Universitas Jember',
                'prodi' => $reg->prodi ?? 'Ilmu Tanah',
                'research_title' => Str::limit($reg->research_title, 70),
                'initials' => $initials,
                'photo_url' => $photoUrl,
                'state' => $state,
                'status_label' => $statusLabel,
                'time_label' => $timeLabel,
                'equipment_summary' => $equipmentText,
                'equipment_condition' => $latestEqCondition,
                'chemical_summary' => $chemicalText,
                'latest_activity' => Str::limit($latestLog?->activity ?? $reg->research_title, 65),
            ];
        })->values()->all();

        $tickerMessages = UserNote::whereIn('category', ['pengumuman', 'peringatan'])
            ->orWhere('is_pinned', true)
            ->orderByDesc('is_pinned')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (UserNote $n) => "{$n->title}: " . Str::limit($n->content, 110))
            ->values()
            ->all();

        if (empty($tickerMessages)) {
            $tickerMessages = [
                'Wajib memakai jas laboratorium, sarung tangan, dan mengisi Logbook sebelum meninggalkan Laboratorium Ilmu Tanah.',
                'Laporkan kondisi alat setelah selesai praktikum kepada PLP agar proses Bebas Tanggungan berjalan lancar.',
            ];
        }

        array_unshift(
            $tickerMessages,
            "Status Lab Saat Ini: {$inLabCount} Praktikan Aktif di Dalam Lab • {$finishedCount} Selesai • {$scheduledCount} Terjadwal / Menunggu ACC"
        );

        $nowWib = now()->timezone('Asia/Jakarta');

        return [
            'cards' => $cards,
            'summary' => [
                'total' => $registrations->count(),
                'in_lab_count' => $inLabCount,
                'finished_count' => $finishedCount,
                'scheduled_count' => $scheduledCount,
                'equipment_ready_count' => LabEquipment::where('condition', 'baik')->count(),
                'equipment_total_count' => LabEquipment::count(),
            ],
            'ticker_messages' => $tickerMessages,
            'server_time' => $nowWib->format('H:i:s'),
            'updated_at' => $nowWib->format('H:i:s'),
        ];
    }
}
