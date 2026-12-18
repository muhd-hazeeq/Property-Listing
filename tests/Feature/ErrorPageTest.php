<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_missing_listing_shows_the_404_page(): void
    {
        $this->get('/listing/999')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
    }

    public function test_an_unknown_url_shows_the_404_page(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
    }

    public function test_a_forbidden_action_shows_the_403_page(): void
    {
        $listing = Listing::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('listing.edit', $listing))
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 403));
    }

    public function test_server_errors_show_the_500_page_when_debug_is_off(): void
    {
        config(['app.debug' => false]);
        $this->app['router']->get('/boom', fn () => throw new \RuntimeException('Boom'));

        $this->get('/boom')
            ->assertStatus(500)
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 500));
    }

    public function test_a_wrong_method_shows_the_404_page_when_debug_is_off(): void
    {
        config(['app.debug' => false]);

        // The restore URL exists, but only for PUT (the Restore button).
        $this->get('/listing/1/restore')
            ->assertStatus(405)
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
    }

    public function test_an_expired_page_redirects_back_with_an_error_message(): void
    {
        // Simulate an expired CSRF token: real CSRF checking is switched off
        // in tests, so throw the exception Laravel would throw.
        $this->app['router']->post('/expired', fn () => abort(419))->middleware('web');

        $this->from('/buy')
            ->post('/expired')
            ->assertRedirect('/buy')
            ->assertSessionHas('error', 'The page expired. Please try again.');
    }
}
