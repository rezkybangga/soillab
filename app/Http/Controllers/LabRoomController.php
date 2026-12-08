<?php

namespace App\Http\Controllers;

use App\Models\LabRoom;
use App\Services\ActivityNoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LabRoomController extends Controller
{
    public function index(): View
    {
        if (!Auth::user()?->isStaff()) {
            abort(403, 'Menu Ruang Lab hanya dapat diakses oleh Admin dan Staf Laboratorium.');
        }

        $rooms = LabRoom::withCount('registrations')->orderBy('code')->get();
        return view('lab-rooms.index', compact('rooms'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canManageLabData()) {
            abort(403, 'Hanya Admin, PLP, atau Kepala Lab yang dapat menambah ruang lab.');
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:lab_rooms,code'],
            'name' => ['required', 'string', 'max:150'],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
            'location' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $room = LabRoom::create([
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'capacity' => $data['capacity'],
            'location' => $data['location'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityNoteService::record(
            'aktivitas',
            'Ruang Lab Ditambahkan: ' . $room->name,
            'Ruang ' . $room->code . ' (' . $room->name . ') ditambahkan oleh ' . $user->name . '.',
            'lab_rooms',
            $room->id
        );

        return back()->with('success', 'Ruang laboratorium berhasil ditambahkan.');
    }

    public function update(Request $request, LabRoom $labRoom): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canManageLabData()) {
            abort(403, 'Hanya Admin, PLP, atau Kepala Lab yang dapat mengubah ruang lab.');
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:lab_rooms,code,' . $labRoom->id],
            'name' => ['required', 'string', 'max:150'],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
            'location' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $labRoom->update([
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'capacity' => $data['capacity'],
            'location' => $data['location'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Data ruang lab ' . $labRoom->name . ' berhasil diperbarui.');
    }

    public function destroy(LabRoom $labRoom): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->canManageLabData()) {
            abort(403);
        }

        if ($labRoom->registrations()->exists()) {
            return back()->with('error', 'Ruang "' . $labRoom->name . '" sudah digunakan pada pendaftaran mahasiswa. Nonaktifkan lewat tombol Edit jika tidak dipakai lagi.');
        }

        $name = $labRoom->name;
        $labRoom->delete();

        return back()->with('success', 'Ruang "' . $name . '" berhasil dihapus.');
    }
}
