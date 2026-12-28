<?php

test('employee leave request view renders summary cards, history and modals', function () {
    $view = $this->withViewErrors([])->view('employee-portal.leave-requests');

    $view->assertSee('Portal karyawan')
        ->assertSee('Masuk sebagai: Karyawan')
        ->assertSee('Pengajuan cuti')
        ->assertSee('Sisa cuti tersedia')
        ->assertSee('Riwayat pengajuan cuti')
        ->assertSee('Keperluan administrasi pribadi')
        ->assertSee('Ditolak')
        ->assertSee('id="modal-ajukan-cuti"', false)
        ->assertSee('id="modal-detail-cuti"', false);
});

test('employee leave request view shows data passed in by the backend', function () {
    $view = $this->withViewErrors([])->view('employee-portal.leave-requests', [
        'tahun' => 2027,
        'portalUser' => ['nama' => 'Andi Pratama', 'nik' => 'EMP-1002', 'email' => 'andi@araya.com'],
        'quotaSummary' => ['jatah' => 14, 'terpakai' => 0, 'pending' => 0, 'pending_count' => 0, 'sisa' => 14],
        'leaveRequests' => [],
    ]);

    $view->assertSee('Andi Pratama')
        ->assertSee('EMP-1002')
        ->assertSee('Jatah cuti tahunan (2027)')
        ->assertSee('14 hari')
        ->assertSee('Belum ada pengajuan cuti')
        ->assertDontSee('Budi Santoso');
});
