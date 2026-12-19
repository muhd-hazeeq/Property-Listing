<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use App\Notifications\NewSearchMatches;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListingClosureTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->listing = Listing::factory()->forSale()->for($this->owner, 'owner')
            ->create(['price' => 500000, 'published_at' => now()->subWeek()]);
    }

    public function test_the_owner_can_mark_a_listing_as_sold_and_undo_it(): void
    {
        $this->actingAs($this->owner)
            ->post(route('listing.close', $this->listing))
            ->assertSessionHas('success', 'Marked as sold. It no longer appears in search results.');
        $this->get(route('listing.sale'))->assertInertia(fn (Assert $page) => $page->has('listings.data', 0));

        $publishedAt = $this->listing->published_at;
        $this->delete(route('listing.reopen', $this->listing))->assertSessionHas('success');
        $this->get(route('listing.sale'))->assertInertia(fn (Assert $page) => $page->has('listings.data', 1));
        // It doesn't jump the "newest" queue.
        $this->assertTrue($this->listing->fresh()->published_at->equalTo($publishedAt));
    }

    public function test_a_rental_is_marked_as_rented(): void
    {
        $rental = Listing::factory()->forRent()->for($this->owner, 'owner')->create();

        $this->actingAs($this->owner)
            ->post(route('listing.close', $rental))
            ->assertSessionHas('success', 'Marked as rented. It no longer appears in search results.');
        $this->get(route('listing.rent', ['view' => 'map']))->assertInertia(fn (Assert $page) => $page->has('mapListings', 0));
    }

    public function test_only_the_owner_can_do_it(): void
    {
        $this->post(route('listing.close', $this->listing))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->post(route('listing.close', $this->listing))->assertForbidden();
        $this->assertFalse($this->listing->fresh()->isClosed());

        $this->listing->forceFill(['closed_at' => now()])->save();
        $this->delete(route('listing.reopen', $this->listing))->assertForbidden();
        $this->assertTrue($this->listing->fresh()->isClosed());
    }

    public function test_drafts_and_taken_down_listings_cannot_be_marked(): void
    {
        $draft = Listing::factory()->draft()->for($this->owner, 'owner')->create();
        $this->listing->forceFill(['removed_at' => now()])->save();

        $this->actingAs($this->owner);
        $this->post(route('listing.close', $draft))->assertForbidden();
        $this->post(route('listing.close', $this->listing))->assertForbidden();
    }

    public function test_its_page_stays_up_but_takes_no_enquiries(): void
    {
        $this->listing->forceFill(['closed_at' => now()])->save();

        $this->get(route('listing.show', $this->listing))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->whereNot('listing.closed_at', null));

        $this->actingAs(User::factory()->create())
            ->post(route('listing.enquiry.store', $this->listing), ['message' => 'Is this still available?'])
            ->assertForbidden();
    }

    public function test_people_who_saved_it_still_see_it_and_can_remove_it(): void
    {
        $fan = User::factory()->create();
        $fan->favourites()->attach($this->listing);
        $this->listing->forceFill(['closed_at' => now()])->save();

        $this->actingAs($fan)->get(route('favourites.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('listings.data', 1)
                ->where('listings.data.0.can.favourite', true));
        $this->delete(route('listing.favourite.destroy', $this->listing));
        $this->assertCount(0, $fan->favourites()->get());
    }

    public function test_search_alerts_skip_it(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $user->savedSearches()->create(['listing_type' => 'sale', 'filters' => ['price_to' => 600000], 'last_checked_at' => now()->subMonth()]);
        $this->listing->forceFill(['closed_at' => now()])->save();

        $this->artisan('searches:notify')->assertSuccessful();

        Notification::assertNotSentTo($user, NewSearchMatches::class);
    }

    public function test_the_dashboard_has_a_tab_for_it_and_leaves_it_out_of_the_totals(): void
    {
        $sold = Listing::factory()->forSale()->closed()->for($this->owner, 'owner')->create(['price' => 900000]);

        $this->actingAs($this->owner)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->has('listings.data', 1)
            ->where('listings.data.0.id', $this->listing->id)
            ->where('stats.live', 1)
            ->where('stats.closed', 1)
            ->where('stats.sale_value', 500000));

        $this->get(route('dashboard', ['tab' => 'closed']))->assertInertia(fn (Assert $page) => $page
            ->has('listings.data', 1)
            ->where('listings.data.0.id', $sold->id));
    }

    public function test_unpublishing_forgets_it_was_sold(): void
    {
        $this->listing->forceFill(['closed_at' => now()])->save();

        $this->actingAs($this->owner)->delete(route('listing.unpublish', $this->listing));

        $this->assertNull($this->listing->fresh()->closed_at);
    }
}
