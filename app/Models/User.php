<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'admin' => 'Administrator',
        'kepala_lab' => 'Kepala Laboratorium',
        'plp' => 'PLP (Pranata Lab Pendidikan)',
        'kps' => 'Ketua Program Studi (KPS)',
        'bendahara' => 'Bendahara Prodi',
        'mahasiswa' => 'Mahasiswa',
    ];

    protected $fillable = [
        'name',
        'username',
        'email',
        'role',
        'nim_nip',
        'prodi',
        'university',
        'phone',
        'profile_photo',
        'is_active',
        'approval_status',
        'approved_by',
        'approved_at',
        'last_login_at',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'approved_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'kepala_lab', 'plp', 'kps', 'bendahara'], true);
    }

    public function canManageLabData(): bool
    {
        return in_array($this->role, ['admin', 'plp', 'kepala_lab'], true);
    }

    public function canAccessFines(): bool
    {
        return in_array($this->role, ['admin', 'plp', 'kepala_lab', 'bendahara'], true);
    }

    public function isPendingApproval(): bool
    {
        return $this->approval_status === 'pending';
    }

    public function hasProfilePhoto(): bool
    {
        return !empty($this->profile_photo);
    }

    public function profilePhotoUrl(): ?string
    {
        if (!$this->hasProfilePhoto()) {
            return null;
        }

        return route('media.user-photo', [
            'user' => $this->id,
            'v' => $this->updated_at?->timestamp ?? 1,
        ]);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $first = mb_substr($parts[0] ?? 'U', 0, 1);
        $second = isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '';
        return mb_strtoupper($first . $second);
    }

    public function approver(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(self::class, 'approved_by');
    }

    public function canApprovePlp(): bool
    {
        return in_array($this->role, ['admin', 'plp', 'kepala_lab'], true);
    }

    public function canApproveKps(): bool
    {
        return in_array($this->role, ['admin', 'kps'], true);
    }

    public function canApproveBendahara(): bool
    {
        return in_array($this->role, ['admin', 'bendahara'], true);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst((string) $this->role);
    }

    public function labRegistrations(): HasMany
    {
        return $this->hasMany(LabRegistration::class);
    }

    public function userNotes(): HasMany
    {
        return $this->hasMany(UserNote::class);
    }
}
