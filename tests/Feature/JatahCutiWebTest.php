<?php

use App\Models\Employee;
use App\Models\LeaveQuota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function actAsHrUser(): User
{
    $hrEmp = Employee::create([
        'nik' => 'EMP-9001',
        'nama' => 'Admin HR Uji',
        'jabatan' => 'HR Manager',
        'divisi' => 'SDM',
        'status_kerja' => 'aktif',
        'tanggal_aktif' => now()->toDateString(),
    ]);

    return User::create([
        'name' => 'Admin HR Uji',
        'email' => fake()->unique()->safeEmail(),
        'password' => bcrypt('password123'),
        'role' => 'Admin HR',
        'employee_id' => $hrEmp->id,
    ]);
}

function makeWebEmployee(array $overrides = []): Employee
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

beforeEach(function () {
    $this->actingAs(actAsHrUser());
});

it('menampilkan data karyawan aktif dari database dan menyembunyikan karyawan nonaktif di halaman jatah cuti', function () {
    $aktifSudahDiatur = makeWebEmployee(['nik' => 'EMP-1001', 'nama' => 'Rani Kusumawati', 'status_kerja' => 'aktif']);
    $aktifBelumDiatur = makeWebEmployee(['nik' => 'EMP-1002', 'nama' => 'Andi Pratama', 'status_kerja' => 'aktif']);
    makeWebEmployee(['nik' => 'EMP-1008', 'nama' => 'Ahmad Fauzi', 'status_kerja' => 'nonaktif']);

    LeaveQuota::create([
        'employee_id' => $aktifSudahDiatur->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 10,
    ]);

    $response = $this->get(route('jatah-cuti.index', ['tahun' => 2026]));

    $response->assertOk()
        ->assertSee('Rani Kusumawati')
        ->assertSee('12 hari')
        ->assertSee('10 hari')
        ->assertSee('Andi Pratama')
        ->assertSee('Belum diatur')
        ->assertDontSee('Ahmad Fauzi');
});

it('menerapkan standar 12 hari secara massal ke seluruh karyawan aktif yang belum diatur melalui form web', function () {
    $emp1 = makeWebEmployee(['nik' => 'EMP-1001', 'status_kerja' => 'aktif']);
    $emp2 = makeWebEmployee(['nik' => 'EMP-1002', 'status_kerja' => 'aktif']);
    $nonaktif = makeWebEmployee(['nik' => 'EMP-1008', 'status_kerja' => 'nonaktif']);

    LeaveQuota::create([
        'employee_id' => $emp1->id,
        'tahun' => 2026,
        'jatah_cuti' => 15,
        'sisa_cuti' => 15,
    ]);

    $response = $this->post(route('jatah-cuti.initialize'), [
        'tahun' => 2026,
    ]);

    $response->assertRedirect(route('jatah-cuti.index', ['tahun' => 2026]))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('leave_quotas', [
        'employee_id' => $emp1->id,
        'tahun' => 2026,
        'jatah_cuti' => 15,
        'sisa_cuti' => 15,
    ]);

    $this->assertDatabaseHas('leave_quotas', [
        'employee_id' => $emp2->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 12,
    ]);

    $this->assertDatabaseMissing('leave_quotas', [
        'employee_id' => $nonaktif->id,
        'tahun' => 2026,
    ]);
});

it('menyimpan dan menyinkronkan sisa cuti saat HR mengatur jatah cuti per karyawan lewat modal', function () {
    $emp = makeWebEmployee(['nik' => 'EMP-1003', 'nama' => 'Sinta Maharani', 'status_kerja' => 'aktif']);

    // 1. Pertama kali atur jatah cuti (belum ada -> dibuat baru)
    $this->put(route('jatah-cuti.upsert', $emp->id), [
        'tahun' => 2026,
        'jatah_cuti' => 12,
    ])->assertRedirect(route('jatah-cuti.index', ['tahun' => 2026]))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('leave_quotas', [
        'employee_id' => $emp->id,
        'tahun' => 2026,
        'jatah_cuti' => 12,
        'sisa_cuti' => 12,
    ]);

    // Simulasikan 3 hari cuti sudah terpakai (sisa = 9)
    LeaveQuota::where('employee_id', $emp->id)->where('tahun', 2026)->update(['sisa_cuti' => 9]);

    // 2. Ubah jatah menjadi 15 hari -> sisa otomatis tersinkron menjadi 15 - 3 = 12 hari
    $this->put(route('jatah-cuti.upsert', $emp->id), [
        'tahun' => 2026,
        'jatah_cuti' => 15,
    ])->assertRedirect(route('jatah-cuti.index', ['tahun' => 2026]))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('leave_quotas', [
        'employee_id' => $emp->id,
        'tahun' => 2026,
        'jatah_cuti' => 15,
        'sisa_cuti' => 12,
    ]);

    // 3. Tolak jika jatah lebih kecil dari cuti yang sudah terpakai (< 3)
    $this->put(route('jatah-cuti.upsert', $emp->id), [
        'tahun' => 2026,
        'jatah_cuti' => 2,
    ])->assertSessionHasErrors('jatah_cuti');
});

it('menolak input jatah cuti bukan bilangan bulat positif pada form web', function (mixed $invalidValue) {
    $emp = makeWebEmployee(['status_kerja' => 'aktif']);

    $this->put(route('jatah-cuti.upsert', $emp->id), [
        'tahun' => 2026,
        'jatah_cuti' => $invalidValue,
    ])->assertSessionHasErrors('jatah_cuti');
})->with([
    'nol' => [0],
    'negatif' => [-3],
    'desimal' => ['12.5'],
    'teks' => ['abc'],
]);
