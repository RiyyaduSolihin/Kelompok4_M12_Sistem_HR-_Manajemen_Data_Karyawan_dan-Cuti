<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveQuota;
use App\Support\DatabaseSchemaGuard;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LeaveQuotaController extends Controller
{
    /**
     * Aturan validasi bilangan bulat ketat (menolak desimal, string non-angka, boolean, dan nilai di luar batas).
     */
    private function strictIntegerRule(string $label, int $min = 1, ?int $max = null, ?string $customMessage = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($label, $min, $max, $customMessage): void {
            $defaultError = $customMessage ?? ($min >= 1
                ? "{$label} harus berupa bilangan bulat positif (minimal {$min})."
                : "{$label} harus berupa bilangan bulat tidak negatif (minimal {$min}).");

            if (is_bool($value) || is_float($value) || is_array($value) || is_object($value)) {
                $fail($defaultError);

                return;
            }

            if (is_string($value)) {
                $trimmed = trim($value);
                if ($trimmed === '' || preg_match('/^-?\d+$/', $trimmed) !== 1) {
                    $fail($defaultError);

                    return;
                }
                $intValue = (int) $trimmed;
            } elseif (is_int($value)) {
                $intValue = $value;
            } else {
                $fail($defaultError);

                return;
            }

            if ($intValue < $min) {
                $fail($defaultError);

                return;
            }

            if ($max !== null && $intValue > $max) {
                $fail("{$label} tidak boleh melebihi {$max}.");
            }
        };
    }

    /**
     * GET /api/leave-quotas & GET /api/jatah-cuti
     * - Admin HR: Melihat seluruh data jatah cuti karyawan (bisa difilter ?tahun=2026 & ?employee_id=1)
     * - Employee: Hanya melihat data jatah cuti miliknya sendiri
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

        if ($request->filled('tahun')) {
            $tahunValidator = Validator::make($request->only('tahun'), [
                'tahun' => [$this->strictIntegerRule('Tahun', 2000, 2100, 'Tahun harus berupa bilangan bulat 4 digit antara 2000 hingga 2100.')],
            ]);

            if ($tahunValidator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Parameter filter tahun tidak valid.',
                    'errors' => $tahunValidator->errors(),
                ], 422);
            }
        }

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
                    'message' => 'Akses ditolak: Anda hanya diperbolehkan melihat jatah cuti milik Anda sendiri.',
                ], 403);
            }

            $quotas = DatabaseSchemaGuard::run(function () use ($auth, $request) {
                $query = LeaveQuota::with('employee:id,nik,nama,jabatan,divisi,status_kerja')
                    ->where('employee_id', $auth['employee_id']);

                if ($request->filled('tahun')) {
                    $query->where('tahun', (int) $request->query('tahun'));
                }

                return $query->orderBy('tahun', 'desc')->orderBy('id', 'asc')->get();
            });

            return response()->json([
                'success' => true,
                'message' => 'Data jatah cuti milik Anda berhasil diambil.',
                'data' => $quotas,
            ], 200);
        }

        $quotas = DatabaseSchemaGuard::run(function () use ($request) {
            $query = LeaveQuota::with('employee:id,nik,nama,jabatan,divisi,status_kerja');

            if ($request->filled('tahun')) {
                $query->where('tahun', (int) $request->query('tahun'));
            }

            if ($request->filled('employee_id')) {
                $query->where('employee_id', (int) $request->query('employee_id'));
            }

            return $query->orderBy('tahun', 'desc')->orderBy('employee_id', 'asc')->get();
        });

        return response()->json([
            'success' => true,
            'message' => 'Daftar jatah cuti tahunan karyawan berhasil diambil.',
            'data' => $quotas,
        ], 200);
    }

    /**
     * GET /api/leave-quotas/{id} & GET /api/jatah-cuti/{id}
     * - Admin HR: Bebas melihat detail jatah cuti karyawan mana saja
     * - Employee: Hanya boleh melihat detail jatah cuti miliknya sendiri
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

        $quota = DatabaseSchemaGuard::run(
            fn () => LeaveQuota::with('employee:id,nik,nama,jabatan,divisi,status_kerja')->find($id)
        );

        if (! $quota) {
            return response()->json([
                'success' => false,
                'message' => 'Data jatah cuti tidak ditemukan.',
            ], 404);
        }

        if (! $auth['is_hr'] && (int) $quota->employee_id !== (int) $auth['employee_id']) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Anda hanya diperbolehkan melihat jatah cuti milik Anda sendiri.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail jatah cuti karyawan berhasil diambil.',
            'data' => $quota,
        ], 200);
    }

    /**
     * GET /api/employees/{employeeId}/leave-quotas & GET /api/karyawan/{employeeId}/jatah-cuti
     * Melihat seluruh riwayat jatah cuti tahunan milik satu karyawan tertentu.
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
                'message' => 'Akses ditolak: Anda hanya diperbolehkan melihat jatah cuti milik Anda sendiri.',
            ], 403);
        }

        $employee = DatabaseSchemaGuard::run(fn () => Employee::find($employeeId));

        if (! $employee) {
            return response()->json([
                'success' => false,
                'message' => 'Data karyawan tidak ditemukan.',
            ], 404);
        }

        $quotas = DatabaseSchemaGuard::run(function () use ($employee, $request) {
            $query = LeaveQuota::where('employee_id', $employee->id);

            if ($request->filled('tahun')) {
                $query->where('tahun', (int) $request->query('tahun'));
            }

            return $query->orderBy('tahun', 'desc')->get();
        });

        return response()->json([
            'success' => true,
            'message' => 'Data jatah cuti karyawan berhasil diambil.',
            'data' => [
                'employee' => [
                    'id' => $employee->id,
                    'nik' => $employee->nik,
                    'nama' => $employee->nama,
                    'jabatan' => $employee->jabatan,
                    'divisi' => $employee->divisi,
                    'status_kerja' => $employee->status_kerja,
                ],
                'leave_quotas' => $quotas,
            ],
        ], 200);
    }

    /**
     * POST /api/leave-quotas & POST /api/jatah-cuti
     * Menetapkan jatah cuti tahunan untuk satu karyawan (standar 12 hari/tahun)
     * dan menyinkronkan sisa cuti — HANYA Admin HR (M12-US3).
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

        if (! $auth['is_hr']) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Hanya Admin HR yang dapat mengatur jatah cuti karyawan.',
            ], 403);
        }

        $input = [
            'employee_id' => $request->input('employee_id'),
            'tahun' => $request->exists('tahun') ? $request->input('tahun') : (int) now()->year,
            'jatah_cuti' => $request->exists('jatah_cuti') ? $request->input('jatah_cuti') : LeaveQuota::DEFAULT_QUOTA,
        ];

        $hasExplicitSisa = $request->exists('sisa_cuti');
        if ($hasExplicitSisa) {
            $input['sisa_cuti'] = $request->input('sisa_cuti');
        }

        $rules = [
            'employee_id' => [
                'required',
                $this->strictIntegerRule('ID Karyawan', 1, null, 'ID karyawan harus berupa bilangan bulat positif.'),
                'exists:employees,id',
            ],
            'tahun' => [
                'required',
                $this->strictIntegerRule('Tahun', 2000, 2100, 'Tahun harus berupa bilangan bulat 4 digit antara 2000 hingga 2100.'),
            ],
            'jatah_cuti' => [
                'required',
                $this->strictIntegerRule('Jatah cuti', 1, 365, 'Jatah cuti harus berupa bilangan bulat positif (minimal 1 hari).'),
            ],
        ];

        if ($hasExplicitSisa) {
            $rules['sisa_cuti'] = [
                'required',
                $this->strictIntegerRule('Sisa cuti', 0, 365, 'Sisa cuti harus berupa bilangan bulat tidak negatif (minimal 0 hari).'),
            ];
        }

        $messages = [
            'employee_id.required' => 'Karyawan wajib dipilih.',
            'employee_id.exists' => 'Data karyawan tidak ditemukan.',
            'tahun.required' => 'Tahun jatah cuti wajib diisi.',
            'jatah_cuti.required' => 'Jatah cuti wajib diisi.',
            'sisa_cuti.required' => 'Sisa cuti wajib diisi jika disertakan.',
        ];

        $validator = Validator::make($input, $rules, $messages);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi jatah cuti gagal. Periksa kembali input Anda.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $employeeId = (int) $input['employee_id'];
        $tahun = (int) $input['tahun'];
        $jatahCuti = (int) $input['jatah_cuti'];
        $sisaCuti = $hasExplicitSisa ? (int) $input['sisa_cuti'] : $jatahCuti;

        if ($sisaCuti > $jatahCuti) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi jatah cuti gagal.',
                'errors' => [
                    'sisa_cuti' => ["Sisa cuti ({$sisaCuti} hari) tidak boleh melebihi jatah cuti ({$jatahCuti} hari)."],
                ],
            ], 422);
        }

        $employee = DatabaseSchemaGuard::run(fn () => Employee::find($employeeId));

        if (! $employee) {
            return response()->json([
                'success' => false,
                'message' => 'Data karyawan tidak ditemukan.',
            ], 404);
        }

        if (strtolower((string) $employee->status_kerja) !== 'aktif') {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan berstatus nonaktif tidak dapat diberikan jatah cuti tahunan baru.',
                'errors' => [
                    'employee_id' => ['Karyawan berstatus nonaktif tidak dapat diberikan jatah cuti tahunan baru.'],
                ],
            ], 422);
        }

        $exists = DatabaseSchemaGuard::run(
            fn () => LeaveQuota::where('employee_id', $employeeId)->where('tahun', $tahun)->exists()
        );

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => "Jatah cuti untuk karyawan tersebut pada tahun {$tahun} sudah terdaftar.",
                'errors' => [
                    'tahun' => ["Jatah cuti untuk karyawan tersebut pada tahun {$tahun} sudah terdaftar. Gunakan endpoint update (PUT/PATCH) untuk mengubahnya."],
                ],
            ], 422);
        }

        $quota = DatabaseSchemaGuard::run(function () use ($employeeId, $tahun, $jatahCuti, $sisaCuti) {
            return LeaveQuota::create([
                'employee_id' => $employeeId,
                'tahun' => $tahun,
                'jatah_cuti' => $jatahCuti,
                'sisa_cuti' => $sisaCuti,
            ])->load('employee:id,nik,nama,jabatan,divisi,status_kerja');
        });

        return response()->json([
            'success' => true,
            'message' => "Jatah cuti tahunan ({$jatahCuti} hari) berhasil ditetapkan dan sisa cuti tersinkronisasi.",
            'data' => $quota,
        ], 201);
    }

    /**
     * PUT|PATCH /api/leave-quotas/{id} & PUT|PATCH /api/jatah-cuti/{id}
     * Memperbarui jatah cuti tahunan karyawan dan menyinkronkan sisa cuti secara otomatis
     * berdasarkan cuti yang telah terpakai — HANYA Admin HR (M12-US3).
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $auth = AuthController::resolveAuth($request);

        if (! $auth['authenticated']) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
            ], 401);
        }

        if (! $auth['is_hr']) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Hanya Admin HR yang dapat memperbarui jatah cuti karyawan.',
            ], 403);
        }

        $quota = DatabaseSchemaGuard::run(fn () => LeaveQuota::find($id));

        if (! $quota) {
            return response()->json([
                'success' => false,
                'message' => 'Data jatah cuti tidak ditemukan.',
            ], 404);
        }

        $input = [
            'jatah_cuti' => $request->input('jatah_cuti'),
        ];

        $rules = [
            'jatah_cuti' => [
                'required',
                $this->strictIntegerRule('Jatah cuti', 1, 365, 'Jatah cuti harus berupa bilangan bulat positif (minimal 1 hari).'),
            ],
        ];

        $hasTahun = $request->exists('tahun');
        if ($hasTahun) {
            $input['tahun'] = $request->input('tahun');
            $rules['tahun'] = [
                'required',
                $this->strictIntegerRule('Tahun', 2000, 2100, 'Tahun harus berupa bilangan bulat 4 digit antara 2000 hingga 2100.'),
            ];
        }

        $hasExplicitSisa = $request->exists('sisa_cuti');
        if ($hasExplicitSisa) {
            $input['sisa_cuti'] = $request->input('sisa_cuti');
            $rules['sisa_cuti'] = [
                'required',
                $this->strictIntegerRule('Sisa cuti', 0, 365, 'Sisa cuti harus berupa bilangan bulat tidak negatif (minimal 0 hari).'),
            ];
        }

        $validator = Validator::make($input, $rules, [
            'jatah_cuti.required' => 'Jatah cuti wajib diisi.',
            'tahun.required' => 'Tahun wajib diisi jika disertakan.',
            'sisa_cuti.required' => 'Sisa cuti wajib diisi jika disertakan.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi pembaruan jatah cuti gagal. Periksa kembali input Anda.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $newJatah = (int) $input['jatah_cuti'];
        $newTahun = $hasTahun ? (int) $input['tahun'] : (int) $quota->tahun;

        if ($newTahun !== (int) $quota->tahun) {
            $duplicate = DatabaseSchemaGuard::run(
                fn () => LeaveQuota::where('employee_id', $quota->employee_id)
                    ->where('tahun', $newTahun)
                    ->where('id', '!=', $quota->id)
                    ->exists()
            );

            if ($duplicate) {
                return response()->json([
                    'success' => false,
                    'message' => "Jatah cuti untuk karyawan tersebut pada tahun {$newTahun} sudah terdaftar.",
                    'errors' => [
                        'tahun' => ["Jatah cuti untuk karyawan tersebut pada tahun {$newTahun} sudah terdaftar."],
                    ],
                ], 422);
            }
        }

        // Sinkronisasi sisa_cuti berdasarkan cuti yang sudah terpakai
        $cutiTerpakai = max(0, (int) $quota->jatah_cuti - (int) $quota->sisa_cuti);

        if ($hasExplicitSisa) {
            $newSisa = (int) $input['sisa_cuti'];
            if ($newSisa > $newJatah) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi pembaruan jatah cuti gagal.',
                    'errors' => [
                        'sisa_cuti' => ["Sisa cuti ({$newSisa} hari) tidak boleh melebihi jatah cuti ({$newJatah} hari)."],
                    ],
                ], 422);
            }
        } else {
            if ($newJatah < $cutiTerpakai) {
                return response()->json([
                    'success' => false,
                    'message' => "Jatah cuti baru ({$newJatah} hari) tidak boleh lebih kecil dari cuti yang sudah terpakai ({$cutiTerpakai} hari).",
                    'errors' => [
                        'jatah_cuti' => ["Jatah cuti baru ({$newJatah} hari) tidak boleh lebih kecil dari cuti yang sudah terpakai ({$cutiTerpakai} hari)."],
                    ],
                ], 422);
            }

            $newSisa = $newJatah - $cutiTerpakai;
        }

        DatabaseSchemaGuard::run(function () use ($quota, $newTahun, $newJatah, $newSisa) {
            $quota->update([
                'tahun' => $newTahun,
                'jatah_cuti' => $newJatah,
                'sisa_cuti' => $newSisa,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Jatah cuti tahunan berhasil diperbarui dan sisa cuti telah disinkronkan.',
            'data' => $quota->fresh('employee:id,nik,nama,jabatan,divisi,status_kerja'),
        ], 200);
    }

    /**
     * POST /api/leave-quotas/initialize & POST /api/jatah-cuti/inisialisasi
     * Menetapkan jatah cuti tahunan massal (standar 12 hari/tahun) untuk seluruh karyawan aktif
     * yang belum memiliki catatan kuota pada tahun yang dipilih — HANYA Admin HR (M12-US3).
     */
    public function initialize(Request $request): JsonResponse
    {
        $auth = AuthController::resolveAuth($request);

        if (! $auth['authenticated']) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
            ], 401);
        }

        if (! $auth['is_hr']) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Hanya Admin HR yang dapat menginisialisasi jatah cuti tahunan.',
            ], 403);
        }

        $input = [
            'tahun' => $request->exists('tahun') ? $request->input('tahun') : (int) now()->year,
            'jatah_cuti' => $request->exists('jatah_cuti') ? $request->input('jatah_cuti') : LeaveQuota::DEFAULT_QUOTA,
        ];

        $validator = Validator::make($input, [
            'tahun' => [
                'required',
                $this->strictIntegerRule('Tahun', 2000, 2100, 'Tahun harus berupa bilangan bulat 4 digit antara 2000 hingga 2100.'),
            ],
            'jatah_cuti' => [
                'required',
                $this->strictIntegerRule('Jatah cuti', 1, 365, 'Jatah cuti harus berupa bilangan bulat positif (minimal 1 hari).'),
            ],
        ], [
            'tahun.required' => 'Tahun wajib diisi.',
            'jatah_cuti.required' => 'Jatah cuti wajib diisi.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi inisialisasi jatah cuti gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tahun = (int) $input['tahun'];
        $jatahCuti = (int) $input['jatah_cuti'];

        $result = DatabaseSchemaGuard::run(function () use ($tahun, $jatahCuti) {
            $activeEmployees = Employee::where('status_kerja', 'aktif')
                ->orderBy('id', 'asc')
                ->get();

            $existingEmployeeIds = LeaveQuota::where('tahun', $tahun)
                ->pluck('employee_id')
                ->all();

            $created = [];
            $skippedCount = 0;

            foreach ($activeEmployees as $employee) {
                if (in_array($employee->id, $existingEmployeeIds, true)) {
                    $skippedCount++;

                    continue;
                }

                $created[] = LeaveQuota::create([
                    'employee_id' => $employee->id,
                    'tahun' => $tahun,
                    'jatah_cuti' => $jatahCuti,
                    'sisa_cuti' => $jatahCuti,
                ])->load('employee:id,nik,nama,jabatan,divisi,status_kerja');
            }

            return [
                'tahun' => $tahun,
                'jatah_cuti_standar' => $jatahCuti,
                'created_count' => count($created),
                'skipped_count' => $skippedCount,
                'created' => $created,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => "Inisialisasi jatah cuti tahun {$tahun} ({$jatahCuti} hari) selesai: {$result['created_count']} karyawan ditambahkan, {$result['skipped_count']} karyawan dilewati karena sudah terdaftar.",
            'data' => $result,
        ], 201);
    }

    /**
     * DELETE /api/leave-quotas/{id} & DELETE /api/jatah-cuti/{id}
     * Menghapus data jatah cuti tahunan jika belum ada cuti yang terpakai — HANYA Admin HR.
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

        if (! $auth['is_hr']) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak: Hanya Admin HR yang dapat menghapus data jatah cuti.',
            ], 403);
        }

        $quota = DatabaseSchemaGuard::run(fn () => LeaveQuota::find($id));

        if (! $quota) {
            return response()->json([
                'success' => false,
                'message' => 'Data jatah cuti tidak ditemukan.',
            ], 404);
        }

        $cutiTerpakai = max(0, (int) $quota->jatah_cuti - (int) $quota->sisa_cuti);
        if ($cutiTerpakai > 0) {
            return response()->json([
                'success' => false,
                'message' => "Data jatah cuti tidak dapat dihapus karena sudah terpakai sebanyak {$cutiTerpakai} hari.",
            ], 422);
        }

        DatabaseSchemaGuard::run(fn () => $quota->delete());

        return response()->json([
            'success' => true,
            'message' => 'Data jatah cuti tahunan berhasil dihapus.',
        ], 200);
    }
}
