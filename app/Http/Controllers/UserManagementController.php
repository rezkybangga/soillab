<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(): View
    {
        if (!Auth::user()?->isAdmin()) {
            abort(403, 'Hanya Administrator yang dapat mengelola pengguna.');
        }

        $users = User::orderBy('role')->orderBy('name')->paginate(15);
        $roles = User::ROLES;

        return view('users.index', compact('users', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (!Auth::user()?->isAdmin()) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:admin,kepala_lab,plp,kps,bendahara,mahasiswa'],
            'nim_nip' => ['nullable', 'string', 'max:40'],
            'prodi' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:5'],
        ]);

        User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'role' => $data['role'],
            'nim_nip' => $data['nim_nip'] ?? null,
            'prodi' => $data['prodi'],
            'phone' => $data['phone'] ?? null,
            'is_active' => true,
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if (!Auth::user()?->isAdmin()) {
            abort(403);
        }

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => !$user->is_active]);
        return back()->with('success', 'Status akun ' . $user->username . ' diperbarui.');
    }
}
