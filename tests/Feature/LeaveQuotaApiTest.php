<?php

use App\Http\Controllers\Api\AuthController;
use App\Models\Employee;
use App\Models\LeaveQuota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createTestEmployee(array $overrides = []): Employee
{
    return Employee::create(array_merge([
        'nik' => 'EMP-'.fake()->unique()->numerify('####'),
        'nama' => fake()->name(),
        'jabatan' => 'Staff Operasional',
        'divisi' => 'Operasional',
        'status_kerja' => 'aktif',
        'tanggal_aktif' => now()->toDateString(),
    ], $overrides));
}

function createAuthHeaders(string $role = 'Admin HR', ?Employee $employee = null): array
{
    $emp = $employee ?? createTestEmployee();
    $user = User::create([
        'name' => $emp->nama,
        'email' => fake()->unique()->safeEmail(),
        'password' => bcrypt('password123'),
        'role' => $role,
        'employee_id' => $emp->id,
    ]);

    $token = AuthController::generateToken($user);

    return [
        'Authorization' => 'Bearer '.$token,
        'Accept' => 'application/json',
    ];
}

it('menolak akses tanpa autentikasi (401)', function () {
    $this->getJson('/api/leave-quotas')->assertStatus(401);
    $this->postJson('/api/leave-quotas', [])->assertStatus(401);
});

it('menolak role Employee mengatur jatah cuti tahunan (403)', function () {
    $employee = createTestEmployee();
    $headers = createAuthHeaders('Employee', $employee);

    $this->withHeaders($headers)
        ->postJson('/api/leave-quotas', [
            'employee_id' => $employee->id,
            'tahun' => 2026,
            'jatah_cuti' => 12,
        ])
        ->assertStatus(403);

    $this->withHeaders($headers)
        ->postJson('/api/leave-quotas/initialize', [
            'tahun' => 2026,
        ])
        ->assertStatus(403);
});

