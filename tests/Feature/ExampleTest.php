<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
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
    }

    public function test_errors_have_a_portal_page_and_keep_json_responses(): void
    {
        $this->get('/missing-portal-page')->assertNotFound()
            ->assertSee('Page not found')->assertSee('Go to dashboard');
        $this->getJson('/missing-portal-page')->assertNotFound()->assertJsonStructure(['message']);

        Route::get('/test-portal-error', fn () => throw new \RuntimeException('Internal test detail'));
        config(['app.debug' => true]);

        $this->get('/test-portal-error')->assertInternalServerError()
            ->assertSee('Something went wrong')->assertDontSee('Internal test detail');
    }
}
