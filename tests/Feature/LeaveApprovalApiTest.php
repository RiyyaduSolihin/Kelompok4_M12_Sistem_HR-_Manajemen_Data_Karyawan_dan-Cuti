<?php

use App\Http\Controllers\Api\AuthController;
use App\Models\Employee;
use App\Models\LeaveQuota;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createApprovalEmployee(array $overrides = []): Employee
{
    return Employee::create(array_merge([
        'nik' => 'EMP-'.fake()->unique()->numerify('####'),
        'nama' => fake()->name(),
        'jabatan' => 'Software Engineer',
        'divisi' => 'Teknologi Informasi',
        'status_kerja' => 'aktif',
        'tanggal_aktif' => now()->toDateString(),
    ], $overrides));
}

function createApprovalHeaders(string $role = 'Admin HR', ?Employee $employee = null): array
{
    $emp = $employee ?? createApprovalEmployee();
    $user = User::create([
        'name' => $emp->nama,
        'email' => fake()->unique()->safeEmail(),
        'password' => bcrypt('password123'),
        'role' => $role,
        'employee_id' => $emp->id,
    ]);

    return [
        'Authorization' => 'Bearer '.AuthController::generateToken($user),
        'Accept' => 'application/json',
    ];
}

it('menolak akses approve, reject, dan /api/leaves/approved tanpa autentikasi (401) atau oleh Employee biasa (403)', function () {
    $emp = createApprovalEmployee();
    $leave = LeaveRequest::create([
        'employee_id' => $emp->id,
        'tanggal_mulai' => '2026-06-10',
        'tanggal_selesai' => '2026-06-12',
        'jumlah_hari' => 3,
        'alasan_cuti' => 'Acara keluarga',
        'status' => 'pending',
    ]);

    // Tanpa token -> 401
    $this->patchJson("/api/leave-requests/{$leave->id}/approve")->assertStatus(401);
    $this->patchJson("/api/leave-requests/{$leave->id}/reject", ['alasan_penolakan' => 'Sibuk'])->assertStatus(401);
    $this->getJson('/api/leaves/approved')->assertStatus(401);

    // Role Employee -> 403
    $empHeaders = createApprovalHeaders('Employee', $emp);
    $this->withHeaders($empHeaders)->patchJson("/api/leave-requests/{$leave->id}/approve")->assertStatus(403);
    $this->withHeaders($empHeaders)->patchJson("/api/leave-requests/{$leave->id}/reject", ['alasan_penolakan' => 'Sibuk'])->assertStatus(403);
    $this->withHeaders($empHeaders)->getJson('/api/leaves/approved')->assertStatus(403);
});

it('menyetujui pengajuan cuti pending dan otomatis memotong sisa_cuti pada tabel leave_quotas', function () {
    $hrHeaders = createApprovalHeaders('Admin HR');
    $emp = createApprovalEmployee(['nik' => 'EMP-1004', 'nama' => 'Budi Santoso']);

    $quota = LeaveQuota::create([
        'employee_id' => $emp->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 12,
    ]);

    $leave = LeaveRequest::create([
        'employee_id' => $emp->id,
        'tanggal_mulai' => '2026-06-10',
        'tanggal_selesai' => '2026-06-12',
        'jumlah_hari' => 3,
        'alasan_cuti' => 'Acara keluarga di Bandung',
        'status' => 'pending',
    ]);

    $response = $this->withHeaders($hrHeaders)
        ->patchJson("/api/leave-requests/{$leave->id}/approve");

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', 'disetujui')
        ->assertJsonPath('data.alasan_penolakan', null)
        ->assertJsonPath('leave_quota.sisa_cuti_sebelum', 12)
        ->assertJsonPath('leave_quota.sisa_cuti', 9)
        ->assertJsonPath('leave_quota.cuti_terpakai', 3);

    expect($leave->fresh()->status)->toBe('disetujui')
        ->and($quota->fresh()->sisa_cuti)->toBe(9);

    // Persetujuan ulang atau penolakan pada pengajuan yang sudah disetujui ditolak (422) & tidak memotong sisa_cuti dua kali
    $this->withHeaders($hrHeaders)
        ->patchJson("/api/leave-requests/{$leave->id}/approve")
        ->assertStatus(422)
        ->assertJsonValidationErrors('status');

    $this->withHeaders($hrHeaders)
        ->patchJson("/api/leave-requests/{$leave->id}/reject", ['alasan_penolakan' => 'Batal'])
        ->assertStatus(422);

    expect($quota->fresh()->sisa_cuti)->toBe(9);
});

it('menolak persetujuan cuti jika sisa_cuti tidak lagi mencukupi (422) tanpa memotong kuota', function () {
    $hrHeaders = createApprovalHeaders('Admin HR');
    $emp = createApprovalEmployee();

    $quota = LeaveQuota::create([
        'employee_id' => $emp->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 2,
    ]);

    $leave = LeaveRequest::create([
        'employee_id' => $emp->id,
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-07-04',
        'jumlah_hari' => 4,
        'alasan_cuti' => 'Perjalanan keluarga',
        'status' => 'pending',
    ]);

    $this->withHeaders($hrHeaders)
        ->patchJson("/api/leave-requests/{$leave->id}/approve")
        ->assertStatus(422)
        ->assertJsonValidationErrors('sisa_cuti');

    expect($leave->fresh()->status)->toBe('pending')
        ->and($quota->fresh()->sisa_cuti)->toBe(2);
});

