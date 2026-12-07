<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnalysisParameter extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'method',
        'unit',
        'price',
        'estimated_days',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'estimated_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function formItems(): HasMany
    {
        return $this->hasMany(AnalysisFormItem::class);
    }
}
