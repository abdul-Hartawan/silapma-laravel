<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_anonymous_users_are_redirected_to_the_mahasiswa_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirectToRoute('mahasiswa.login');
    }

    public function test_mahasiswa_login_page_is_rendered(): void
    {
        $response = $this->get('/mahasiswa/login');

        $response->assertOk()->assertSee('Login Mahasiswa');
    }

    public function test_petugas_login_page_is_rendered(): void
    {
        $response = $this->get('/petugas/login');

        $response->assertOk()->assertSee('Login Petugas');
    }
}
