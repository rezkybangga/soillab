<?php

namespace App\Http\Controllers;

use App\Services\ActivityNoteService;
use App\Services\ProfilePhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $user = Auth::user();
        return view('profile.edit', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim_nip' => ['nullable', 'string', 'max:40'],
            'prodi' => ['required', 'string', 'max:100'],
            'university' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $updates = [
            'name' => $data['name'],
            'nim_nip' => $data['nim_nip'] ?? $user->nim_nip,
            'prodi' => $data['prodi'],
            'university' => $data['university'],
            'phone' => $data['phone'] ?? null,
        ];

        if ($request->hasFile('profile_photo')) {
            $updates['profile_photo'] = ProfilePhotoService::process($request->file('profile_photo'));
        }

        $user->update($updates);

        ActivityNoteService::record(
            'aktivitas',
            'Profil Diperbarui: ' . $user->name,
            $user->name . ' memperbarui biodata' . ($request->hasFile('profile_photo') ? ' & foto profil.' : '.'),
            'profile',
            $user->id
        );

        return back()->with('success', 'Profil dan foto profil berhasil diperbarui.');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'profile_photo.required' => 'Pilih file foto terlebih dahulu.',
            'profile_photo.image' => 'File harus berupa gambar (JPG, PNG, WEBP).',
            'profile_photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $user = Auth::user();
        $photo = ProfilePhotoService::process($request->file('profile_photo'));
        $user->update(['profile_photo' => $photo]);

        return back()->with('success', 'Foto profil berhasil diunggah.');
    }

    public function destroyPhoto(): RedirectResponse
    {
        $user = Auth::user();
        $user->update(['profile_photo' => null]);

        return back()->with('success', 'Foto profil telah dihapus.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:5', 'confirmed'],
        ]);

        $user = Auth::user();
        if (!Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $user->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
