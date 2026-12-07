<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalysisFormItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'lab_registration_id',
        'analysis_parameter_id',
        'sample_code',
        'sample_quantity',
        'unit_price',
        'subtotal',
        'result_value',
        'result_unit',
        'result_interpretation',
        'tested_by',
        'tested_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'sample_quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tested_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(LabRegistration::class, 'lab_registration_id');
    }

    public function parameter(): BelongsTo
    {
        return $this->belongsTo(AnalysisParameter::class, 'analysis_parameter_id');
    }

    public function tester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tested_by');
    }
}
