<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\LeaveQuotaController;
use App\Http\Controllers\Api\LeaveRequestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Endpoint Autentikasi & Perjanjian User / Role (Lintas 4 Modul)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::get('/me', [AuthController::class, 'me']);
Route::get('/auth/me', [AuthController::class, 'me']);
Route::get('/user', [AuthController::class, 'me']);

Route::post('/logout', [AuthController::class, 'logout']);
Route::post('/auth/logout', [AuthController::class, 'logout']);

Route::get('/users', [AuthController::class, 'users']);

/*
|--------------------------------------------------------------------------
| 2. Endpoint Karyawan Aktif — HANYA HR (Poin 4 & Poin 8)
|    (Diselaraskan antara /api/employees/* dan /api/karyawan/*)
|--------------------------------------------------------------------------
*/
Route::get('/employees/me', [AuthController::class, 'me']);
Route::get('/karyawan/me', [AuthController::class, 'me']);
Route::get('/employees/active', [EmployeeController::class, 'active']);
Route::get('/employees/aktif', [EmployeeController::class, 'active']);
Route::get('/karyawan/aktif', [EmployeeController::class, 'active']);
Route::get('/karyawan/active', [EmployeeController::class, 'active']);

/*
|--------------------------------------------------------------------------
| 3. Endpoint Deaktivasi, Aktivasi Kembali & Riwayat Status — HANYA HR (Poin 6)
|--------------------------------------------------------------------------
*/
Route::patch('/employees/{id}/deactivate', [EmployeeController::class, 'deactivate']);
Route::patch('/karyawan/{id}/deactivate', [EmployeeController::class, 'deactivate']);

Route::patch('/employees/{id}/activate', [EmployeeController::class, 'activate']);
Route::patch('/karyawan/{id}/activate', [EmployeeController::class, 'activate']);

Route::get('/employees/{id}/status-histories', [EmployeeController::class, 'statusHistories']);
Route::get('/karyawan/{id}/status-histories', [EmployeeController::class, 'statusHistories']);

/*
|--------------------------------------------------------------------------
| 4. Endpoint CRUD Employees & Karyawan — Identik 100% (Poin 3, 5, 7)
|    - GET /api/employees & /api/karyawan: HR (semua), User biasa (diri sendiri)
|    - GET /api/employees/{id} & /api/karyawan/{id}: HR (semua), User biasa (diri sendiri)
|    - POST & PUT/PATCH: Hanya HR
|--------------------------------------------------------------------------
*/
Route::apiResource('employees', EmployeeController::class)->names('api.employees')->except(['destroy']);
Route::apiResource('karyawan', EmployeeController::class)->names('api.karyawan')->parameters([
    'karyawan' => 'employee',
])->except(['destroy']);

/*
|--------------------------------------------------------------------------
| 5. Endpoint Pengaturan Jatah Cuti Tahunan (M12-US3)
|    - GET /api/leave-quotas & /api/jatah-cuti: HR (semua), Employee (milik sendiri)
|    - GET /api/employees/{employeeId}/leave-quotas & /api/karyawan/{employeeId}/jatah-cuti
|    - POST /api/leave-quotas/initialize & /api/jatah-cuti/inisialisasi: Hanya HR (default 12 hari)
|    - POST, PUT/PATCH, DELETE: Hanya HR (validasi bilangan bulat positif + sinkronisasi sisa_cuti)
|--------------------------------------------------------------------------
*/
Route::post('/leave-quotas/initialize', [LeaveQuotaController::class, 'initialize']);
Route::post('/jatah-cuti/inisialisasi', [LeaveQuotaController::class, 'initialize']);

Route::get('/employees/{employeeId}/leave-quotas', [LeaveQuotaController::class, 'byEmployee']);
Route::get('/karyawan/{employeeId}/jatah-cuti', [LeaveQuotaController::class, 'byEmployee']);

Route::apiResource('leave-quotas', LeaveQuotaController::class)->names('api.leave-quotas');
Route::apiResource('jatah-cuti', LeaveQuotaController::class)->names('api.jatah-cuti')->parameters([
    'jatah-cuti' => 'leave_quota',
]);

/*
|--------------------------------------------------------------------------
| 6. Endpoint Pengajuan & Persetujuan Cuti + Kontrak M13 (M12-US4 & M12-US5)
|    - GET /api/leaves/approved: Kontrak data cuti disetujui ke Modul M13 (Hanya HR)
|    - PATCH /api/leave-requests/{id}/approve: Setujui cuti & potong sisa_cuti otomatis (Hanya HR)
|    - PATCH /api/leave-requests/{id}/reject: Tolak cuti & catat alasan_penolakan (Hanya HR)
|    - GET /api/leave-requests & /api/pengajuan-cuti: HR (semua), Employee (milik sendiri)
|    - GET /api/employees/{employeeId}/leave-requests & /api/karyawan/{employeeId}/pengajuan-cuti
|    - POST /api/leave-requests & /api/pengajuan-cuti: Pengajuan cuti baru (status 'pending')
|    - DELETE /api/leave-requests/{id} & /api/pengajuan-cuti/{id}: Batalkan pengajuan pending
|--------------------------------------------------------------------------
*/
Route::get('/leaves/approved', [LeaveRequestController::class, 'approved']);
Route::get('/leave-requests/approved', [LeaveRequestController::class, 'approved']);
Route::get('/pengajuan-cuti/disetujui', [LeaveRequestController::class, 'approved']);

Route::patch('/leave-requests/{id}/approve', [LeaveRequestController::class, 'approve']);
Route::patch('/pengajuan-cuti/{id}/approve', [LeaveRequestController::class, 'approve']);
Route::patch('/pengajuan-cuti/{id}/setujui', [LeaveRequestController::class, 'approve']);
Route::patch('/leaves/{id}/approve', [LeaveRequestController::class, 'approve']);

Route::patch('/leave-requests/{id}/reject', [LeaveRequestController::class, 'reject']);
Route::patch('/pengajuan-cuti/{id}/reject', [LeaveRequestController::class, 'reject']);
Route::patch('/pengajuan-cuti/{id}/tolak', [LeaveRequestController::class, 'reject']);
Route::patch('/leaves/{id}/reject', [LeaveRequestController::class, 'reject']);

Route::get('/employees/{employeeId}/leave-requests', [LeaveRequestController::class, 'byEmployee']);
Route::get('/karyawan/{employeeId}/pengajuan-cuti', [LeaveRequestController::class, 'byEmployee']);

Route::apiResource('leave-requests', LeaveRequestController::class)
    ->names('api.leave-requests')
    ->only(['index', 'store', 'show', 'destroy']);
Route::apiResource('pengajuan-cuti', LeaveRequestController::class)
    ->names('api.pengajuan-cuti')
    ->parameters(['pengajuan-cuti' => 'leave_request'])
    ->only(['index', 'store', 'show', 'destroy']);
