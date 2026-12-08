<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityNoteService;
use App\Services\ProfilePhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginValue = trim($credentials['login']);
        $field = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::where($field, $loginValue)->first();
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Username/Email atau password salah.']);
        }

        if ($user->approval_status === 'pending') {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Akun Anda masih menunggu persetujuan (Approve) dari Admin atau PLP. Anda belum dapat login sebelum disetujui.']);
        }

        if ($user->approval_status === 'rejected') {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Pendaftaran akun Anda ditolak oleh Admin/PLP. Silakan hubungi pengelola laboratorium.']);
        }

        if (!$user->is_active) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Akun ini sedang dinonaktifkan oleh administrator.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        ActivityNoteService::record(
            'aktivitas',
            'Login Pengguna: ' . $user->name,
            $user->name . ' (' . $user->roleLabel() . ') masuk ke sistem SoilLab.',
            'auth',
            $user->id
        );

        $defaultHome = $user->isStaff() ? route('dashboard') : route('calendar.index');

        return redirect()->intended($defaultHome);
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'nim_nip' => ['required', 'string', 'max:40'],
            'prodi' => ['required', 'string', 'max:100'],
            'institution_type' => ['required', 'in:unej,other'],
            'university_other' => ['required_if:institution_type,other', 'nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'password' => ['required', 'string', 'min:5', 'confirmed'],
        ], [
            'university_other.required_if' => 'Nama universitas atau instansi asal wajib diisi jika memilih Universitas / Instansi Lain.',
            'profile_photo.image' => 'File foto profil harus berupa gambar (JPG, PNG, atau WEBP).',
            'profile_photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $university = $data['institution_type'] === 'other'
            ? trim((string) $data['university_other'])
            : 'Universitas Jember';

        $photoDataUri = $request->hasFile('profile_photo')
            ? ProfilePhotoService::process($request->file('profile_photo'))
            : null;

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'nim_nip' => $data['nim_nip'],
            'prodi' => $data['prodi'],
            'university' => $university,
            'phone' => $data['phone'] ?? null,
            'profile_photo' => $photoDataUri ?: null,
            'role' => 'mahasiswa',
            'is_active' => false,
            'approval_status' => 'pending',
            'password' => Hash::make($data['password']),
        ]);

        \App\Models\UserNote::create([
            'user_id' => $user->id,
            'category' => 'approval',
            'title' => 'Registrasi Akun Mahasiswa Menunggu Approval: ' . $user->name,
            'content' => $user->name . ' (' . $user->nim_nip . ' — ' . $user->university . ') mendaftar akun dan menunggu persetujuan Admin / PLP.',
            'priority' => 'high',
            'is_pinned' => false,
            'related_module' => 'users',
            'related_id' => $user->id,
        ]);

        return redirect()
            ->route('login')
            ->with('success', 'Registrasi akun berhasil! Akun Anda wajib disetujui (Approve) oleh Admin atau PLP terlebih dahulu sebelum dapat login.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }
}
