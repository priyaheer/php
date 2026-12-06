<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }

    public function test_login_pages_render(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Continue with Google');

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Administrator sign in');
    }
}
