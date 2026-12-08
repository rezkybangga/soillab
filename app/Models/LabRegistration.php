<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LabRegistration extends Model
{
    use HasFactory;

    public const STATUS_META = [
        'pending_plp' => [
            'label' => 'Menunggu Persetujuan PLP / Ka. Lab',
            'short' => 'Menunggu PLP',
            'badge' => 'warning text-dark',
            'step' => 1,
        ],
        'pending_kps' => [
            'label' => 'Menunggu Persetujuan KPS',
            'short' => 'Menunggu KPS',
            'badge' => 'info text-dark',
            'step' => 2,
        ],
        'approved_for_form' => [
            'label' => 'Disetujui — Isi FORM Analisis',
            'short' => 'Isi FORM Analisis',
            'badge' => 'primary',
            'step' => 3,
        ],
        'in_lab' => [
            'label' => 'Aktif di Lab (Logbook & Analisa)',
            'short' => 'Aktif di Lab',
            'badge' => 'success',
            'step' => 4,
        ],
        'analysis_completed' => [
            'label' => 'Analisa Selesai — Alat & Tanggungan',
            'short' => 'Analisa Selesai',
            'badge' => 'teal',
            'step' => 6,
        ],
        'completed' => [
            'label' => 'Selesai & Bebas Tanggungan',
            'short' => 'Selesai',
            'badge' => 'dark',
            'step' => 8,
        ],
        'rejected' => [
            'label' => 'Ditolak',
            'short' => 'Ditolak',
            'badge' => 'danger',
            'step' => 0,
        ],
    ];

    protected $fillable = [
        'registration_code',
        'user_id',
        'student_name',
        'student_nim',
        'prodi',
        'university',
        'phone',
        'research_title',
        'supervisor_name',
        'sample_type',
        'sample_origin',
        'sample_count',
        'lab_room_id',
        'planned_start_date',
        'planned_end_date',
        'status',
        'plp_approved_by',
        'plp_approved_at',
        'plp_note',
        'kps_approved_by',
        'kps_approved_at',
        'kps_note',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'form_submitted_at',
        'analysis_summary',
        'certificate_number',
        'analysis_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'planned_start_date' => 'date',
            'planned_end_date' => 'date',
            'plp_approved_at' => 'datetime',
            'kps_approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'form_submitted_at' => 'datetime',
            'analysis_completed_at' => 'datetime',
            'sample_count' => 'integer',
        ];
    }

    public function statusLabel(): string
    {
        return self::STATUS_META[$this->status]['label'] ?? ucfirst((string) $this->status);
    }

    public function statusShort(): string
    {
        return self::STATUS_META[$this->status]['short'] ?? ucfirst((string) $this->status);
    }

    public function statusBadgeClass(): string
    {
        return self::STATUS_META[$this->status]['badge'] ?? 'secondary';
    }

    public function workflowStep(): int
    {
        if ($this->status === 'rejected') {
            return 0;
        }
        if ($this->status === 'completed') {
            return 8;
        }
        if ($this->clearanceForm && $this->clearanceForm->signedCount() > 0) {
            return 7;
        }
        if ($this->equipmentReports()->where('verification_status', 'verified')->exists()) {
            return 6;
        }
        if ($this->status === 'analysis_completed') {
            return 5;
        }
        if ($this->status === 'in_lab') {
            return 4;
        }

        return self::STATUS_META[$this->status]['step'] ?? 1;
    }

    public function totalAnalysisCost(): float
    {
        return (float) $this->items()->sum('subtotal');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function labRoom(): BelongsTo
    {
        return $this->belongsTo(LabRoom::class, 'lab_room_id');
    }

    public function plpApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'plp_approved_by');
    }

    public function kpsApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kps_approved_by');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(AnalysisFormItem::class);
    }

    public function chemicalItems(): HasMany
    {
        return $this->hasMany(AnalysisChemicalItem::class);
    }

    public function logbookExtraChemicals(): HasMany
    {
        return $this->hasMany(LogbookExtraChemical::class);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(EquipmentFine::class)->latest('issued_at');
    }

    public function logbooks(): HasMany
    {
        return $this->hasMany(LabLogbook::class)->orderByDesc('log_date')->orderByDesc('check_in_time');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function equipmentReports(): HasMany
    {
        return $this->hasMany(EquipmentReport::class)->latest('submitted_at');
    }

    public function clearanceForm(): HasOne
    {
        return $this->hasOne(ClearanceForm::class);
    }
}
