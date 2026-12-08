<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogbookExtraChemical extends Model
{
    use HasFactory;

    protected $fillable = [
        'lab_logbook_id',
        'lab_registration_id',
        'chemical_id',
        'quantity',
        'unit',
        'unit_price',
        'subtotal',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function logbook(): BelongsTo
    {
        return $this->belongsTo(LabLogbook::class, 'lab_logbook_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(LabRegistration::class, 'lab_registration_id');
    }

    public function chemical(): BelongsTo
    {
        return $this->belongsTo(Chemical::class);
    }
}
