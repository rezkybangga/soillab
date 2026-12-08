<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentFine extends Model
{
    use HasFactory;

    public const DAMAGE_LEVELS = [
        'rusak_ringan' => 'Rusak Ringan',
        'rusak_berat' => 'Rusak Berat',
        'hilang' => 'Hilang / Pecah Total',
    ];

    protected $fillable = [
        'fine_code',
        'lab_registration_id',
        'lab_equipment_id',
        'equipment_name',
        'damage_level',
        'description',
        'amount',
        'status',
        'issued_by',
        'issued_at',
        'paid_at',
        'verified_by',
        'payment_method',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function damageLabel(): string
    {
        return self::DAMAGE_LEVELS[$this->damage_level] ?? ucfirst((string) $this->damage_level);
    }

    public function damageBadge(): string
    {
        return match ($this->damage_level) {
            'rusak_ringan' => 'warning text-dark',
            'rusak_berat', 'hilang' => 'danger',
            default => 'secondary',
        };
    }

    public function statusLabel(): string
    {
        return $this->status === 'paid' ? 'Lunas' : 'Belum Lunas';
    }

    public function statusBadge(): string
    {
        return $this->status === 'paid' ? 'success' : 'danger';
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(LabRegistration::class, 'lab_registration_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(LabEquipment::class, 'lab_equipment_id');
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