it('menetapkan jatah cuti standar 12 hari/tahun dan menyinkronkan sisa cuti saat jatah_cuti tidak dikirim', function () {
    $hrHeaders = createAuthHeaders('Admin HR');
    $employee = createTestEmployee(['status_kerja' => 'aktif']);

    $response = $this->withHeaders($hrHeaders)->postJson('/api/leave-quotas', [
        'employee_id' => $employee->id,
        'tahun' => 2026,
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.employee_id', $employee->id)
        ->assertJsonPath('data.tahun', 2026)
        ->assertJsonPath('data.jatah_cuti', 12)
        ->assertJsonPath('data.sisa_cuti', 12)
        ->assertJsonPath('data.cuti_terpakai', 0);

    $this->assertDatabaseHas('leave_quotas', [
        'employee_id' => $employee->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 12,
    ]);
});

it('menolak jatah cuti yang bukan bilangan bulat positif (0, negatif, desimal, teks, boolean)', function (mixed $invalidQuota) {
    $hrHeaders = createAuthHeaders('Admin HR');
    $employee = createTestEmployee(['status_kerja' => 'aktif']);

    $response = $this->withHeaders($hrHeaders)->postJson('/api/leave-quotas', [
        'employee_id' => $employee->id,
        'tahun' => 2026,
        'jatah_cuti' => $invalidQuota,
    ]);

    $response->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonValidationErrors('jatah_cuti');
})->with([
    'nol' => [0],
    'negatif' => [-5],
    'desimal float' => [12.5],
    'desimal string' => ['12.5'],
    'teks non-angka' => ['dua belas'],
    'boolean true' => [true],
    'string kosong' => [''],
]);

it('menolak duplikasi jatah cuti pada karyawan dan tahun yang sama', function () {
    $hrHeaders = createAuthHeaders('Admin HR');
    $employee = createTestEmployee(['status_kerja' => 'aktif']);

    LeaveQuota::create([
        'employee_id' => $employee->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 12,
    ]);

    $this->withHeaders($hrHeaders)
        ->postJson('/api/leave-quotas', [
            'employee_id' => $employee->id,
            'tahun' => 2026,
            'jatah_cuti' => 14,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('tahun');
});

it('menolak penetapan jatah cuti baru untuk karyawan berstatus nonaktif', function () {
    $hrHeaders = createAuthHeaders('Admin HR');
    $inactiveEmployee = createTestEmployee(['status_kerja' => 'nonaktif']);

    $this->withHeaders($hrHeaders)
        ->postJson('/api/leave-quotas', [
            'employee_id' => $inactiveEmployee->id,
            'tahun' => 2026,
            'jatah_cuti' => 12,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('employee_id');
});

it('memperbarui jatah cuti dan menyinkronkan sisa cuti secara otomatis sesuai cuti terpakai', function () {
    $hrHeaders = createAuthHeaders('Admin HR');
    $employee = createTestEmployee(['status_kerja' => 'aktif']);

    // Awalnya jatah 12 hari, sudah terpakai 3 hari (sisa 9 hari)
    $quota = LeaveQuota::create([
        'employee_id' => $employee->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 9,
    ]);

    // HR mengubah jatah menjadi 15 hari -> sisa harus tersinkron menjadi 15 - 3 = 12 hari
    $response = $this->withHeaders($hrHeaders)->putJson("/api/leave-quotas/{$quota->id}", [
        'jatah_cuti' => 15,
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.jatah_cuti', 15)
        ->assertJsonPath('data.sisa_cuti', 12)
        ->assertJsonPath('data.cuti_terpakai', 3);

    // HR mencoba menurunkan jatah menjadi 2 hari (< 3 hari yang sudah terpakai) -> ditolak 422
    $this->withHeaders($hrHeaders)
        ->putJson("/api/leave-quotas/{$quota->id}", [
            'jatah_cuti' => 2,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('jatah_cuti');
});

it('menginisialisasi jatah cuti standar 12 hari secara massal untuk karyawan aktif saja', function () {
    $hrEmployee = createTestEmployee(['status_kerja' => 'aktif']);
    $hrHeaders = createAuthHeaders('Admin HR', $hrEmployee);

    $active2 = createTestEmployee(['status_kerja' => 'aktif']);
    $inactive = createTestEmployee(['status_kerja' => 'nonaktif']);

    // Sudah punya kuota 2026 -> harus dilewati saat inisialisasi
    LeaveQuota::create([
        'employee_id' => $hrEmployee->id,
        'tahun' => 2026,
        'jatah_cuti' => 14,
        'sisa_cuti' => 14,
    ]);

    $response = $this->withHeaders($hrHeaders)->postJson('/api/leave-quotas/initialize', [
        'tahun' => 2026,
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.tahun', 2026)
        ->assertJsonPath('data.jatah_cuti_standar', 12)
        ->assertJsonPath('data.created_count', 1)
        ->assertJsonPath('data.skipped_count', 1);

    $this->assertDatabaseHas('leave_quotas', [
        'employee_id' => $active2->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 12,
    ]);

    $this->assertDatabaseMissing('leave_quotas', [
        'employee_id' => $inactive->id,
        'tahun' => 2026,
    ]);
});

it('mengizinkan Employee melihat jatah cutinya sendiri tetapi menolak akses ke karyawan lain', function () {
    $empA = createTestEmployee(['status_kerja' => 'aktif']);
    $empB = createTestEmployee(['status_kerja' => 'aktif']);

    $quotaA = LeaveQuota::create(['employee_id' => $empA->id, 'tahun' => 2026, 'jatah_cuti' => 12, 'sisa_cuti' => 10]);
    $quotaB = LeaveQuota::create(['employee_id' => $empB->id, 'tahun' => 2026, 'jatah_cuti' => 12, 'sisa_cuti' => 12]);

    $headersA = createAuthHeaders('Employee', $empA);

    // Melihat daftar sendiri (via alias /api/jatah-cuti)
    $this->withHeaders($headersA)
        ->getJson('/api/jatah-cuti')
        ->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $quotaA->id);

    // Melihat detail sendiri
    $this->withHeaders($headersA)
        ->getJson("/api/leave-quotas/{$quotaA->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.sisa_cuti', 10);

    // Mencoba melihat detail milik empB -> ditolak 403
    $this->withHeaders($headersA)
        ->getJson("/api/leave-quotas/{$quotaB->id}")
        ->assertStatus(403);

    // Mencoba melihat via /api/employees/{id}/leave-quotas milik empB -> ditolak 403
    $this->withHeaders($headersA)
        ->getJson("/api/employees/{$empB->id}/leave-quotas")
        ->assertStatus(403);
});
