<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserNote extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'catatan' => 'Catatan Umum',
        'aktivitas' => 'Log Aktivitas',
        'approval' => 'Persetujuan / Paraf',
        'peringatan' => 'Peringatan Lab',
        'pengumuman' => 'Pengumuman',
    ];

    protected $fillable = [
        'user_id',
        'category',
        'title',
        'content',
        'priority',
        'is_pinned',
        'related_module',
        'related_id',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
        ];
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public function priorityBadge(): string
    {
        return match ($this->priority) {
            'urgent' => 'danger',
            'high' => 'warning text-dark',
            default => 'secondary',
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
