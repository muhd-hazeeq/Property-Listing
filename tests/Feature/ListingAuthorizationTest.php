<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListingAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return [
            'listing_type' => 'sale',
            'property_type' => 'terrace',
            'title' => 'Renovated terrace house in Skudai',
            'beds' => 3,
            'baths' => 2,
            'area' => 1400,
            'street_nr' => '12',
            'street' => 'Jalan Test',
            'code' => '81300',
            'city' => 'Skudai',
            'state' => 'johor',
            'price' => 450000,
            ...$overrides,
        ];
    }

    public function test_guests_can_view_listings(): void
    {
        $listing = Listing::factory()->create();

        $this->get(route('listing.sale'))->assertOk();
        $this->get(route('listing.show', $listing))->assertOk();
    }

    public function test_guests_are_redirected_to_login_for_write_actions(): void
    {
        $listing = Listing::factory()->create();

        $this->get(route('listing.create'))->assertRedirect(route('login'));
        $this->post(route('listing.store'), $this->validData())->assertRedirect(route('login'));
        $this->get(route('listing.edit', $listing))->assertRedirect(route('login'));
        $this->put(route('listing.update', $listing), $this->validData())->assertRedirect(route('login'));
        $this->delete(route('listing.destroy', $listing))->assertRedirect(route('login'));

        $this->assertDatabaseCount('listings', 1);
    }

    public function test_a_created_listing_belongs_to_the_logged_in_user(): void
    {
        $user = User::factory()->create();
        $someoneElse = User::factory()->create();

        $this->actingAs($user)
            // A user_id sent in the form must be ignored.
            ->post(route('listing.store'), $this->validData(['user_id' => $someoneElse->id]))
            // After publishing, the owner lands on the new listing's page.
            ->assertRedirect(route('listing.show', Listing::sole()));

        $this->assertDatabaseHas('listings', ['city' => 'Skudai', 'user_id' => $user->id]);
    }

    public function test_the_owner_can_update_and_delete_their_listing(): void
    {
        $owner = User::factory()->create();
        $listing = Listing::factory()->for($owner, 'owner')->create();

        $this->actingAs($owner)->get(route('listing.edit', $listing))->assertOk();

        $this->actingAs($owner)
            ->put(route('listing.update', $listing), $this->validData(['price' => 999000]))
            ->assertRedirect(route('listing.show', $listing));
        $this->assertSame(999000, $listing->fresh()->price);

        $this->actingAs($owner)->delete(route('listing.destroy', $listing));
        $this->assertSoftDeleted($listing);
    }

    public function test_other_users_cannot_edit_update_or_delete_a_listing(): void
    {
        $listing = Listing::factory()->create(['price' => 100000]);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('listing.edit', $listing))->assertForbidden();
        $this->actingAs($intruder)
            ->put(route('listing.update', $listing), $this->validData(['price' => 1]))
            ->assertForbidden();
        $this->actingAs($intruder)->delete(route('listing.destroy', $listing))->assertForbidden();

        $this->assertSame(100000, $listing->fresh()->price);
        $this->assertModelExists($listing);
    }

    public function test_the_index_tells_the_ui_which_listings_the_user_may_change(): void
    {
        $user = User::factory()->create();
        Listing::factory()->for($user, 'owner')->create();
        Listing::factory()->create();

        // Newest first, so the other user's listing comes first.
        $this->actingAs($user)
            ->get(route('listing.sale'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Listing/Index')
                ->has('listings.data', 2)
                ->where('listings.data.0.can.update', false)
                ->where('listings.data.1.can.update', true)
            );
    }
}
