<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureHrAuthenticated
{
    /**
     * Memastikan hanya pengguna yang sudah login dengan akun Email khusus HR (Admin HR)
     * yang dapat mengakses halaman web manajemen HR.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated. Silakan login terlebih dahulu menggunakan akun Email HR.',
                ], 401);
            }

            return redirect()->guest(route('login'));
        }

        if (! $user->isHr()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Halaman ini khusus untuk akun Email HR (Admin HR).',
                ], 403);
            }

            return redirect()
                ->route('login')
                ->withErrors([
                    'username' => 'Akses ditolak. Halaman ini khusus untuk akun Email HR (Admin HR).',
                ]);
        }

        return $next($request);
    }
}
