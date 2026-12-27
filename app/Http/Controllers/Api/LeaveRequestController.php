<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveQuota;
use App\Models\LeaveRequest;
use App\Support\DatabaseSchemaGuard;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LeaveRequestController extends Controller
{
    /**
     * GET /api/leave-requests & GET /api/pengajuan-cuti
     * - Admin HR: Melihat seluruh pengajuan cuti karyawan (filter ?status=, ?employee_id=, ?tahun=)
     * - Employee: Hanya melihat daftar pengajuan cuti miliknya sendiri
     */
    public function index(Request $request): JsonResponse
    {
        $auth = AuthController::resolveAuth($request);

        if (! $auth['authenticated']) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Silakan login terlebih dahulu (sertakan Authorization: Bearer <token> atau header X-User-Role).',
            ], 401);
        }

        if ($request->filled('tahun') && (! is_numeric($request->query('tahun')) || (int) $request->query('tahun') < 2000 || (int) $request->query('tahun') > 2100)) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter filter tahun tidak valid.',
                'errors' => [
                    'tahun' => ['Tahun harus berupa bilangan bulat 4 digit antara 2000 hingga 2100.'],
                ],
            ], 422);
        }

        $statusFilter = $request->filled('status') ? strtolower(trim((string) $request->query('status'))) : null;

        if (! $auth['is_hr']) {
            if (! $auth['employee_id']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data kepegawaian untuk akun Anda belum terhubung.',
                    'data' => [],
                ], 404);
            }

            if ($request->filled('employee_id') && (int) $request->query('employee_id') !== (int) $auth['employee_id']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak: Anda hanya diperbolehkan melihat pengajuan cuti milik Anda sendiri.',
                ], 403);
            }

            $requests = DatabaseSchemaGuard::run(function () use ($auth, $statusFilter, $request) {
                $query = LeaveRequest::with('employee:id,nik,nama,jabatan,divisi,status_kerja')
                    ->where('employee_id', $auth['employee_id']);

                if ($statusFilter) {
                    $query->where('status', $statusFilter);
                }

                if ($request->filled('tahun')) {
                    $query->whereYear('tanggal_mulai', (int) $request->query('tahun'));
                }

                return $query->orderBy('created_at', 'desc')->orderBy('id', 'desc')->get();
            });

            return response()->json([
                'success' => true,
                'message' => 'Daftar pengajuan cuti milik Anda berhasil diambil.',
                'data' => $requests,
            ], 200);
        }

        $requests = DatabaseSchemaGuard::run(function () use ($statusFilter, $request) {
            $query = LeaveRequest::with('employee:id,nik,nama,jabatan,divisi,status_kerja');

            if ($statusFilter) {
                $query->where('status', $statusFilter);
            }

            if ($request->filled('employee_id')) {
                $query->where('employee_id', (int) $request->query('employee_id'));
            }

            if ($request->filled('tahun')) {
                $query->whereYear('tanggal_mulai', (int) $request->query('tahun'));
            }

            return $query->orderBy('created_at', 'desc')->orderBy('id', 'desc')->get();
        });

        return response()->json([
            'success' => true,
            'message' => 'Daftar seluruh pengajuan cuti karyawan berhasil diambil.',
            'data' => $requests,
        ], 200);
    }

    /**
     * GET /api/leave-requests/{id} & GET /api/pengajuan-cuti/{id}
     * - Admin HR: Bebas melihat detail pengajuan cuti mana saja
     * - Employee: Hanya boleh melihat detail pengajuan cuti miliknya sendiri
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $auth = AuthController::resolveAuth($request);

        if (! $auth['authenticated']) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
            ], 401);
        }

        $leaveRequest = DatabaseSchemaGuard::run(
            fn () => LeaveRequest::with('employee:id,nik,nama,jabatan,divisi,status_kerja')->find($id)
        );

        if (! $leaveRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengajuan cuti tidak ditemukan.',
            ], 404);
        }

        if (! $auth['is_hr'] && (int) $leaveRequest->employee_id !== (int) $auth['employee_id']) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Anda hanya diperbolehkan melihat pengajuan cuti milik Anda sendiri.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail pengajuan cuti berhasil diambil.',
            'data' => $leaveRequest,
        ], 200);
    }

    /**
     * GET /api/employees/{employeeId}/leave-requests & GET /api/karyawan/{employeeId}/pengajuan-cuti
     * Melihat seluruh riwayat pengajuan cuti beserta ringkasan kuota cuti milik 1 karyawan.
     */
    public function byEmployee(Request $request, string $employeeId): JsonResponse
    {
        $auth = AuthController::resolveAuth($request);

        if (! $auth['authenticated']) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
            ], 401);
        }

        if (! $auth['is_hr'] && (int) $employeeId !== (int) $auth['employee_id']) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Anda hanya diperbolehkan melihat pengajuan cuti milik Anda sendiri.',
            ], 403);
        }

        $employee = DatabaseSchemaGuard::run(fn () => Employee::find($employeeId));

        if (! $employee) {
            return response()->json([
                'success' => false,
                'message' => 'Data karyawan tidak ditemukan.',
            ], 404);
        }

        $tahun = $request->filled('tahun') && is_numeric($request->query('tahun'))
            ? (int) $request->query('tahun')
            : (int) now()->year;

        [$requests, $quota] = DatabaseSchemaGuard::run(function () use ($employee, $request, $tahun) {
            $query = LeaveRequest::where('employee_id', $employee->id);

            if ($request->filled('tahun')) {
                $query->whereYear('tanggal_mulai', $tahun);
            }

            if ($request->filled('status')) {
                $query->where('status', strtolower(trim((string) $request->query('status'))));
            }

            $list = $query->orderBy('tanggal_mulai', 'desc')->orderBy('id', 'desc')->get();
            $leaveQuota = LeaveQuota::where('employee_id', $employee->id)
                ->where('tahun', $tahun)
                ->first();

            return [$list, $leaveQuota];
        });

        return response()->json([
            'success' => true,
            'message' => 'Riwayat pengajuan cuti karyawan berhasil diambil.',
            'data' => [
                'employee' => [
                    'id' => $employee->id,
                    'nik' => $employee->nik,
                    'nama' => $employee->nama,
                    'jabatan' => $employee->jabatan,
                    'divisi' => $employee->divisi,
                    'status_kerja' => $employee->status_kerja,
                ],
                'leave_quota' => $quota,
                'leave_requests' => $requests,
            ],
        ], 200);
    }

    /**
     * POST /api/leave-requests & POST /api/pengajuan-cuti
     * Pengajuan cuti baru oleh Karyawan (status otomatis: 'pending') — M12-US4:
     * 1. Memastikan karyawan berstatus 'aktif'
     * 2. Menghitung jumlah_hari secara otomatis (inklusif) dari tanggal_mulai s/d tanggal_selesai
     * 3. Memvalidasi kecukupan sisa_cuti pada tabel leave_quotas (termasuk memperhitungkan cuti pending)
     * 4. Memvalidasi rentang tanggal tidak bertabrakan dengan pengajuan cuti lain yang masih pending/disetujui
     */
    public function store(Request $request): JsonResponse
    {
        $auth = AuthController::resolveAuth($request);

        if (! $auth['authenticated']) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
            ], 401);
        }

        // Tentukan karyawan pemilik pengajuan cuti berdasarkan RBAC
        if (! $auth['is_hr']) {
            if (! $auth['employee_id']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data kepegawaian untuk akun Anda belum terhubung.',
                ], 422);
            }

            if ($request->filled('employee_id') && (int) $request->input('employee_id') !== (int) $auth['employee_id']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak: Anda hanya diperbolehkan mengajukan cuti untuk diri sendiri.',
                ], 403);
            }

            $targetEmployeeId = (int) $auth['employee_id'];
        } else {
            $targetEmployeeId = $request->filled('employee_id')
                ? $request->input('employee_id')
                : $auth['employee_id'];
        }

        $input = [
            'employee_id' => $targetEmployeeId,
            'tanggal_mulai' => is_string($request->input('tanggal_mulai'))
                ? trim($request->input('tanggal_mulai'))
                : $request->input('tanggal_mulai'),
            'tanggal_selesai' => is_string($request->input('tanggal_selesai'))
                ? trim($request->input('tanggal_selesai'))
                : $request->input('tanggal_selesai'),
            'alasan_cuti' => is_string($request->input('alasan_cuti'))
                ? trim($request->input('alasan_cuti'))
                : $request->input('alasan_cuti'),
        ];

        $validator = Validator::make($input, [
            'employee_id' => ['required', 'integer', 'min:1'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'alasan_cuti' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'employee_id.required' => 'ID karyawan wajib diisi.',
            'employee_id.integer' => 'ID karyawan harus berupa bilangan bulat.',
            'tanggal_mulai.required' => 'Tanggal mulai cuti wajib diisi.',
            'tanggal_mulai.date_format' => 'Format tanggal mulai cuti harus YYYY-MM-DD.',
            'tanggal_selesai.required' => 'Tanggal selesai cuti wajib diisi.',
            'tanggal_selesai.date_format' => 'Format tanggal selesai cuti harus YYYY-MM-DD.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai cuti tidak boleh lebih awal dari tanggal mulai cuti.',
            'alasan_cuti.required' => 'Alasan cuti wajib diisi.',
            'alasan_cuti.min' => 'Alasan cuti minimal 3 karakter.',
            'alasan_cuti.max' => 'Alasan cuti maksimal 1000 karakter.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi pengajuan cuti gagal. Periksa kembali input Anda.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $employee = DatabaseSchemaGuard::run(fn () => Employee::find((int) $input['employee_id']));

        if (! $employee) {
            return response()->json([
                'success' => false,
                'message' => 'Data karyawan tidak ditemukan.',
            ], 404);
        }

        if (strtolower((string) $employee->status_kerja) !== 'aktif') {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan berstatus nonaktif tidak dapat mengajukan cuti.',
                'errors' => [
                    'employee_id' => ['Karyawan berstatus nonaktif tidak dapat mengajukan cuti.'],
                ],
            ], 422);
        }

        $startDate = Carbon::createFromFormat('Y-m-d', $input['tanggal_mulai'])->startOfDay();
        $endDate = Carbon::createFromFormat('Y-m-d', $input['tanggal_selesai'])->startOfDay();

        // Pastikan rentang cuti berada di tahun kalender yang sama agar pemotongan kuota tahunan jelas
        if ($startDate->year !== $endDate->year) {
            return response()->json([
                'success' => false,
                'message' => 'Tanggal mulai dan tanggal selesai cuti harus berada pada tahun yang sama.',
                'errors' => [
                    'tanggal_selesai' => ['Tanggal mulai dan tanggal selesai cuti harus berada dalam tahun kalender yang sama. Ajukan secara terpisah untuk tahun berbeda.'],
                ],
            ], 422);
        }

        $tahun = (int) $startDate->year;
        $jumlahHari = (int) $startDate->diffInDays($endDate) + 1;
        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        // 1. Validasi keberadaan & kecukupan sisa_cuti pada tabel leave_quotas
        $quota = DatabaseSchemaGuard::run(
            fn () => LeaveQuota::where('employee_id', $employee->id)
                ->where('tahun', $tahun)
                ->first()
        );

        if (! $quota) {
            return response()->json([
                'success' => false,
                'message' => "Jatah cuti tahun {$tahun} belum diatur oleh Admin HR.",
                'errors' => [
                    'sisa_cuti' => ["Jatah cuti tahun {$tahun} untuk karyawan {$employee->nama} belum diatur oleh Admin HR."],
                ],
            ], 422);
        }

        $sisaCutiTersedia = (int) $quota->sisa_cuti;

        if ($jumlahHari > $sisaCutiTersedia) {
            return response()->json([
                'success' => false,
                'message' => "Sisa cuti tahun {$tahun} tidak mencukupi. Diminta {$jumlahHari} hari, sisa cuti tersedia {$sisaCutiTersedia} hari.",
                'errors' => [
                    'sisa_cuti' => ["Sisa cuti tidak mencukupi. Pengajuan membutuhkan {$jumlahHari} hari, sedangkan sisa cuti tersedia hanya {$sisaCutiTersedia} hari."],
                ],
            ], 422);
        }

        $pendingDays = (int) DatabaseSchemaGuard::run(
            fn () => LeaveRequest::where('employee_id', $employee->id)
                ->whereYear('tanggal_mulai', $tahun)
                ->whereIn('status', LeaveRequest::PENDING_STATUSES)
                ->sum('jumlah_hari')
        );

        $sisaEfektif = max(0, $sisaCutiTersedia - $pendingDays);

        if ($jumlahHari > $sisaEfektif) {
            return response()->json([
                'success' => false,
                'message' => "Sisa cuti tidak mencukupi karena masih terdapat {$pendingDays} hari pengajuan cuti berstatus pending.",
                'errors' => [
                    'sisa_cuti' => ["Sisa cuti efektif tidak mencukupi. Sisa cuti tersedia {$sisaCutiTersedia} hari, {$pendingDays} hari sedang pending, sisa yang dapat diajukan {$sisaEfektif} hari (diminta {$jumlahHari} hari)."],
                ],
            ], 422);
        }

        // 2. Validasi tanggal tidak bertabrakan dengan pengajuan cuti lain (status pending / disetujui)
        $overlappingRequest = DatabaseSchemaGuard::run(
            fn () => LeaveRequest::where('employee_id', $employee->id)
                ->whereIn('status', LeaveRequest::ACTIVE_OVERLAP_STATUSES)
                ->whereDate('tanggal_mulai', '<=', $endStr)
                ->whereDate('tanggal_selesai', '>=', $startStr)
                ->orderBy('tanggal_mulai', 'asc')
                ->first()
        );

        if ($overlappingRequest) {
            $conflictStart = $overlappingRequest->tanggal_mulai instanceof Carbon
                ? $overlappingRequest->tanggal_mulai->toDateString()
                : substr((string) $overlappingRequest->tanggal_mulai, 0, 10);
            $conflictEnd = $overlappingRequest->tanggal_selesai instanceof Carbon
                ? $overlappingRequest->tanggal_selesai->toDateString()
                : substr((string) $overlappingRequest->tanggal_selesai, 0, 10);

            return response()->json([
                'success' => false,
                'message' => "Tanggal cuti bertabrakan dengan pengajuan cuti sebelumnya ({$conflictStart} s/d {$conflictEnd}, status: {$overlappingRequest->status}).",
                'errors' => [
                    'tanggal_mulai' => ["Tanggal cuti ({$startStr} s/d {$endStr}) bertabrakan dengan pengajuan cuti yang sudah ada ({$conflictStart} s/d {$conflictEnd}, status: {$overlappingRequest->status})."],
                ],
            ], 422);
        }

        // 3. Simpan pengajuan cuti dengan status awal 'pending'
        $leaveRequest = DatabaseSchemaGuard::run(function () use ($employee, $startStr, $endStr, $jumlahHari, $input) {
            return LeaveRequest::create([
                'employee_id' => $employee->id,
                'tanggal_mulai' => $startStr,
                'tanggal_selesai' => $endStr,
                'jumlah_hari' => $jumlahHari,
                'alasan_cuti' => $input['alasan_cuti'],
                'status' => LeaveRequest::STATUS_PENDING,
                'alasan_penolakan' => null,
            ])->load('employee:id,nik,nama,jabatan,divisi,status_kerja');
        });

        $totalPendingBaru = $pendingDays + $jumlahHari;

        return response()->json([
            'success' => true,
            'message' => "Pengajuan cuti selama {$jumlahHari} hari ({$startStr} s/d {$endStr}) berhasil dikirim dengan status pending.",
            'data' => $leaveRequest,
            'quota_summary' => [
                'tahun' => $tahun,
                'jatah_cuti' => (int) $quota->jatah_cuti,
                'sisa_cuti' => $sisaCutiTersedia,
                'hari_pending' => $totalPendingBaru,
                'sisa_dapat_diajukan' => max(0, $sisaCutiTersedia - $totalPendingBaru),
            ],
        ], 201);
    }

    /**
     * DELETE /api/leave-requests/{id} & DELETE /api/pengajuan-cuti/{id}
     * Membatalkan pengajuan cuti yang masih berstatus pending (oleh pemilik atau Admin HR).
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $auth = AuthController::resolveAuth($request);

        if (! $auth['authenticated']) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
            ], 401);
        }

        $leaveRequest = DatabaseSchemaGuard::run(fn () => LeaveRequest::find($id));

        if (! $leaveRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengajuan cuti tidak ditemukan.',
            ], 404);
        }

        if (! $auth['is_hr'] && (int) $leaveRequest->employee_id !== (int) $auth['employee_id']) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Anda hanya dapat membatalkan pengajuan cuti milik Anda sendiri.',
            ], 403);
        }

        if (! $leaveRequest->isPending()) {
            return response()->json([
                'success' => false,
                'message' => "Pengajuan cuti dengan status '{$leaveRequest->status}' tidak dapat dibatalkan.",
            ], 422);
        }

        DatabaseSchemaGuard::run(fn () => $leaveRequest->delete());

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan cuti berstatus pending berhasil dibatalkan.',
        ], 200);
    }
}
