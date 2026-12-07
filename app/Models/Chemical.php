<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Chemical extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'formula',
        'category',
        'stock_qty',
        'min_stock',
        'unit',
        'unit_price',
        'storage_location',
        'expired_at',
        'supplier',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'stock_qty' => 'decimal:2',
            'min_stock' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'expired_at' => 'date',
        ];
    }

    public function isLowStock(): bool
    {
        return (float) $this->stock_qty <= (float) $this->min_stock;
    }

    public function totalValue(): float
    {
        return (float) $this->stock_qty * (float) $this->unit_price;
    }

    public function stockLogs(): HasMany
    {
        return $this->hasMany(ChemicalStockLog::class)->latest();
    }
}
