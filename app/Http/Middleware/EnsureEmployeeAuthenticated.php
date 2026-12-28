<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmployeeAuthenticated
{
    /**
     * Memastikan hanya pengguna yang sudah login sebagai Karyawan aktif (non-HR)
     * yang dapat mengakses Portal Karyawan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated. Silakan login terlebih dahulu melalui halaman Login Karyawan.',
                ], 401);
            }

            return redirect()->guest(route('employee.login'));
        }

        // Jika yang login adalah Admin HR, arahkan ke dashboard HR agar sesi tidak tertukar
        if ($user->isHr()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Admin HR tidak menggunakan Portal Karyawan. Gunakan dashboard HR.',
                ], 403);
            }

            return redirect()->route('employees.index');
        }

        $employee = $user->employee;

        if (! $employee || strtolower((string) $employee->status_kerja) !== 'aktif') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun karyawan tidak aktif atau belum terhubung ke data kepegawaian.',
                ], 403);
            }

            return redirect()
                ->route('employee.login')
                ->withErrors([
                    'identifier' => 'Akun karyawan Anda berstatus nonaktif atau belum terhubung ke data kepegawaian.',
                ]);
        }

        return $next($request);
    }
}
