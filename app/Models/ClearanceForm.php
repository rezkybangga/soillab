<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClearanceForm extends Model
{
    use HasFactory;

    protected $fillable = [
        'clearance_number',
        'lab_registration_id',
        'requested_at',
        'plp_signed_by',
        'plp_signed_at',
        'plp_paraf_code',
        'plp_note',
        'bendahara_signed_by',
        'bendahara_signed_at',
        'bendahara_paraf_code',
        'bendahara_note',
        'kps_signed_by',
        'kps_signed_at',
        'kps_paraf_code',
        'kps_note',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'plp_signed_at' => 'datetime',
            'bendahara_signed_at' => 'datetime',
            'kps_signed_at' => 'datetime',
        ];
    }

    public function signedCount(): int
    {
        $count = 0;
        if ($this->plp_signed_at) {
            $count++;
        }
        if ($this->bendahara_signed_at) {
            $count++;
        }
        if ($this->kps_signed_at) {
            $count++;
        }

        return $count;
    }

    public function isFullySigned(): bool
    {
        return $this->signedCount() === 3;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'approved' => 'Bebas Tanggungan Sah (3/3 Paraf)',
            'in_progress' => 'Proses Paraf (' . $this->signedCount() . '/3)',
            default => 'Menunggu Paraf (0/3)',
        };
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(LabRegistration::class, 'lab_registration_id');
    }

    public function plpSigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'plp_signed_by');
    }

    public function bendaharaSigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bendahara_signed_by');
    }

    public function kpsSigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kps_signed_by');
    }
}
