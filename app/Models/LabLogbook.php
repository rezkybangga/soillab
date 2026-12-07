<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabLogbook extends Model
{
    use HasFactory;

    protected $fillable = [
        'lab_registration_id',
        'user_id',
        'log_date',
        'check_in_time',
        'check_out_time',
        'activity',
        'equipment_used',
        'chemicals_used',
        'chemical_id',
        'chemical_qty_used',
        'lab_condition',
        'plp_verified_by',
        'plp_verified_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'chemical_qty_used' => 'decimal:2',
            'plp_verified_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(LabRegistration::class, 'lab_registration_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function chemical(): BelongsTo
    {
        return $this->belongsTo(Chemical::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'plp_verified_by');
    }
}
