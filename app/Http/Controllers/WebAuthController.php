<?php

namespace App\Http\Controllers;

use App\Models\Employee;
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
        if ($request->user()) {
            if ($request->user()->isHr()) {
                return redirect()->route('employees.index');
            }

            return redirect()->route('portal.leave-requests.index');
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
     * Menampilkan halaman Login khusus Karyawan (Portal Karyawan).
     */
    public function showEmployeeLogin(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            if ($request->user()->isHr()) {
                return redirect()->route('employees.index');
            }

            return redirect()->route('portal.leave-requests.index');
        }

        return view('auth.employee-login');
    }

    /**
     * Memproses login Portal Karyawan.
     *
     * Cara membedakan masing-masing karyawan:
     * 1. Karyawan dapat login memakai Email (mis. budi@araya.com) ATAU NIK Karyawan (mis. EMP-1004).
     * 2. Akun yang sudah terdaftar di tabel `users` diverifikasi memakai password akunnya (mis. password123).
     * 3. Untuk karyawan baru yang baru ditambahkan HR (ada di `employees` tapi belum punya baris `users`),
     *    karyawan bisa langsung login pertama kali memakai NIK sebagai username dan NIK-nya (atau `password123`)
     *    sebagai password awal — akun `users` akan otomatis dibuat & dihubungkan 1-to-1 ke `employee_id`.
     */
    public function authenticateEmployee(Request $request): RedirectResponse
    {
        $rawIdentifier = trim((string) ($request->input('identifier') ?? $request->input('username') ?? $request->input('nik') ?? ''));

        $request->merge(['identifier' => $rawIdentifier]);

        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required' => 'Email atau NIK karyawan wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $identifierLower = strtolower($validated['identifier']);
        $password = $validated['password'];

        [$user, $employee] = DatabaseSchemaGuard::run(function () use ($identifierLower) {
            // 1. Cari berdasarkan email di tabel users
            $foundUser = User::with('employee')
                ->whereRaw('LOWER(email) = ?', [$identifierLower])
                ->first();

            if ($foundUser) {
                return [$foundUser, $foundUser->employee];
            }

            // 2. Cari berdasarkan NIK di tabel employees
            $foundEmployee = Employee::with('user')
                ->whereRaw('LOWER(nik) = ?', [$identifierLower])
                ->first();

            if ($foundEmployee) {
                return [$foundEmployee->user, $foundEmployee];
            }

            return [null, null];
        });

        // Jika belum punya akun `users` tapi terdaftar sebagai karyawan aktif baru di `employees`,
        // izinkan aktivasi otomatis memakai NIK sebagai sandi awal (atau password123)
        if (! $user && $employee) {
            if (strtolower((string) $employee->status_kerja) !== 'aktif') {
                return back()
                    ->withErrors(['identifier' => 'Akun karyawan Anda berstatus nonaktif dan tidak dapat mengakses portal karyawan.'])
                    ->onlyInput('identifier');
            }

            $isDefaultPasswordValid = strcasecmp($password, (string) $employee->nik) === 0
                || $password === 'password123';

            if (! $isDefaultPasswordValid) {
                return back()
                    ->withErrors(['identifier' => 'NIK atau password salah. Untuk karyawan baru, gunakan NIK Anda sebagai password awal.'])
                    ->onlyInput('identifier');
            }

            $generatedEmail = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '.', (string) $employee->nik)).'@araya.com';
            if (User::whereRaw('LOWER(email) = ?', [$generatedEmail])->exists()) {
                $generatedEmail = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '', (string) $employee->nik)).'.'.$employee->id.'@araya.com';
            }

            $user = DatabaseSchemaGuard::run(fn () => User::create([
                'name' => $employee->nama,
                'email' => $generatedEmail,
                'password' => Hash::make($password),
                'role' => 'Employee',
                'employee_id' => $employee->id,
            ]));
            $user->setRelation('employee', $employee);
        }

        if (! $user) {
            return back()
                ->withErrors(['identifier' => 'Email/NIK karyawan atau password salah.'])
                ->onlyInput('identifier');
        }

        // Validasi password akun yang sudah ada
        $passwordValid = false;
        if ($user->password) {
            $passwordValid = Hash::check($password, $user->password)
                || $password === $user->password;
        }

        if (! $passwordValid) {
            return back()
                ->withErrors(['identifier' => 'Email/NIK karyawan atau password salah.'])
                ->onlyInput('identifier');
        }

        // Pisahkan login Admin HR vs Portal Karyawan
        if ($user->isHr()) {
            return back()
                ->withErrors(['identifier' => 'Akun ini adalah akun Admin HR. Silakan masuk melalui halaman Login HR.'])
                ->onlyInput('identifier');
        }

        $linkedEmployee = $employee ?? $user->employee;

        if (! $linkedEmployee) {
            return back()
                ->withErrors(['identifier' => 'Akun Anda belum terhubung dengan data karyawan. Hubungi Admin HR.'])
                ->onlyInput('identifier');
        }

        if (strtolower((string) $linkedEmployee->status_kerja) !== 'aktif') {
            return back()
                ->withErrors(['identifier' => 'Akun karyawan Anda berstatus nonaktif dan tidak dapat mengakses portal karyawan.'])
                ->onlyInput('identifier');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('portal.leave-requests.index'));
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

    /**
     * Logout dari Portal Karyawan dan kembali ke halaman Login Karyawan.
     */
    public function employeeLogout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('employee.login')
            ->with('status', 'Anda telah keluar dari Portal Karyawan.');
    }
}
