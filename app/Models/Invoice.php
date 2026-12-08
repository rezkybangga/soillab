<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'lab_registration_id',
        'issued_by',
        'issued_at',
        'due_date',
        'analysis_fee',
        'chemical_fee',
        'extra_chemical_fee',
        'equipment_fee',
        'fine_fee',
        'discount',
        'total_amount',
        'status',
        'paid_amount',
        'paid_at',
        'payment_method',
        'verified_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'analysis_fee' => 'decimal:2',
            'chemical_fee' => 'decimal:2',
            'extra_chemical_fee' => 'decimal:2',
            'equipment_fee' => 'decimal:2',
            'fine_fee' => 'decimal:2',
            'discount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'paid' => 'Lunas',
            'partial' => 'Dibayar Sebagian',
            default => 'Belum Lunas',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'paid' => 'success',
            'partial' => 'warning text-dark',
            default => 'danger',
        };
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(LabRegistration::class, 'lab_registration_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Recalculate extra chemical charges (from logbook `+`) and equipment fines,
     * updating total_amount automatically.
     */
    public function syncExtrasAndFines(): void
    {
        $reg = $this->registration;
        if (!$reg) {
            return;
        }

        $extraChemFee = (float) $reg->logbookExtraChemicals()->sum('subtotal');
        $fineFee = (float) $reg->fines()->sum('amount');

        $total = max(
            0,
            (float) $this->analysis_fee
            + (float) $this->chemical_fee
            + $extraChemFee
            + (float) $this->equipment_fee
            + $fineFee
            - (float) $this->discount
        );

        $this->update([
            'extra_chemical_fee' => $extraChemFee,
            'fine_fee' => $fineFee,
            'total_amount' => $total,
        ]);
    }
}
