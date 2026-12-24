<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\LeaveQuota;
use App\Support\DatabaseSchemaGuard;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class JatahCutiController extends Controller
{
    /**
     * Aturan validasi bilangan bulat ketat untuk input form web.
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
     * Menampilkan halaman Pengaturan Jatah Cuti Tahunan (M12-US3)
     * menggunakan data nyata karyawan aktif & tabel `leave_quotas`.
     */
    public function index(Request $request): View
    {
        $currentYear = (int) now()->year;
        $requestedYear = $request->query('tahun');
        $tahun = (is_numeric($requestedYear) && (int) $requestedYear >= 2000 && (int) $requestedYear <= 2100)
            ? (int) $requestedYear
            : $currentYear;

        $defaultQuota = LeaveQuota::DEFAULT_QUOTA;

        [$quotaRows, $years] = DatabaseSchemaGuard::run(function () use ($tahun, $currentYear) {
            $activeEmployees = Employee::where('status_kerja', 'aktif')
                ->orderBy('id', 'asc')
                ->get();

            $quotasByEmployee = LeaveQuota::where('tahun', $tahun)
                ->get()
                ->keyBy('employee_id');

            $rows = $activeEmployees->map(function (Employee $employee) use ($quotasByEmployee) {
                /** @var LeaveQuota|null $quota */
                $quota = $quotasByEmployee->get($employee->id);

                return [
                    'id' => $employee->id,
                    'quota_id' => $quota?->id,
                    'nik' => $employee->nik,
                    'nama' => $employee->nama,
                    'jabatan' => $employee->jabatan,
                    'divisi' => $employee->divisi,
                    'jatah_cuti' => $quota ? (int) $quota->jatah_cuti : null,
                    'sisa_cuti' => $quota ? (int) $quota->sisa_cuti : null,
                    'terpakai' => $quota ? $quota->cuti_terpakai : 0,
                ];
            })->values()->all();

            $existingYears = LeaveQuota::select('tahun')
                ->distinct()
                ->pluck('tahun')
                ->map(fn ($y) => (int) $y)
                ->all();

            $yearOptions = array_values(array_unique(array_merge(
                [$currentYear + 1, $currentYear, $currentYear - 1, $tahun],
                $existingYears
            )));
            rsort($yearOptions);

            return [$rows, $yearOptions];
        });

        return view('leave-quotas.index', compact('tahun', 'years', 'defaultQuota', 'quotaRows'));
    }

    /**
     * Terapkan jatah cuti standar (12 hari/tahun) secara massal untuk seluruh karyawan aktif
     * yang belum memiliki jatah cuti pada tahun yang dipilih.
     */
    public function initialize(Request $request): RedirectResponse
    {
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
            'tahun.required' => 'Tahun jatah cuti wajib diisi.',
            'jatah_cuti.required' => 'Jatah cuti wajib diisi.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('jatah-cuti.index', ['tahun' => is_numeric($request->input('tahun')) ? (int) $request->input('tahun') : (int) now()->year])
                ->withErrors($validator);
        }

        $tahun = (int) $input['tahun'];
        $jatahCuti = (int) $input['jatah_cuti'];

        [$createdCount, $skippedCount] = DatabaseSchemaGuard::run(function () use ($tahun, $jatahCuti) {
            $activeEmployees = Employee::where('status_kerja', 'aktif')
                ->orderBy('id', 'asc')
                ->get();

            $existingIds = LeaveQuota::where('tahun', $tahun)
                ->pluck('employee_id')
                ->all();

            $created = 0;
            $skipped = 0;

            foreach ($activeEmployees as $employee) {
                if (in_array($employee->id, $existingIds, true)) {
                    $skipped++;

                    continue;
                }

                LeaveQuota::create([
                    'employee_id' => $employee->id,
                    'tahun' => $tahun,
                    'jatah_cuti' => $jatahCuti,
                    'sisa_cuti' => $jatahCuti,
                ]);
                $created++;
            }

            return [$created, $skipped];
        });

        $message = $createdCount > 0
            ? "Berhasil menetapkan jatah cuti standar {$jatahCuti} hari untuk {$createdCount} karyawan aktif pada tahun {$tahun}"
                .($skippedCount > 0 ? " ({$skippedCount} karyawan sudah diatur sebelumnya)." : '.')
            : "Seluruh karyawan aktif pada tahun {$tahun} sudah memiliki jatah cuti.";

        return redirect()
            ->route('jatah-cuti.index', ['tahun' => $tahun])
            ->with('success', $message);
    }

    /**
     * Menetapkan atau memperbarui jatah cuti tahunan untuk satu karyawan aktif
     * dan menyinkronkan sisa cuti secara otomatis.
     */
    public function upsert(Request $request, string $employeeId): RedirectResponse
    {
        $tahunInput = $request->exists('tahun') ? $request->input('tahun') : (int) now()->year;

        $validator = Validator::make([
            'tahun' => $tahunInput,
            'jatah_cuti' => $request->input('jatah_cuti'),
        ], [
            'tahun' => [
                'required',
                $this->strictIntegerRule('Tahun', 2000, 2100, 'Tahun harus berupa bilangan bulat 4 digit antara 2000 hingga 2100.'),
            ],
            'jatah_cuti' => [
                'required',
                $this->strictIntegerRule('Jatah cuti', 1, 365, 'Jatah cuti harus berupa bilangan bulat positif (minimal 1 hari).'),
            ],
        ], [
            'tahun.required' => 'Tahun jatah cuti wajib diisi.',
            'jatah_cuti.required' => 'Jatah cuti wajib diisi.',
        ]);

        $fallbackYear = is_numeric($tahunInput) ? (int) $tahunInput : (int) now()->year;

        if ($validator->fails()) {
            return redirect()
                ->route('jatah-cuti.index', ['tahun' => $fallbackYear])
                ->withErrors($validator);
        }

        $tahun = (int) $tahunInput;
        $newJatah = (int) $request->input('jatah_cuti');

        $employee = DatabaseSchemaGuard::run(fn () => Employee::find($employeeId));

        if (! $employee) {
            return redirect()
                ->route('jatah-cuti.index', ['tahun' => $tahun])
                ->withErrors(['employee_id' => 'Data karyawan tidak ditemukan.']);
        }

        if (strtolower((string) $employee->status_kerja) !== 'aktif') {
            return redirect()
                ->route('jatah-cuti.index', ['tahun' => $tahun])
                ->withErrors(['employee_id' => "Karyawan {$employee->nama} berstatus nonaktif sehingga tidak dapat diatur jatah cutinya."]);
        }

        $existingQuota = DatabaseSchemaGuard::run(
            fn () => LeaveQuota::where('employee_id', $employee->id)->where('tahun', $tahun)->first()
        );

        if ($existingQuota) {
            $cutiTerpakai = max(0, (int) $existingQuota->jatah_cuti - (int) $existingQuota->sisa_cuti);

            if ($newJatah < $cutiTerpakai) {
                return redirect()
                    ->route('jatah-cuti.index', ['tahun' => $tahun])
                    ->withErrors([
                        'jatah_cuti' => "Jatah cuti baru ({$newJatah} hari) tidak boleh lebih kecil dari cuti yang sudah terpakai ({$cutiTerpakai} hari).",
                    ]);
            }

            $newSisa = $newJatah - $cutiTerpakai;

            DatabaseSchemaGuard::run(function () use ($existingQuota, $newJatah, $newSisa) {
                $existingQuota->update([
                    'jatah_cuti' => $newJatah,
                    'sisa_cuti' => $newSisa,
                ]);
            });
        } else {
            $newSisa = $newJatah;

            DatabaseSchemaGuard::run(function () use ($employee, $tahun, $newJatah, $newSisa) {
                LeaveQuota::create([
                    'employee_id' => $employee->id,
                    'tahun' => $tahun,
                    'jatah_cuti' => $newJatah,
                    'sisa_cuti' => $newSisa,
                ]);
            });
        }

        return redirect()
            ->route('jatah-cuti.index', ['tahun' => $tahun])
            ->with('success', "Jatah cuti {$employee->nama} tahun {$tahun} berhasil disimpan ({$newJatah} hari, sisa cuti {$newSisa} hari).");
    }
}
