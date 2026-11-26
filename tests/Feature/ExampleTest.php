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

        $response->assertStatus(200);
        $response->assertSee('Masuk ke perpustakaan');
    }

    public function test_swagger_documentation_and_openapi_spec_are_available(): void
    {
        $this->get('/api/documentation')
            ->assertOk()
            ->assertSee('Perpustakaan API');

        $this->get('/docs?api-docs.json')
            ->assertOk()
            ->assertJsonPath('info.title', 'Perpustakaan API')
            ->assertJsonPath('paths./api/login.post.summary', 'Login dan dapatkan token API');
    }
}
