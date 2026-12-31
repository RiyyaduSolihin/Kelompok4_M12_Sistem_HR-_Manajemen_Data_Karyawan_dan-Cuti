<?php

namespace App\Http\Controllers;

use App\Models\LeaveQuota;
use App\Models\LeaveRequest;
use App\Support\DatabaseSchemaGuard;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PersetujuanCutiController extends Controller
{
    /**
     * Menampilkan halaman Persetujuan Cuti khusus Admin HR (M12-US5)
     * menggunakan data nyata dari tabel `leave_requests` dan `leave_quotas`.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $hrEmployeeId = $user?->employee_id ? (int) $user->employee_id : null;
        $hrNik = $user?->employee?->nik ?? 'EMP-1001';

        $requestedYear = $request->query('tahun');
        $tahun = (is_numeric($requestedYear) && (int) $requestedYear >= 2000 && (int) $requestedYear <= 2100)
            ? (int) $requestedYear
            : (int) now()->year;

        [$leaveRequests, $m13SyncCount] = DatabaseSchemaGuard::run(function () use ($hrEmployeeId, $tahun) {
            $query = LeaveRequest::with('employee:id,nik,nama,jabatan,divisi,status_kerja')
                ->whereHas('employee')
                ->whereYear('tanggal_mulai', $tahun);

            // Kecualikan pengajuan milik akun HR yang sedang login (mencegah self-approval)
            if ($hrEmployeeId !== null) {
                $query->where('employee_id', '!=', $hrEmployeeId);
            }

            $items = $query
                ->orderByRaw("CASE WHEN status IN ('pending', 'menunggu') THEN 0 ELSE 1 END")
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            $quotasByEmployee = LeaveQuota::where('tahun', $tahun)
                ->get()
                ->keyBy('employee_id');

            $rows = $items->map(function (LeaveRequest $item) use ($quotasByEmployee) {
                $employee = $item->employee;
                /** @var LeaveQuota|null $quota */
                $quota = $quotasByEmployee->get($item->employee_id);

                $startStr = $item->tanggal_mulai instanceof Carbon
                    ? $item->tanggal_mulai->toDateString()
                    : substr((string) $item->tanggal_mulai, 0, 10);
                $endStr = $item->tanggal_selesai instanceof Carbon
                    ? $item->tanggal_selesai->toDateString()
                    : substr((string) $item->tanggal_selesai, 0, 10);
                $createdStr = $item->created_at instanceof Carbon
                    ? $item->created_at->toDateString()
                    : now()->toDateString();

                $normalizedStatus = strtolower((string) $item->status);
                if ($normalizedStatus === 'menunggu') {
                    $normalizedStatus = 'pending';
                } elseif ($normalizedStatus === 'approved') {
                    $normalizedStatus = 'disetujui';
                } elseif ($normalizedStatus === 'rejected') {
                    $normalizedStatus = 'ditolak';
                }

                return [
                    'id' => $item->id,
                    'tanggal_pengajuan' => $createdStr,
                    'nama' => $employee?->nama ?? '-',
                    'nik' => $employee?->nik ?? '-',
                    'jabatan' => $employee?->jabatan ?? '-',
                    'divisi' => $employee?->divisi ?? '-',
                    'tanggal_mulai' => $startStr,
                    'tanggal_selesai' => $endStr,
                    'jumlah_hari' => (int) $item->jumlah_hari,
                    'jatah_cuti' => $quota ? (int) $quota->jatah_cuti : null,
                    'sisa_cuti' => $quota ? (int) $quota->sisa_cuti : 0,
                    'alasan_cuti' => $item->alasan_cuti,
                    'status' => $normalizedStatus,
                    'alasan_penolakan' => $item->alasan_penolakan,
                    'approve_url' => route('persetujuan-cuti.approve', $item->id),
                    'reject_url' => route('persetujuan-cuti.reject', $item->id),
                ];
            })->values()->all();

            $approvedTotal = LeaveRequest::whereHas('employee')
                ->whereIn('status', [LeaveRequest::STATUS_APPROVED, 'approved'])
                ->count();

            return [$rows, $approvedTotal];
        });

        $m13ContractUrl = route('persetujuan-cuti.m13-contract');

        return view('leave-approvals.index', compact(
            'tahun',
            'hrNik',
            'm13SyncCount',
            'm13ContractUrl',
            'leaveRequests'
        ));
    }

    /**
     * Menyetujui pengajuan cuti pending dan otomatis memotong sisa_cuti pada tabel leave_quotas (M12-US5).
     */
    public function approve(Request $request, string $id): RedirectResponse
    {
        $hrEmployeeId = $request->user()?->employee_id ? (int) $request->user()->employee_id : null;

        $result = DatabaseSchemaGuard::run(function () use ($id, $hrEmployeeId) {
            return DB::transaction(function () use ($id, $hrEmployeeId) {
                $leaveRequest = LeaveRequest::with('employee:id,nik,nama')
                    ->lockForUpdate()
                    ->find($id);

                if (! $leaveRequest) {
                    return ['ok' => false, 'message' => 'Data pengajuan cuti tidak ditemukan.'];
                }

                if ($hrEmployeeId !== null && (int) $leaveRequest->employee_id === $hrEmployeeId) {
                    return ['ok' => false, 'message' => 'Anda tidak diperbolehkan menyetujui pengajuan cuti milik sendiri.'];
                }

                if (! $leaveRequest->isPending()) {
                    return ['ok' => false, 'message' => "Pengajuan cuti #{$leaveRequest->id} sudah diproses sebelumnya dengan status '{$leaveRequest->status}'."];
                }

                $tahun = $leaveRequest->tanggal_mulai instanceof Carbon
                    ? (int) $leaveRequest->tanggal_mulai->year
                    : (int) Carbon::parse((string) $leaveRequest->tanggal_mulai)->year;

                $quota = LeaveQuota::where('employee_id', $leaveRequest->employee_id)
                    ->where('tahun', $tahun)
                    ->lockForUpdate()
                    ->first();

                if (! $quota) {
                    return ['ok' => false, 'message' => "Jatah cuti tahun {$tahun} untuk karyawan ini belum diatur."];
                }

                $jumlahHari = (int) $leaveRequest->jumlah_hari;
                $sisaSebelum = (int) $quota->sisa_cuti;

                if ($sisaSebelum < $jumlahHari) {
                    return ['ok' => false, 'message' => "Sisa cuti karyawan tidak mencukupi ({$sisaSebelum} hari tersedia, dibutuhkan {$jumlahHari} hari)."];
                }

                $quota->sisa_cuti = $sisaSebelum - $jumlahHari;
                $quota->save();

                $leaveRequest->status = LeaveRequest::STATUS_APPROVED;
                $leaveRequest->alasan_penolakan = null;
                $leaveRequest->save();

                $empName = $leaveRequest->employee?->nama ?? 'karyawan';

                return [
                    'ok' => true,
                    'message' => "Pengajuan cuti {$empName} (#{$leaveRequest->id}) disetujui. Sisa cuti otomatis terpotong {$jumlahHari} hari (sisa: {$quota->sisa_cuti} hari).",
                ];
            });
        });

        if (! $result['ok']) {
            return redirect()
                ->route('persetujuan-cuti.index')
                ->withErrors(['approve' => $result['message']]);
        }

        return redirect()
            ->route('persetujuan-cuti.index')
            ->with('success', $result['message']);
    }

    /**
     * Menolak pengajuan cuti pending dengan wajib mencatat alasan_penolakan (tanpa mengurangi sisa_cuti).
     */
    public function reject(Request $request, string $id): RedirectResponse
    {
        $rawReason = $request->input('alasan_penolakan');
        $trimmedReason = is_string($rawReason) ? trim($rawReason) : $rawReason;

        $validator = Validator::make(['alasan_penolakan' => $trimmedReason], [
            'alasan_penolakan' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi saat menolak pengajuan cuti.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 3 karakter.',
            'alasan_penolakan.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('persetujuan-cuti.index')
                ->withErrors($validator);
        }

        $hrEmployeeId = $request->user()?->employee_id ? (int) $request->user()->employee_id : null;

        $result = DatabaseSchemaGuard::run(function () use ($id, $hrEmployeeId, $trimmedReason) {
            return DB::transaction(function () use ($id, $hrEmployeeId, $trimmedReason) {
                $leaveRequest = LeaveRequest::with('employee:id,nik,nama')
                    ->lockForUpdate()
                    ->find($id);

                if (! $leaveRequest) {
                    return ['ok' => false, 'message' => 'Data pengajuan cuti tidak ditemukan.'];
                }

                if ($hrEmployeeId !== null && (int) $leaveRequest->employee_id === $hrEmployeeId) {
                    return ['ok' => false, 'message' => 'Anda tidak diperbolehkan memproses pengajuan cuti milik sendiri.'];
                }

                if (! $leaveRequest->isPending()) {
                    return ['ok' => false, 'message' => "Pengajuan cuti #{$leaveRequest->id} sudah diproses sebelumnya dengan status '{$leaveRequest->status}'."];
                }

                $leaveRequest->status = LeaveRequest::STATUS_REJECTED;
                $leaveRequest->alasan_penolakan = $trimmedReason;
                $leaveRequest->save();

                $empName = $leaveRequest->employee?->nama ?? 'karyawan';

                return [
                    'ok' => true,
                    'message' => "Pengajuan cuti {$empName} (#{$leaveRequest->id}) ditolak dengan alasan tercatat. Sisa cuti karyawan tidak berubah.",
                ];
            });
        });

        if (! $result['ok']) {
            return redirect()
                ->route('persetujuan-cuti.index')
                ->withErrors(['reject' => $result['message']]);
        }

        return redirect()
            ->route('persetujuan-cuti.index')
            ->with('success', $result['message']);
    }

    /**
     * Pratinjau JSON Kontrak M13 (GET /api/leaves/approved) langsung dari sesi Web Admin HR.
     */
    public function m13Contract(): JsonResponse
    {
        $approvedLeaves = DatabaseSchemaGuard::run(function () {
            return LeaveRequest::with('employee:id,nik,nama,jabatan,divisi,status_kerja')
                ->whereHas('employee')
                ->whereIn('status', [LeaveRequest::STATUS_APPROVED, 'approved'])
                ->orderBy('tanggal_mulai', 'asc')
                ->orderBy('id', 'asc')
                ->get()
                ->map(function (LeaveRequest $item) {
                    $startStr = $item->tanggal_mulai instanceof Carbon
                        ? $item->tanggal_mulai->toDateString()
                        : substr((string) $item->tanggal_mulai, 0, 10);
                    $endStr = $item->tanggal_selesai instanceof Carbon
                        ? $item->tanggal_selesai->toDateString()
                        : substr((string) $item->tanggal_selesai, 0, 10);

                    return [
                        'id' => $item->id,
                        'employee_id' => (int) $item->employee_id,
                        'nik' => $item->employee?->nik,
                        'nama' => $item->employee?->nama,
                        'jabatan' => $item->employee?->jabatan,
                        'divisi' => $item->employee?->divisi,
                        'tanggal_mulai' => $startStr,
                        'tanggal_selesai' => $endStr,
                        'jumlah_hari' => (int) $item->jumlah_hari,
                        'alasan_cuti' => $item->alasan_cuti,
                        'status' => LeaveRequest::STATUS_APPROVED,
                    ];
                })
                ->values();
        });

        return response()->json([
            'success' => true,
            'contract_endpoint' => 'GET /api/leaves/approved',
            'message' => 'Daftar pengajuan cuti yang disetujui untuk sinkronisasi Modul M13.',
            'total' => $approvedLeaves->count(),
            'data' => $approvedLeaves,
        ], 200);
    }
}
