<?php

test('login hr page renders the form', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('LOGIN HR')
        ->assertSee('Login untuk Karyawan')
        ->assertSee('name="username"', false)
        ->assertSee('name="password"', false);
});
