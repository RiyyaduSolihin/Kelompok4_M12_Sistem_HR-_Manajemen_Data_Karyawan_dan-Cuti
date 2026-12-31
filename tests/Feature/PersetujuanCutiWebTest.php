<?php

use App\Models\Employee;
use App\Models\LeaveQuota;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeWebApprovalHr(): array
{
    $hrEmp = Employee::create([
        'nik' => 'EMP-1001',
        'nama' => 'Rani Kusumawati',
        'jabatan' => 'HR Manager',
        'divisi' => 'SDM',
        'status_kerja' => 'aktif',
        'tanggal_aktif' => now()->toDateString(),
    ]);

    $hrUser = User::create([
        'name' => 'Rani Kusumawati',
        'email' => 'hr@araya.com',
        'password' => bcrypt('password123'),
        'role' => 'Admin HR',
        'employee_id' => $hrEmp->id,
    ]);

    return [$hrEmp, $hrUser];
}

function makeWebApprovalEmployee(string $nik, string $nama): Employee
{
    return Employee::create([
        'nik' => $nik,
        'nama' => $nama,
        'jabatan' => 'Analis Data',
        'divisi' => 'Teknologi Informasi',
        'status_kerja' => 'aktif',
        'tanggal_aktif' => now()->toDateString(),
    ]);
}

it('mengarahkan tamu dari /persetujuan-cuti ke halaman login HR', function () {
    $this->get(route('persetujuan-cuti.index'))
        ->assertRedirect(route('login'));
});

it('menampilkan halaman persetujuan cuti HR dengan data nyata dan mengecualikan pengajuan milik HR sendiri', function () {
    [$hrEmp, $hrUser] = makeWebApprovalHr();
    $budi = makeWebApprovalEmployee('EMP-1004', 'Budi Santoso');

    LeaveQuota::create(['employee_id' => $budi->id, 'tahun' => 2026, 'jatah_cuti' => 12, 'sisa_cuti' => 12]);
    LeaveQuota::create(['employee_id' => $hrEmp->id, 'tahun' => 2026, 'jatah_cuti' => 12, 'sisa_cuti' => 12]);

    // Pengajuan milik Budi -> HARUS tampil
    LeaveRequest::create([
        'employee_id' => $budi->id,
        'tanggal_mulai' => '2026-06-10',
        'tanggal_selesai' => '2026-06-12',
        'jumlah_hari' => 3,
        'alasan_cuti' => 'Urusan keluarga Budi',
        'status' => 'pending',
    ]);

    // Pengajuan milik HR sendiri -> HARUS dikecualikan
    LeaveRequest::create([
        'employee_id' => $hrEmp->id,
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-07-02',
        'jumlah_hari' => 2,
        'alasan_cuti' => 'Cuti pribadi HR sendiri',
        'status' => 'pending',
    ]);

    $this->actingAs($hrUser)
        ->get(route('persetujuan-cuti.index', ['tahun' => 2026]))
        ->assertOk()
        ->assertSee('Persetujuan cuti')
        ->assertSee('Budi Santoso')
        ->assertSee('Urusan keluarga Budi')
        ->assertSee('Pending (1)')
        ->assertDontSee('Cuti pribadi HR sendiri');
});

it('menyetujui dan menolak pengajuan cuti lewat halaman web persetujuan cuti serta menyinkronkan kontrak M13', function () {
    [, $hrUser] = makeWebApprovalHr();
    $budi = makeWebApprovalEmployee('EMP-1004', 'Budi Santoso');
    $andi = makeWebApprovalEmployee('EMP-1002', 'Andi Pratama');

    $quotaBudi = LeaveQuota::create(['employee_id' => $budi->id, 'tahun' => 2026, 'jatah_cuti' => 12, 'sisa_cuti' => 12]);
    $quotaAndi = LeaveQuota::create(['employee_id' => $andi->id, 'tahun' => 2026, 'jatah_cuti' => 12, 'sisa_cuti' => 10]);

    $reqBudi = LeaveRequest::create([
        'employee_id' => $budi->id,
        'tanggal_mulai' => '2026-08-10',
        'tanggal_selesai' => '2026-08-12',
        'jumlah_hari' => 3,
        'alasan_cuti' => 'Acara keluarga',
        'status' => 'pending',
    ]);

    $reqAndi = LeaveRequest::create([
        'employee_id' => $andi->id,
        'tanggal_mulai' => '2026-09-02',
        'tanggal_selesai' => '2026-09-04',
        'jumlah_hari' => 3,
        'alasan_cuti' => 'Liburan',
        'status' => 'pending',
    ]);

    $this->actingAs($hrUser);

    // 1. Setujui cuti Budi -> status 'disetujui' & sisa_cuti terpotong dari 12 jadi 9
    $this->patch(route('persetujuan-cuti.approve', $reqBudi->id))
        ->assertRedirect(route('persetujuan-cuti.index'))
        ->assertSessionHas('success');

    expect($reqBudi->fresh()->status)->toBe('disetujui')
        ->and($quotaBudi->fresh()->sisa_cuti)->toBe(9);

    // 2. Tolak cuti Andi tanpa alasan -> ditolak validasi
    $this->patch(route('persetujuan-cuti.reject', $reqAndi->id), ['alasan_penolakan' => ''])
        ->assertSessionHasErrors('alasan_penolakan');

    // 3. Tolak cuti Andi dengan alasan -> status 'ditolak', sisa_cuti tetap 10
    $this->patch(route('persetujuan-cuti.reject', $reqAndi->id), [
        'alasan_penolakan' => 'Jadwal rilis proyek sedang berlangsung',
    ])->assertRedirect(route('persetujuan-cuti.index'))
        ->assertSessionHas('success');

    expect($reqAndi->fresh()->status)->toBe('ditolak')
        ->and($reqAndi->fresh()->alasan_penolakan)->toBe('Jadwal rilis proyek sedang berlangsung')
        ->and($quotaAndi->fresh()->sisa_cuti)->toBe(10);

    // 4. Cek endpoint pratinjau kontrak M13 -> hanya berisi cuti disetujui milik Budi
    $this->getJson(route('persetujuan-cuti.m13-contract'))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.nik', 'EMP-1004')
        ->assertJsonPath('data.0.status', 'disetujui');
});
