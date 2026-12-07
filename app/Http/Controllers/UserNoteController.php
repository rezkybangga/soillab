<?php

namespace App\Http\Controllers;

use App\Models\UserNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserNoteController extends Controller
{
    public function index(Request $request): View
    {
        $query = UserNote::with('user')
            ->orderByDesc('is_pinned')
            ->latest();

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->filled('search')) {
            $term = '%' . trim((string) $request->string('search')) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('content', 'like', $term);
            });
        }

        $notes = $query->paginate(12)->withQueryString();
        $categories = UserNote::CATEGORIES;

        return view('notes.index', compact('notes', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'in:catatan,aktivitas,approval,peringatan,pengumuman'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:3000'],
            'priority' => ['required', 'in:normal,high,urgent'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        UserNote::create([
            'user_id' => Auth::id(),
            'category' => $data['category'],
            'title' => $data['title'],
            'content' => $data['content'],
            'priority' => $data['priority'],
            'is_pinned' => $request->boolean('is_pinned'),
        ]);

        return back()->with('success', 'Catatan pengguna berhasil ditambahkan.');
    }

    public function togglePin(UserNote $note): RedirectResponse
    {
        $note->update(['is_pinned' => !$note->is_pinned]);
        return back()->with('success', $note->is_pinned ? 'Catatan disematkan.' : 'Semat catatan dilepas.');
    }

    public function destroy(UserNote $note): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || (!$user->isAdmin() && $note->user_id !== $user->id)) {
            abort(403);
        }

        $note->delete();
        return back()->with('success', 'Catatan pengguna dihapus.');
    }
}
