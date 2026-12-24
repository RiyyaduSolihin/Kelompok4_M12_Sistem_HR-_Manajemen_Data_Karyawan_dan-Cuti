<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DatabaseSchemaGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class WebAuthController extends Controller
{
    /**
     * Menampilkan halaman Login HR.
     * Jika sudah login sebagai HR, langsung arahkan ke halaman utama Data Karyawan.
     */
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->user() && $request->user()->isHr()) {
            return redirect()->route('employees.index');
        }

        return view('auth.login');
    }

    /**
     * Memproses login web khusus menggunakan Email HR (Admin HR).
     */
    public function authenticate(Request $request): RedirectResponse
    {
        $rawEmail = trim((string) ($request->input('username') ?? $request->input('email') ?? ''));

        $request->merge(['username' => $rawEmail]);

        $validated = $request->validate([
            'username' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Email HR wajib diisi.',
            'username.email' => 'Masukkan alamat email HR yang valid (contoh: hr@araya.com).',
            'password.required' => 'Password wajib diisi.',
        ]);

        $emailLower = strtolower($validated['username']);

        $user = DatabaseSchemaGuard::run(function () use ($emailLower) {
            $found = User::with('employee')
                ->whereRaw('LOWER(email) = ?', [$emailLower])
                ->first();

            if (! $found || empty($found->password)) {
                DatabaseSchemaGuard::ensureSchema(true);
                $found = User::with('employee')
                    ->whereRaw('LOWER(email) = ?', [$emailLower])
                    ->first();
            }

            return $found;
        });

        if (! $user) {
            return back()
                ->withErrors(['username' => 'Email HR atau password salah.'])
                ->onlyInput('username');
        }

        $passwordValid = false;
        if ($user->password) {
            $passwordValid = Hash::check($validated['password'], $user->password)
                || $validated['password'] === $user->password;
        }

        if (! $passwordValid) {
            return back()
                ->withErrors(['username' => 'Email HR atau password salah.'])
                ->onlyInput('username');
        }

        // Hanya akun dengan role HR (Admin HR / HR / HRD / Admin) yang diperbolehkan masuk
        if (! $user->isHr()) {
            return back()
                ->withErrors(['username' => 'Akses ditolak. Halaman ini khusus untuk login menggunakan Email HR (Admin HR).'])
                ->onlyInput('username');
        }

        // Pastikan karyawan HR terkait masih berstatus aktif
        if ($user->employee && strtolower((string) $user->employee->status_kerja) !== 'aktif') {
            return back()
                ->withErrors(['username' => 'Akun HR ini berstatus nonaktif dan tidak dapat mengakses sistem.'])
                ->onlyInput('username');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('employees.index'));
    }

    /**
     * Logout dari sesi web HR dan kembali ke halaman Login HR.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Anda telah keluar dari sistem.');
    }
}
