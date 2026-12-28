<?php

use App\Models\Employee;
use App\Models\LeaveQuota;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createPortalEmployee(string $nik, string $nama, ?string $email = null, string $role = 'Employee', string $status = 'aktif'): array
{
    $employee = Employee::create([
        'nik' => $nik,
        'nama' => $nama,
        'jabatan' => $role === 'Admin HR' ? 'HR Manager' : 'Software Engineer',
        'divisi' => $role === 'Admin HR' ? 'SDM' : 'Teknologi Informasi',
        'status_kerja' => $status,
        'tanggal_aktif' => now()->toDateString(),
    ]);

    $user = null;
    if ($email !== null) {
        $user = User::create([
            'name' => $nama,
            'email' => $email,
            'password' => bcrypt('password123'),
            'role' => $role,
            'employee_id' => $employee->id,
        ]);
    }

    return [$employee, $user];
}

it('menampilkan halaman login karyawan dan mengarahkan tamu dari /portal/cuti ke /login/karyawan', function () {
    $this->get(route('employee.login'))
        ->assertOk()
        ->assertSee('LOGIN KARYAWAN')
        ->assertSee('name="identifier"', false);

    $this->get(route('portal.leave-requests.index'))
        ->assertRedirect(route('employee.login'));
});

it('mengizinkan karyawan login memakai Email atau NIK dan memisahkan data masing-masing karyawan', function () {
    [$andi, $andiUser] = createPortalEmployee('EMP-1002', 'Andi Pratama', 'andi@araya.com');
    [$budi, $budiUser] = createPortalEmployee('EMP-1004', 'Budi Santoso', 'budi@araya.com');

    LeaveQuota::create(['employee_id' => $andi->id, 'tahun' => 2026, 'jatah_cuti' => 12, 'sisa_cuti' => 12]);
    LeaveQuota::create(['employee_id' => $budi->id, 'tahun' => 2026, 'jatah_cuti' => 12, 'sisa_cuti' => 9]);

    LeaveRequest::create([
        'employee_id' => $andi->id,
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-07-02',
        'jumlah_hari' => 2,
        'alasan_cuti' => 'Cuti khusus milik Andi',
        'status' => 'pending',
    ]);
    LeaveRequest::create([
        'employee_id' => $budi->id,
        'tanggal_mulai' => '2026-08-10',
        'tanggal_selesai' => '2026-08-12',
        'jumlah_hari' => 3,
        'alasan_cuti' => 'Cuti khusus milik Budi',
        'status' => 'disetujui',
    ]);

    // 1. Login sebagai Budi memakai Email
    $this->post(route('employee.login.authenticate'), [
        'identifier' => 'budi@araya.com',
        'password' => 'password123',
    ])->assertRedirect(route('portal.leave-requests.index'));

    $this->assertAuthenticatedAs($budiUser);

    $this->get(route('portal.leave-requests.index', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertSee('EMP-1004')
        ->assertSee('Cuti khusus milik Budi')
        ->assertDontSee('Cuti khusus milik Andi');

    // Logout Budi
    $this->post(route('employee.logout'))
        ->assertRedirect(route('employee.login'));

    // 2. Login sebagai Andi memakai NIK (case-insensitive)
    $this->post(route('employee.login.authenticate'), [
        'identifier' => 'emp-1002',
        'password' => 'password123',
    ])->assertRedirect(route('portal.leave-requests.index'));

    $this->assertAuthenticatedAs($andiUser);

    $this->get(route('portal.leave-requests.index', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('Andi Pratama')
        ->assertSee('EMP-1002')
        ->assertSee('Cuti khusus milik Andi')
        ->assertDontSee('Cuti khusus milik Budi');
});

it('mengaktifkan akun otomatis saat karyawan baru yang belum punya akun users login pertama kali memakai NIK', function () {
    [$baru] = createPortalEmployee('EMP-1099', 'Siti Aminah', null);

    $this->post(route('employee.login.authenticate'), [
        'identifier' => 'EMP-1099',
        'password' => 'EMP-1099',
    ])->assertRedirect(route('portal.leave-requests.index'));

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'employee_id' => $baru->id,
        'role' => 'Employee',
    ]);

    $this->get(route('portal.leave-requests.index'))
        ->assertOk()
        ->assertSee('Siti Aminah')
        ->assertSee('EMP-1099');
});

it('menolak login karyawan nonaktif dan memisahkan akun Admin HR dari login karyawan', function () {
    createPortalEmployee('EMP-1008', 'Ahmad Fauzi', 'ahmad@araya.com', 'Employee', 'nonaktif');
    createPortalEmployee('EMP-1001', 'Rani Kusumawati', 'hr@araya.com', 'Admin HR', 'aktif');

    $this->from(route('employee.login'))
        ->post(route('employee.login.authenticate'), [
            'identifier' => 'ahmad@araya.com',
            'password' => 'password123',
        ])
        ->assertRedirect(route('employee.login'))
        ->assertSessionHasErrors('identifier');

    $this->from(route('employee.login'))
        ->post(route('employee.login.authenticate'), [
            'identifier' => 'hr@araya.com',
            'password' => 'password123',
        ])
        ->assertRedirect(route('employee.login'))
        ->assertSessionHasErrors('identifier');

    $this->assertGuest();
});

it('memproses pengajuan cuti (status pending), validasi sisa_cuti, anti-tabrakan, dan pembatalan di portal karyawan', function () {
    [$budi, $budiUser] = createPortalEmployee('EMP-1004', 'Budi Santoso', 'budi@araya.com');
    LeaveQuota::create([
        'employee_id' => $budi->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 4,
    ]);

    $this->actingAs($budiUser);

    // 1. Ajukan 3 hari -> berhasil (status pending)
    $this->post(route('portal.leave-requests.store'), [
        'tanggal_mulai' => '2026-06-10',
        'tanggal_selesai' => '2026-06-12',
        'alasan_cuti' => 'Acara keluarga di Bandung',
    ])->assertRedirect(route('portal.leave-requests.index', ['tahun' => 2026]))
        ->assertSessionHas('success');

    $created = LeaveRequest::where('employee_id', $budi->id)->first();
    expect($created)->not->toBeNull()
        ->and($created->jumlah_hari)->toBe(3)
        ->and($created->status)->toBe('pending');

    // 2. Ajukan tanggal bertabrakan (12 Juni) -> ditolak
    $this->post(route('portal.leave-requests.store'), [
        'tanggal_mulai' => '2026-06-12',
        'tanggal_selesai' => '2026-06-12',
        'alasan_cuti' => 'Cuti bertabrakan',
    ])->assertSessionHasErrors('tanggal_mulai');

    // 3. Ajukan 2 hari di tanggal lain (total pending 3 + 2 = 5 > sisa 4) -> ditolak
    $this->post(route('portal.leave-requests.store'), [
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-07-02',
        'alasan_cuti' => 'Melebihi sisa efektif',
    ])->assertSessionHasErrors('sisa_cuti');

    // 4. Batalkan pengajuan pending -> berhasil
    $this->delete(route('portal.leave-requests.destroy', $created->id))
        ->assertRedirect(route('portal.leave-requests.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('leave_requests', ['id' => $created->id]);
});
