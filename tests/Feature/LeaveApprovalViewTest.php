<?php

test('leave approval view renders summary cards, tabs, table and review modal', function () {
    $view = $this->withViewErrors([])->view('leave-approvals.index');

    $view->assertSee('Persetujuan cuti')
        ->assertSee('Cek kontrak M13')
        ->assertSee('3 pengajuan')
        ->assertSee('Sinkron Kontrak M13')
        ->assertSee('Pending (3)')
        ->assertSee('Semua (6)')
        ->assertSee('Budi Santoso')
        ->assertSee('Tinjau')
        ->assertSee('Detail')
        ->assertSee('Sinta Maharani')
        ->assertSee('10 Agu '.date('Y'))
        ->assertSee('Cari nama karyawan, NIK, divisi, atau alasan...')
        ->assertSee('Masuk sebagai: Admin HR')
        ->assertSee('id="modal-tinjau-cuti"', false)
        ->assertSee('Detail pengajuan cuti')
        ->assertSee('Ringkasan Sisa Cuti Karyawan (Tahun '.date('Y').')')
        ->assertSee('Analis Data · Teknologi Informasi')
        ->assertSee('Jadwal rilis proyek kuartal 3 sedang padat, silakan ajukan di minggu berikutnya.', false);
});

test('leave approval view shows data passed in by the backend', function () {
    $view = $this->withViewErrors([])->view('leave-approvals.index', [
        'tahun' => 2027,
        'hrNik' => 'EMP-2001',
        'leaveRequests' => [
            ['id' => 900, 'nama' => 'Sari Wijaya', 'nik' => 'EMP-3001', 'divisi' => 'Keuangan', 'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-02-02', 'jumlah_hari' => 2, 'sisa_cuti' => 12, 'alasan_cuti' => 'Urusan keluarga', 'status' => 'pending', 'alasan_penolakan' => null],
        ],
    ]);

    $view->assertSee('Sari Wijaya')
        ->assertSee('Disetujui (2027)')
        ->assertSee('Pending (1)')
        ->assertSee('EMP-2001')
        ->assertDontSee('Budi Santoso');
});
