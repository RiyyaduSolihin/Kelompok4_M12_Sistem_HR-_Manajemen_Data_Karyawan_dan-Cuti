<?php

namespace App\Http\Controllers;

use App\Models\LeaveQuota;
use App\Models\LeaveRequest;
use App\Support\DatabaseSchemaGuard;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PortalCutiController extends Controller
{
    /**
     * Menampilkan halaman Portal Karyawan — Pengajuan & Riwayat Cuti (M12-US4)
     * khusus untuk karyawan yang sedang login.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $employee = $user->employee;
        $tahun = (int) $request->query('tahun', now()->year);
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) now()->year;
        }

        $portalUser = [
            'nama' => $employee->nama,
            'nik' => $employee->nik,
            'email' => $user->email,
        ];

        [$quotaSummary, $leaveRequests] = DatabaseSchemaGuard::run(function () use ($employee, $tahun) {
            $quota = LeaveQuota::where('employee_id', $employee->id)
                ->where('tahun', $tahun)
                ->first();

            $requests = LeaveRequest::where('employee_id', $employee->id)
                ->whereYear('tanggal_mulai', $tahun)
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            $pendingItems = $requests->filter(fn (LeaveRequest $item) => $item->isPending());

            $summary = [
                'is_set' => $quota !== null,
                'jatah' => $quota ? (int) $quota->jatah_cuti : 0,
                'terpakai' => $quota ? $quota->cuti_terpakai : 0,
                'pending' => (int) $pendingItems->sum('jumlah_hari'),
                'pending_count' => $pendingItems->count(),
                'sisa' => $quota ? (int) $quota->sisa_cuti : 0,
            ];

            $rows = $requests->map(function (LeaveRequest $item) {
                $startStr = $item->tanggal_mulai instanceof Carbon
                    ? $item->tanggal_mulai->toDateString()
                    : substr((string) $item->tanggal_mulai, 0, 10);
                $endStr = $item->tanggal_selesai instanceof Carbon
                    ? $item->tanggal_selesai->toDateString()
                    : substr((string) $item->tanggal_selesai, 0, 10);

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
                    'tanggal_mulai' => $startStr,
                    'tanggal_selesai' => $endStr,
                    'jumlah_hari' => (int) $item->jumlah_hari,
                    'alasan_cuti' => $item->alasan_cuti,
                    'status' => $normalizedStatus,
                    'alasan_penolakan' => $item->alasan_penolakan,
                ];
            })->values()->all();

            return [$summary, $rows];
        });

        return view('employee-portal.leave-requests', compact(
            'portalUser',
            'tahun',
            'quotaSummary',
            'leaveRequests'
        ));
    }

    /**
     * Memproses form pengajuan cuti baru oleh Karyawan yang sedang login (status: pending)
     * dengan validasi kecukupan sisa_cuti dan tanggal tidak bertabrakan (M12-US4).
     */
    public function store(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;

        $input = [
            'tanggal_mulai' => is_string($request->input('tanggal_mulai')) ? trim($request->input('tanggal_mulai')) : $request->input('tanggal_mulai'),
            'tanggal_selesai' => is_string($request->input('tanggal_selesai')) ? trim($request->input('tanggal_selesai')) : $request->input('tanggal_selesai'),
            'alasan_cuti' => is_string($request->input('alasan_cuti')) ? trim($request->input('alasan_cuti')) : $request->input('alasan_cuti'),
        ];

        $validator = Validator::make($input, [
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'alasan_cuti' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'tanggal_mulai.required' => 'Tanggal mulai cuti wajib diisi.',
            'tanggal_mulai.date_format' => 'Format tanggal mulai cuti tidak valid.',
            'tanggal_selesai.required' => 'Tanggal selesai cuti wajib diisi.',
            'tanggal_selesai.date_format' => 'Format tanggal selesai cuti tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai cuti tidak boleh lebih awal dari tanggal mulai cuti.',
            'alasan_cuti.required' => 'Alasan cuti wajib diisi.',
            'alasan_cuti.min' => 'Alasan cuti minimal 3 karakter.',
            'alasan_cuti.max' => 'Alasan cuti maksimal 1000 karakter.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('portal.leave-requests.index')
                ->withErrors($validator)
                ->withInput();
        }

        $startDate = Carbon::createFromFormat('Y-m-d', $input['tanggal_mulai'])->startOfDay();
        $endDate = Carbon::createFromFormat('Y-m-d', $input['tanggal_selesai'])->startOfDay();

        if ($startDate->year !== $endDate->year) {
            return redirect()
                ->route('portal.leave-requests.index')
                ->withErrors([
                    'tanggal_selesai' => 'Tanggal mulai dan tanggal selesai cuti harus berada dalam tahun kalender yang sama.',
                ])
                ->withInput();
        }

        $tahun = (int) $startDate->year;
        $jumlahHari = (int) $startDate->diffInDays($endDate) + 1;
        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        // 1. Validasi kecukupan sisa_cuti pada tabel leave_quotas
        $quota = DatabaseSchemaGuard::run(
            fn () => LeaveQuota::where('employee_id', $employee->id)
                ->where('tahun', $tahun)
                ->first()
        );

        if (! $quota) {
            return redirect()
                ->route('portal.leave-requests.index', ['tahun' => $tahun])
                ->withErrors([
                    'sisa_cuti' => "Jatah cuti tahun {$tahun} Anda belum diatur oleh Admin HR.",
                ])
                ->withInput();
        }

        $sisaCutiTersedia = (int) $quota->sisa_cuti;

        if ($jumlahHari > $sisaCutiTersedia) {
            return redirect()
                ->route('portal.leave-requests.index', ['tahun' => $tahun])
                ->withErrors([
                    'sisa_cuti' => "Sisa cuti tidak mencukupi. Anda mengajukan {$jumlahHari} hari, sedangkan sisa cuti tersedia hanya {$sisaCutiTersedia} hari.",
                ])
                ->withInput();
        }

        $pendingDays = (int) DatabaseSchemaGuard::run(
            fn () => LeaveRequest::where('employee_id', $employee->id)
                ->whereYear('tanggal_mulai', $tahun)
                ->whereIn('status', LeaveRequest::PENDING_STATUSES)
                ->sum('jumlah_hari')
        );

        $sisaEfektif = max(0, $sisaCutiTersedia - $pendingDays);

        if ($jumlahHari > $sisaEfektif) {
            return redirect()
                ->route('portal.leave-requests.index', ['tahun' => $tahun])
                ->withErrors([
                    'sisa_cuti' => "Sisa cuti efektif tidak mencukupi karena masih ada {$pendingDays} hari pengajuan berstatus pending. Sisa yang dapat diajukan: {$sisaEfektif} hari.",
                ])
                ->withInput();
        }

        // 2. Validasi tanggal tidak bertabrakan dengan pengajuan pending / disetujui lainnya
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

            return redirect()
                ->route('portal.leave-requests.index', ['tahun' => $tahun])
                ->withErrors([
                    'tanggal_mulai' => "Tanggal cuti ({$startStr} s/d {$endStr}) bertabrakan dengan pengajuan cuti sebelumnya ({$conflictStart} s/d {$conflictEnd}, status: {$overlappingRequest->status}).",
                ])
                ->withInput();
        }

        // 3. Simpan pengajuan cuti dengan status awal 'pending'
        DatabaseSchemaGuard::run(function () use ($employee, $startStr, $endStr, $jumlahHari, $input) {
            LeaveRequest::create([
                'employee_id' => $employee->id,
                'tanggal_mulai' => $startStr,
                'tanggal_selesai' => $endStr,
                'jumlah_hari' => $jumlahHari,
                'alasan_cuti' => $input['alasan_cuti'],
                'status' => LeaveRequest::STATUS_PENDING,
                'alasan_penolakan' => null,
            ]);
        });

        return redirect()
            ->route('portal.leave-requests.index', ['tahun' => $tahun])
            ->with('success', "Pengajuan cuti selama {$jumlahHari} hari ({$startStr} s/d {$endStr}) berhasil dikirim dengan status Pending.");
    }

    /**
     * Membatalkan pengajuan cuti milik karyawan yang masih berstatus pending.
     */
    public function destroy(Request $request, string $id): RedirectResponse
    {
        $employee = $request->user()->employee;

        $leaveRequest = DatabaseSchemaGuard::run(fn () => LeaveRequest::find($id));

        if (! $leaveRequest || (int) $leaveRequest->employee_id !== (int) $employee->id) {
            return redirect()
                ->route('portal.leave-requests.index')
                ->withErrors(['leave' => 'Data pengajuan cuti tidak ditemukan atau bukan milik Anda.']);
        }

        if (! $leaveRequest->isPending()) {
            return redirect()
                ->route('portal.leave-requests.index')
                ->withErrors(['leave' => 'Pengajuan cuti yang sudah diproses tidak dapat dibatalkan.']);
        }

        DatabaseSchemaGuard::run(fn () => $leaveRequest->delete());

        return redirect()
            ->route('portal.leave-requests.index')
            ->with('success', 'Pengajuan cuti berstatus Pending berhasil dibatalkan.');
    }
}
