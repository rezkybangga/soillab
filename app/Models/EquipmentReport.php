<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentReport extends Model
{
    use HasFactory;

    public const CONDITIONS = [
        'baik' => 'Baik / Lengkap',
        'rusak_ringan' => 'Rusak Ringan',
        'rusak_berat' => 'Rusak Berat',
        'hilang' => 'Hilang / Tidak Lengkap',
    ];

    protected $fillable = [
        'lab_registration_id',
        'submitted_by',
        'submitted_at',
        'equipment_name',
        'equipment_code',
        'quantity',
        'condition_before',
        'condition_after',
        'condition_notes',
        'verified_by',
        'verified_at',
        'verification_status',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'quantity' => 'integer',
        ];
    }

    public function conditionLabel(string $value): string
    {
        return self::CONDITIONS[$value] ?? ucfirst($value);
    }

    public function conditionBadge(string $value): string
    {
        return match ($value) {
            'baik' => 'success',
            'rusak_ringan' => 'warning text-dark',
            'rusak_berat', 'hilang' => 'danger',
            default => 'secondary',
        };
    }

    public function verificationLabel(): string
    {
        return match ($this->verification_status) {
            'verified' => 'Terverifikasi Lengkap',
            'needs_replacement' => 'Perlu Penggantian / Perbaikan',
            default => 'Menunggu Verifikasi PLP',
        };
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(LabRegistration::class, 'lab_registration_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
