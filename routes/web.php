<?php

use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\JatahCutiController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\PersetujuanCutiController;
use App\Http\Controllers\PortalCutiController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

// Halaman & proses Login khusus HR (tampil terlebih dahulu sebelum mengakses halaman HR)
Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [WebAuthController::class, 'authenticate'])->name('login.authenticate');
Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

// Halaman & proses Login khusus Karyawan (Portal Karyawan — terpisah dari Admin HR)
Route::get('/login/karyawan', [WebAuthController::class, 'showEmployeeLogin'])->name('employee.login');
Route::post('/login/karyawan', [WebAuthController::class, 'authenticateEmployee'])->name('employee.login.authenticate');
Route::post('/logout/karyawan', [WebAuthController::class, 'employeeLogout'])->name('employee.logout');

// Halaman & aksi Web HR — Wajib login menggunakan Email khusus HR (Admin HR)
Route::middleware('hr.auth')->group(function () {
    // Halaman utama data karyawan
    Route::get('/', [KaryawanController::class, 'index'])->name('employees.index');
    Route::get('/karyawan', [KaryawanController::class, 'index']);

    // Halaman jatah cuti tahunan (M12-US3 — terhubung ke backend & tabel leave_quotas)
    Route::get('/jatah-cuti', [JatahCutiController::class, 'index'])->name('jatah-cuti.index');
    Route::post('/jatah-cuti/inisialisasi', [JatahCutiController::class, 'initialize'])->name('jatah-cuti.initialize');
    Route::put('/jatah-cuti/{employeeId}', [JatahCutiController::class, 'upsert'])->name('jatah-cuti.upsert');

    // Halaman persetujuan cuti HR (M12-US5 — terhubung ke backend & kontrak M13)
    Route::get('/persetujuan-cuti', [PersetujuanCutiController::class, 'index'])->name('persetujuan-cuti.index');
    Route::patch('/persetujuan-cuti/{id}/approve', [PersetujuanCutiController::class, 'approve'])->name('persetujuan-cuti.approve');
    Route::patch('/persetujuan-cuti/{id}/reject', [PersetujuanCutiController::class, 'reject'])->name('persetujuan-cuti.reject');
    Route::get('/persetujuan-cuti/kontrak-m13', [PersetujuanCutiController::class, 'm13Contract'])->name('persetujuan-cuti.m13-contract');

    // Menyimpan data karyawan baru
    Route::post('/karyawan', [KaryawanController::class, 'store'])->name('karyawan.store');

    // Memperbarui data karyawan
    Route::put('/karyawan/{id}', [KaryawanController::class, 'update'])->name('karyawan.update');

    // Menyimpan / memperbarui data KTP karyawan
    Route::put('/karyawan/{id}/ktp', [KaryawanController::class, 'updateKtp'])->name('karyawan.ktp');

    // Menonaktifkan karyawan
    Route::patch('/karyawan/{id}/deactivate', [KaryawanController::class, 'deactivate'])->name('karyawan.deactivate');

    // Mengaktifkan kembali karyawan yang nonaktif
    Route::patch('/karyawan/{id}/activate', [KaryawanController::class, 'activate'])->name('karyawan.activate');
});

// Halaman & aksi Portal Karyawan — Wajib login sebagai Karyawan aktif (M12-US4)
Route::middleware('employee.auth')->prefix('portal')->name('portal.')->group(function () {
    Route::get('/cuti', [PortalCutiController::class, 'index'])->name('leave-requests.index');
    Route::post('/cuti', [PortalCutiController::class, 'store'])->name('leave-requests.store');
    Route::delete('/cuti/{id}', [PortalCutiController::class, 'destroy'])->name('leave-requests.destroy');
});

// Endpoint kontrak data khusus karyawan aktif (dikonsumsi M13 & M14 — Autentikasi Bearer/Header HR)
Route::get('/karyawan/aktif', [EmployeeController::class, 'active']);

// Halaman Dokumentasi API (Swagger UI)
Route::view('/api/documentation', 'swagger')->name('swagger.docs');
Route::view('/api/docs', 'swagger');
Route::view('/docs', 'swagger');
