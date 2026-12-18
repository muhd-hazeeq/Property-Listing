<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListingMapTest extends TestCase
{
    use RefreshDatabase;

    private function listingData(array $overrides = []): array
    {
        return [
            'listing_type' => 'sale',
            'property_type' => 'condominium',
            'title' => 'High-floor condo with KLCC view',
            'beds' => 3,
            'baths' => 2,
            'area' => 1200,
            'street_nr' => 'B-12-3',
            'street' => 'Jalan Ampang',
            'code' => '50450',
            'city' => 'Kuala Lumpur',
            'state' => 'kuala_lumpur',
            'price' => 850000,
            ...$overrides,
        ];
    }

    public function test_a_listing_can_be_saved_with_or_without_a_pin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('listing.store'), $this->listingData(['latitude' => 3.15785, 'longitude' => 101.71198]))
            ->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('listing.store'), $this->listingData())
            ->assertSessionHasNoErrors();

        [$pinned, $unpinned] = Listing::orderBy('id')->get();
        $this->assertSame([3.15785, 101.71198], [$pinned->latitude, $pinned->longitude]);
        $this->assertNull($unpinned->latitude);
    }

    public function test_the_pin_must_be_complete_and_in_malaysia(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('listing.store'), $this->listingData(['latitude' => 3.1]))
            ->assertSessionHasErrors(['longitude' => 'The map pin is incomplete. Click the map again.']);

        // A pin in London is outside the Malaysia box.
        $this->actingAs($user)->post(route('listing.store'), $this->listingData(['latitude' => 51.5, 'longitude' => -0.12]))
            ->assertSessionHasErrors(['latitude' => 'Put the pin somewhere in Malaysia.', 'longitude' => 'Put the pin somewhere in Malaysia.']);

        $this->actingAs($user)->post(route('listing.store'), $this->listingData(['latitude' => 'here', 'longitude' => 'there']))
            ->assertSessionHasErrors(['latitude', 'longitude']);

        $this->assertDatabaseCount('listings', 0);
    }

    public function test_the_owner_can_move_or_remove_the_pin(): void
    {
        $listing = Listing::factory()->create();

        $this->actingAs($listing->owner)->put(route('listing.update', $listing), $this->listingData(['latitude' => 5.41, 'longitude' => 100.33]))
            ->assertSessionHasNoErrors();
        $this->assertSame(5.41, $listing->fresh()->latitude);

        $this->actingAs($listing->owner)->put(route('listing.update', $listing), $this->listingData(['latitude' => null, 'longitude' => null]))
            ->assertSessionHasNoErrors();
        $this->assertNull($listing->fresh()->latitude);
    }

    public function test_the_map_view_gets_every_matching_pinned_listing(): void
    {
        $kl = Listing::factory()->count(12)->create(['state' => 'kuala_lumpur']); // more than one page
        Listing::factory()->create(['state' => 'kuala_lumpur', 'latitude' => null, 'longitude' => null]);
        Listing::factory()->create(['state' => 'penang']);
        Listing::factory()->forRent()->create(['state' => 'kuala_lumpur']);
        Listing::factory()->draft()->create(['state' => 'kuala_lumpur']);

        $this->get(route('listing.sale', ['state' => 'kuala_lumpur', 'view' => 'map']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('view', 'map')
                ->where('listings.total', 13)
                ->has('mapListings', 12)
                ->where('mapListings', fn ($pins) => collect($pins)->pluck('id')->sort()->values()->all() === $kl->pluck('id')->sort()->values()->all())
                // Only what a pin needs, nothing else about the listing.
                ->has('mapListings.0', fn (Assert $pin) => $pin->hasAll(['id', 'title', 'price', 'listing_type', 'latitude', 'longitude'])));
    }

    public function test_the_grid_view_sends_no_map_data(): void
    {
        Listing::factory()->create();

        $this->get(route('listing.sale'))
            ->assertInertia(fn (Assert $page) => $page->where('view', 'grid')->where('mapListings', null));

        $this->get(route('listing.sale', ['view' => 'satellite']))
            ->assertInertia(fn (Assert $page) => $page->where('view', 'grid'));
    }

    public function test_every_state_has_a_map_centre_for_the_form(): void
    {
        $this->get(route('listing.sale'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('listingOptions.states', 16)
                ->where('listingOptions.states', fn ($states) => collect($states)->every(fn ($state) => count($state['centre']) === 2)));
    }
}
