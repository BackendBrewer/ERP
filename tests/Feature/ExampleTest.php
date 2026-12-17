<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_welcome_page_presents_the_erp_without_campus_photos(): void
    {
        $this->withoutVite();
        $this->get('/')->assertOk()
            ->assertSeeText('Academy management software')->assertSeeText('Explore modules')->assertSeeText('Team access')
            ->assertSee(route('login'))->assertSee('name="description"', false)->assertSee('rel="canonical"', false)
            ->assertDontSeeText('Campus Gallery')->assertDontSee('<img', false)->assertDontSeeText('Ghazi Chowk');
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
