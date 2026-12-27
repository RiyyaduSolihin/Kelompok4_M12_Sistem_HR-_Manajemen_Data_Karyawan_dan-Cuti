<?php

use App\Http\Controllers\Api\AuthController;
use App\Models\Employee;
use App\Models\LeaveQuota;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeLeaveTestEmployee(array $overrides = []): Employee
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

function makeLeaveAuthHeaders(string $role = 'Employee', ?Employee $employee = null): array
{
    $emp = $employee ?? makeLeaveTestEmployee();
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

it('menolak akses pengajuan cuti tanpa autentikasi (401)', function () {
    $this->getJson('/api/leave-requests')->assertStatus(401);
    $this->postJson('/api/leave-requests', [])->assertStatus(401);
});

it('mengirim pengajuan cuti valid dengan status pending dan menghitung jumlah_hari otomatis', function () {
    $employee = makeLeaveTestEmployee(['status_kerja' => 'aktif']);
    LeaveQuota::create([
        'employee_id' => $employee->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 12,
    ]);

    $headers = makeLeaveAuthHeaders('Employee', $employee);

    $response = $this->withHeaders($headers)->postJson('/api/leave-requests', [
        'tanggal_mulai' => '2026-06-10',
        'tanggal_selesai' => '2026-06-12',
        'alasan_cuti' => 'Acara keluarga di luar kota.',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.employee_id', $employee->id)
        ->assertJsonPath('data.tanggal_mulai', '2026-06-10')
        ->assertJsonPath('data.tanggal_selesai', '2026-06-12')
        ->assertJsonPath('data.jumlah_hari', 3)
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.alasan_penolakan', null)
        ->assertJsonPath('quota_summary.sisa_cuti', 12)
        ->assertJsonPath('quota_summary.hari_pending', 3)
        ->assertJsonPath('quota_summary.sisa_dapat_diajukan', 9);

    $this->assertDatabaseHas('leave_requests', [
        'employee_id' => $employee->id,
        'jumlah_hari' => 3,
        'status' => 'pending',
    ]);
});

it('menolak pengajuan cuti jika jatah cuti tahun tersebut belum diatur (422)', function () {
    $employee = makeLeaveTestEmployee(['status_kerja' => 'aktif']);
    $headers = makeLeaveAuthHeaders('Employee', $employee);

    $this->withHeaders($headers)
        ->postJson('/api/leave-requests', [
            'tanggal_mulai' => '2026-06-10',
            'tanggal_selesai' => '2026-06-11',
            'alasan_cuti' => 'Keperluan pribadi.',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('sisa_cuti');
});

it('menolak pengajuan cuti jika jumlah hari melebihi sisa_cuti tersedia (422)', function () {
    $employee = makeLeaveTestEmployee(['status_kerja' => 'aktif']);
    LeaveQuota::create([
        'employee_id' => $employee->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 2,
    ]);

    $headers = makeLeaveAuthHeaders('Employee', $employee);

    $this->withHeaders($headers)
        ->postJson('/api/leave-requests', [
            'tanggal_mulai' => '2026-06-10',
            'tanggal_selesai' => '2026-06-12', // 3 hari > sisa 2 hari
            'alasan_cuti' => 'Liburan keluarga.',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('sisa_cuti');
});

it('menolak pengajuan cuti jika gabungan dengan pengajuan pending melebihi sisa_cuti (422)', function () {
    $employee = makeLeaveTestEmployee(['status_kerja' => 'aktif']);
    LeaveQuota::create([
        'employee_id' => $employee->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 5,
    ]);

    LeaveRequest::create([
        'employee_id' => $employee->id,
        'tanggal_mulai' => '2026-06-01',
        'tanggal_selesai' => '2026-06-04', // 4 hari pending
        'jumlah_hari' => 4,
        'alasan_cuti' => 'Cuti pertama',
        'status' => 'pending',
    ]);

    $headers = makeLeaveAuthHeaders('Employee', $employee);

    // Ajukan 2 hari lagi di tanggal berbeda -> total 6 hari > sisa 5 hari
    $this->withHeaders($headers)
        ->postJson('/api/leave-requests', [
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-07-02',
            'alasan_cuti' => 'Cuti kedua',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('sisa_cuti');
});

it('menolak pengajuan cuti yang tanggalnya bertabrakan dengan pengajuan pending atau disetujui', function (string $start, string $end, string $existingStatus) {
    $employee = makeLeaveTestEmployee(['status_kerja' => 'aktif']);
    LeaveQuota::create([
        'employee_id' => $employee->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 12,
    ]);

    LeaveRequest::create([
        'employee_id' => $employee->id,
        'tanggal_mulai' => '2026-06-10',
        'tanggal_selesai' => '2026-06-12',
        'jumlah_hari' => 3,
        'alasan_cuti' => 'Cuti eksisting',
        'status' => $existingStatus,
    ]);

    $headers = makeLeaveAuthHeaders('Employee', $employee);

    $this->withHeaders($headers)
        ->postJson('/api/leave-requests', [
            'tanggal_mulai' => $start,
            'tanggal_selesai' => $end,
            'alasan_cuti' => 'Pengajuan bertabrakan',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('tanggal_mulai');
})->with([
    'tanggal sama persis (pending)' => ['2026-06-10', '2026-06-12', 'pending'],
    'tabrakan di akhir rentang (pending)' => ['2026-06-08', '2026-06-10', 'pending'],
    'tabrakan di awal rentang (disetujui)' => ['2026-06-12', '2026-06-14', 'disetujui'],
    'di dalam rentang eksisting (disetujui)' => ['2026-06-11', '2026-06-11', 'disetujui'],
    'melingkupi rentang eksisting (pending)' => ['2026-06-09', '2026-06-13', 'pending'],
]);

it('mengizinkan pengajuan ulang pada tanggal yang sebelumnya berstatus ditolak', function () {
    $employee = makeLeaveTestEmployee(['status_kerja' => 'aktif']);
    LeaveQuota::create([
        'employee_id' => $employee->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 12,
    ]);

    LeaveRequest::create([
        'employee_id' => $employee->id,
        'tanggal_mulai' => '2026-06-10',
        'tanggal_selesai' => '2026-06-12',
        'jumlah_hari' => 3,
        'alasan_cuti' => 'Cuti sebelumnya ditolak',
        'status' => 'ditolak',
        'alasan_penolakan' => 'Jadwal proyek padat',
    ]);

    $headers = makeLeaveAuthHeaders('Employee', $employee);

    $this->withHeaders($headers)
        ->postJson('/api/leave-requests', [
            'tanggal_mulai' => '2026-06-10',
            'tanggal_selesai' => '2026-06-12',
            'alasan_cuti' => 'Pengajuan ulang setelah proyek selesai',
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.status', 'pending');
});

it('menolak tanggal selesai lebih awal dari tanggal mulai dan rentang lintas tahun (422)', function () {
    $employee = makeLeaveTestEmployee(['status_kerja' => 'aktif']);
    LeaveQuota::create([
        'employee_id' => $employee->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 12,
    ]);

    $headers = makeLeaveAuthHeaders('Employee', $employee);

    $this->withHeaders($headers)
        ->postJson('/api/leave-requests', [
            'tanggal_mulai' => '2026-06-15',
            'tanggal_selesai' => '2026-06-10',
            'alasan_cuti' => 'Tanggal terbalik',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('tanggal_selesai');

    $this->withHeaders($headers)
        ->postJson('/api/leave-requests', [
            'tanggal_mulai' => '2026-12-30',
            'tanggal_selesai' => '2027-01-02',
            'alasan_cuti' => 'Cuti lintas tahun',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('tanggal_selesai');
});

it('menerapkan RBAC: Employee hanya bisa mengajukan/melihat/membatalkan cutinya sendiri dan HR bisa melihat semua', function () {
    $empA = makeLeaveTestEmployee(['status_kerja' => 'aktif']);
    $empB = makeLeaveTestEmployee(['status_kerja' => 'aktif']);

    LeaveQuota::create(['employee_id' => $empA->id, 'tahun' => 2026, 'jatah_cuti' => 12, 'sisa_cuti' => 12]);
    LeaveQuota::create(['employee_id' => $empB->id, 'tahun' => 2026, 'jatah_cuti' => 12, 'sisa_cuti' => 12]);

    $reqA = LeaveRequest::create([
        'employee_id' => $empA->id,
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-02',
        'jumlah_hari' => 2,
        'alasan_cuti' => 'Cuti A',
        'status' => 'pending',
    ]);

    $reqB = LeaveRequest::create([
        'employee_id' => $empB->id,
        'tanggal_mulai' => '2026-08-05',
        'tanggal_selesai' => '2026-08-06',
        'jumlah_hari' => 2,
        'alasan_cuti' => 'Cuti B',
        'status' => 'disetujui',
    ]);

    $headersA = makeLeaveAuthHeaders('Employee', $empA);
    $headersHR = makeLeaveAuthHeaders('Admin HR');

    // Employee A mencoba mengajukan atas nama Employee B -> 403
    $this->withHeaders($headersA)
        ->postJson('/api/leave-requests', [
            'employee_id' => $empB->id,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2026-09-02',
            'alasan_cuti' => 'Cuti ilegal',
        ])
        ->assertStatus(403);

    // Employee A melihat daftar (via alias /api/pengajuan-cuti) -> hanya 1 (miliknya)
    $this->withHeaders($headersA)
        ->getJson('/api/pengajuan-cuti')
        ->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $reqA->id);

    // Employee A mencoba melihat detail milik B -> 403
    $this->withHeaders($headersA)
        ->getJson("/api/leave-requests/{$reqB->id}")
        ->assertStatus(403);

    // HR melihat semua -> 2 data
    $this->withHeaders($headersHR)
        ->getJson('/api/leave-requests')
        ->assertStatus(200)
        ->assertJsonCount(2, 'data');

    // Employee A membatalkan pengajuan miliknya yang masih pending -> 200
    $this->withHeaders($headersA)
        ->deleteJson("/api/leave-requests/{$reqA->id}")
        ->assertStatus(200);

    // HR mencoba membatalkan pengajuan yang sudah disetujui -> ditolak 422
    $this->withHeaders($headersHR)
        ->deleteJson("/api/leave-requests/{$reqB->id}")
        ->assertStatus(422);
});
