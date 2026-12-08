<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'lab_equipment_id',
        'equipment_used',
        'equipment_condition',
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

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(LabEquipment::class, 'lab_equipment_id');
    }

    public function extraChemicals(): HasMany
    {
        return $this->hasMany(LogbookExtraChemical::class, 'lab_logbook_id');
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