it('menolak pengajuan cuti dengan wajib mencatat alasan_penolakan dan tidak mengurangi sisa_cuti', function () {
    $hrHeaders = createApprovalHeaders('Admin HR');
    $emp = createApprovalEmployee();

    $quota = LeaveQuota::create([
        'employee_id' => $emp->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 10,
    ]);

    $leave = LeaveRequest::create([
        'employee_id' => $emp->id,
        'tanggal_mulai' => '2026-09-02',
        'tanggal_selesai' => '2026-09-04',
        'jumlah_hari' => 3,
        'alasan_cuti' => 'Liburan keluarga',
        'status' => 'pending',
    ]);

    // Tanpa alasan_penolakan -> ditolak 422
    $this->withHeaders($hrHeaders)
        ->patchJson("/api/leave-requests/{$leave->id}/reject", [
            'alasan_penolakan' => '   ',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('alasan_penolakan');

    // Dengan alasan_penolakan valid (lewat alias /api/pengajuan-cuti/{id}/tolak) -> 200
    $reason = 'Jadwal rilis proyek kuartal 3 sedang berlangsung, mohon ajukan bulan berikutnya.';
    $response = $this->withHeaders($hrHeaders)
        ->patchJson("/api/pengajuan-cuti/{$leave->id}/tolak", [
            'alasan_penolakan' => $reason,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', 'ditolak')
        ->assertJsonPath('data.alasan_penolakan', $reason)
        ->assertJsonPath('leave_quota.sisa_cuti', 10);

    expect($leave->fresh()->status)->toBe('ditolak')
        ->and($leave->fresh()->alasan_penolakan)->toBe($reason)
        ->and($quota->fresh()->sisa_cuti)->toBe(10);

    // Pengajuan yang sudah ditolak tidak bisa disetujui/ditolak ulang
    $this->withHeaders($hrHeaders)
        ->patchJson("/api/leave-requests/{$leave->id}/approve")
        ->assertStatus(422);
});

it('menyediakan kontrak GET /api/leaves/approved khusus cuti disetujui beserta filter tanggal untuk Modul M13', function () {
    $hrHeaders = createApprovalHeaders('Admin HR');
    $budi = createApprovalEmployee(['nik' => 'EMP-1004', 'nama' => 'Budi Santoso']);
    $andi = createApprovalEmployee(['nik' => 'EMP-1002', 'nama' => 'Andi Pratama']);

    // 1. Disetujui (Budi: 10–12 Juni 2026) -> HARUS muncul
    LeaveRequest::create([
        'employee_id' => $budi->id,
        'tanggal_mulai' => '2026-06-10',
        'tanggal_selesai' => '2026-06-12',
        'jumlah_hari' => 3,
        'alasan_cuti' => 'Acara keluarga',
        'status' => 'disetujui',
    ]);

    // 2. Disetujui (Andi: 20–21 Juli 2026) -> HARUS muncul pada query tanpa filter tanggal
    LeaveRequest::create([
        'employee_id' => $andi->id,
        'tanggal_mulai' => '2026-07-20',
        'tanggal_selesai' => '2026-07-21',
        'jumlah_hari' => 2,
        'alasan_cuti' => 'Keperluan pribadi',
        'status' => 'disetujui',
    ]);

    // 3. Pending & Ditolak -> TIDAK BOLEH muncul di kontrak M13
    LeaveRequest::create([
        'employee_id' => $budi->id,
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-02',
        'jumlah_hari' => 2,
        'alasan_cuti' => 'Masih pending',
        'status' => 'pending',
    ]);
    LeaveRequest::create([
        'employee_id' => $andi->id,
        'tanggal_mulai' => '2026-09-01',
        'tanggal_selesai' => '2026-09-03',
        'jumlah_hari' => 3,
        'alasan_cuti' => 'Sudah ditolak',
        'status' => 'ditolak',
        'alasan_penolakan' => 'Jadwal padat',
    ]);

    // Query semua cuti disetujui -> 2 data dengan format kontrak Bab 3.5 lengkap
    $allResponse = $this->withHeaders($hrHeaders)->getJson('/api/leaves/approved');
    $allResponse->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.employee_id', $budi->id)
        ->assertJsonPath('data.0.nik', 'EMP-1004')
        ->assertJsonPath('data.0.nama', 'Budi Santoso')
        ->assertJsonPath('data.0.tanggal_mulai', '2026-06-10')
        ->assertJsonPath('data.0.tanggal_selesai', '2026-06-12')
        ->assertJsonPath('data.0.jumlah_hari', 3)
        ->assertJsonPath('data.0.status', 'disetujui');

    // Filter tanggal tunggal ?tanggal=2026-06-11 (presensi harian M13) -> hanya Budi
    $byDateResponse = $this->withHeaders($hrHeaders)->getJson('/api/leaves/approved?tanggal=2026-06-11');
    $byDateResponse->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nik', 'EMP-1004');

    // Filter employee_id -> hanya Andi (via alias /api/pengajuan-cuti/disetujui)
    $this->withHeaders($hrHeaders)
        ->getJson("/api/pengajuan-cuti/disetujui?employee_id={$andi->id}")
        ->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nik', 'EMP-1002');
});
