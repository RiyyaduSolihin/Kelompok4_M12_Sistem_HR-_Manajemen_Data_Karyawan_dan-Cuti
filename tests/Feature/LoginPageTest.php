<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeAccountForLoginTest(string $email, string $role, string $statusKerja = 'aktif'): User
{
    $employee = Employee::create([
        'nik' => 'EMP-'.fake()->unique()->numerify('####'),
        'nama' => $role === 'Admin HR' ? 'Rani Kusumawati' : 'Andi Pratama',
        'jabatan' => $role === 'Admin HR' ? 'HR Manager' : 'Software Engineer',
        'divisi' => $role === 'Admin HR' ? 'SDM' : 'Teknologi Informasi',
        'status_kerja' => $statusKerja,
        'tanggal_aktif' => now()->toDateString(),
    ]);

    return User::create([
        'name' => $employee->nama,
        'email' => $email,
        'password' => bcrypt('password123'),
        'role' => $role,
        'employee_id' => $employee->id,
    ]);
}

test('login hr page renders the form', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('LOGIN HR')
        ->assertSee('Login untuk Karyawan')
        ->assertSee('name="username"', false)
        ->assertSee('name="password"', false);
});

it('mengarahkan pengunjung yang belum login ke halaman login terlebih dahulu saat membuka halaman utama atau jatah cuti', function () {
    $this->get('/')->assertRedirect(route('login'));
    $this->get('/karyawan')->assertRedirect(route('login'));
    $this->get('/jatah-cuti')->assertRedirect(route('login'));
});

it('mengizinkan login menggunakan Email khusus HR dan membuka halaman HR', function () {
    $hrUser = makeAccountForLoginTest('hr@araya.com', 'Admin HR');

    $response = $this->post(route('login.authenticate'), [
        'username' => 'hr@araya.com',
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('employees.index'));
    $this->assertAuthenticatedAs($hrUser);

    $this->get(route('employees.index'))->assertOk();
    $this->get(route('jatah-cuti.index'))->assertOk();
});

it('menolak login menggunakan email karyawan biasa (non-HR)', function () {
    makeAccountForLoginTest('andi@araya.com', 'Employee');

    $response = $this->from(route('login'))->post(route('login.authenticate'), [
        'username' => 'andi@araya.com',
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

it('menolak akses halaman HR jika user yang terautentikasi bukan HR', function () {
    $employeeUser = makeAccountForLoginTest('budi@araya.com', 'Employee');

    $this->actingAs($employeeUser)
        ->get(route('employees.index'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

it('menolak login jika password salah atau format bukan email', function () {
    makeAccountForLoginTest('hr@araya.com', 'Admin HR');

    $this->from(route('login'))
        ->post(route('login.authenticate'), [
            'username' => 'hr@araya.com',
            'password' => 'salah-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');

    $this->from(route('login'))
        ->post(route('login.authenticate'), [
            'username' => 'bukan-email',
            'password' => 'password123',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

it('mengembalikan ke halaman login setelah logout dan mencabut akses halaman HR', function () {
    $hrUser = makeAccountForLoginTest('hr@araya.com', 'Admin HR');

    $this->actingAs($hrUser)
        ->post(route('logout'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $this->assertGuest();
    $this->get(route('employees.index'))->assertRedirect(route('login'));
});
