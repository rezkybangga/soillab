<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityNoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(): View
    {
        if (!Auth::user()?->canManageLabData()) {
            abort(403, 'Hanya Administrator, PLP, atau Kepala Lab yang dapat mengakses menu ini.');
        }

        $pendingUsers = User::where('approval_status', 'pending')
            ->latest()
            ->get();

        $users = User::with('approver')
            ->orderByRaw("CASE WHEN approval_status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15);

        $roles = User::ROLES;

        return view('users.index', compact('users', 'pendingUsers', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (!Auth::user()?->isAdmin()) {
            abort(403, 'Hanya Administrator yang dapat membuat akun pengguna secara langsung.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:admin,kepala_lab,plp,kps,bendahara,mahasiswa'],
            'nim_nip' => ['nullable', 'string', 'max:40'],
            'prodi' => ['required', 'string', 'max:100'],
            'university' => ['nullable', 'string', 'max:150'],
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
            'university' => $data['university'] ?: 'Universitas Jember',
            'phone' => $data['phone'] ?? null,
            'is_active' => true,
            'approval_status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function approve(User $user): RedirectResponse
    {
        $actor = Auth::user();
        if (!$actor || !$actor->canManageLabData()) {
            abort(403, 'Hanya Admin, PLP, atau Kepala Lab yang berwenang menyetujui akun mahasiswa.');
        }

        $user->update([
            'approval_status' => 'approved',
            'is_active' => true,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        ActivityNoteService::record(
            'approval',
            'Akun Mahasiswa Disetujui: ' . $user->name,
            $actor->name . ' menyetujui akun ' . $user->username . ' (' . $user->university . '). Mahasiswa kini dapat login.',
            'users',
            $user->id
        );

        return back()->with('success', 'Akun ' . $user->name . ' (' . $user->username . ') telah disetujui dan dapat langsung login.');
    }

    public function reject(User $user): RedirectResponse
    {
        $actor = Auth::user();
        if (!$actor || !$actor->canManageLabData()) {
            abort(403);
        }

        if ($user->id === $actor->id) {
            return back()->with('error', 'Tidak dapat menolak akun Anda sendiri.');
        }

        $user->update([
            'approval_status' => 'rejected',
            'is_active' => false,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        ActivityNoteService::record(
            'peringatan',
            'Akun Mahasiswa Ditolak: ' . $user->name,
            $actor->name . ' menolak pendaftaran akun ' . $user->username . '.',
            'users',
            $user->id,
            'high'
        );

        return back()->with('success', 'Pendaftaran akun ' . $user->name . ' ditolak.');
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
