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
        'equipment_fee',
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
            'equipment_fee' => 'decimal:2',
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
}
