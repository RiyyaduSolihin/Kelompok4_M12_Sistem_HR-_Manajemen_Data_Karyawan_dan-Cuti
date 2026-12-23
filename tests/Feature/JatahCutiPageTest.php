<?php

test('jatah cuti page renders the table, filters and atur jatah modal', function () {
    $response = $this->get(route('jatah-cuti.index'));

    $response->assertOk()
        ->assertSee('Jatah cuti tahunan')
        ->assertSee('Terapkan standar 12 hari')
        ->assertSee('Rani Kusumawati')
        ->assertSee('Belum diatur')
        ->assertSee('Atur jatah')
        ->assertSee('id="modal-atur-jatah"', false);
});
