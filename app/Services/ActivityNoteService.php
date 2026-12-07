<?php

namespace App\Services;

use App\Models\UserNote;
use Illuminate\Support\Facades\Auth;

class ActivityNoteService
{
    public static function record(
        string $category,
        string $title,
        string $content,
        ?string $module = null,
        ?int $relatedId = null,
        string $priority = 'normal'
    ): void {
        $userId = Auth::id();
        if (!$userId) {
            return;
        }

        UserNote::create([
            'user_id' => $userId,
            'category' => $category,
            'title' => $title,
            'content' => $content,
            'priority' => $priority,
            'is_pinned' => false,
            'related_module' => $module,
            'related_id' => $relatedId,
        ]);
    }
}
