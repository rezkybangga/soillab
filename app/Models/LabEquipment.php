<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabEquipment extends Model
{
    use HasFactory;

    protected $table = 'lab_equipments';

    public const CONDITIONS = [
        'baik' => 'Baik / Siap Pakai',
        'rusak_ringan' => 'Rusak Ringan',
        'rusak_berat' => 'Rusak Berat',
        'perbaikan' => 'Dalam Perbaikan',
    ];

    protected $fillable = [
        'code',
        'name',
        'category',
        'quantity',
        'available_qty',
        'condition',
        'location',
        'replacement_cost',
        'notes',
        'photo',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'available_qty' => 'integer',
            'replacement_cost' => 'decimal:2',
        ];
    }

    public function conditionLabel(): string
    {
        return self::CONDITIONS[$this->condition] ?? ucfirst((string) $this->condition);
    }

    public function hasPhoto(): bool
    {
        return !empty($this->photo);
    }

    public function photoUrl(): ?string
    {
        if (!$this->hasPhoto()) {
            return null;
        }

        return route('media.equipment-photo', [
            'equipment' => $this->id,
            'v' => $this->updated_at?->timestamp ?? 1,
        ]);
    }

    public function conditionBadge(): string
    {
        return match ($this->condition) {
            'baik' => 'success',
            'rusak_ringan', 'perbaikan' => 'warning text-dark',
            'rusak_berat' => 'danger',
            default => 'secondary',
        };
    }

    public function logbooks(): HasMany
    {
        return $this->hasMany(LabLogbook::class, 'lab_equipment_id');
    }

    public function fines(): HasMany
    {
        return $this->hasMany(EquipmentFine::class, 'lab_equipment_id');
    }
}
