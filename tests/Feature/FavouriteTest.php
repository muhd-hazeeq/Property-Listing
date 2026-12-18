<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FavouriteTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $user;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->user = User::factory()->create();
        $this->listing = Listing::factory()->for($this->owner, 'owner')->create();
    }

    public function test_a_user_can_save_and_unsave_a_listing(): void
    {
        $this->actingAs($this->user)
            ->post(route('listing.favourite.store', $this->listing))
            ->assertRedirect();
        $this->assertTrue($this->user->favourites()->whereKey($this->listing->id)->exists());

        $this->actingAs($this->user)
            ->delete(route('listing.favourite.destroy', $this->listing))
            ->assertRedirect();
        $this->assertFalse($this->user->favourites()->exists());
    }

    public function test_saving_twice_keeps_one_row(): void
    {
        $this->actingAs($this->user)->post(route('listing.favourite.store', $this->listing));
        $this->actingAs($this->user)->post(route('listing.favourite.store', $this->listing));

        $this->assertDatabaseCount('favourites', 1);
    }

    public function test_owners_cannot_save_their_own_listing(): void
    {
        $this->actingAs($this->owner)
            ->post(route('listing.favourite.store', $this->listing))
            ->assertForbidden();

        $this->assertDatabaseCount('favourites', 0);
    }

    public function test_guests_are_sent_to_log_in_and_back_to_the_listing(): void
    {
        $this->post(route('listing.favourite.store', $this->listing))->assertRedirect(route('login'));
        $this->get(route('favourites.index'))->assertRedirect(route('login'));

        $this->get(route('listing.sign-in', $this->listing))->assertRedirect(route('login'));
        $this->actingAs($this->user)->get(route('listing.sign-in', $this->listing))
            ->assertRedirect(route('listing.show', $this->listing));
    }

    public function test_listing_pages_say_whether_each_listing_is_saved(): void
    {
        $other = Listing::factory()->create();
        $this->user->favourites()->attach($this->listing);

        $this->actingAs($this->user)->get(route('listing.sale'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('listings.data', fn ($listings) => collect($listings)->pluck('is_favourite', 'id')->sortKeys()->all()
                    === collect([$other->id => false, $this->listing->id => true])->sortKeys()->all()));

        $this->actingAs($this->user)->get(route('listing.show', $this->listing))
            ->assertInertia(fn (Assert $page) => $page
                ->where('listing.is_favourite', true)
                ->where('listing.can.favourite', true));

        // Someone else's saves don't count as mine.
        $this->actingAs(User::factory()->create())->get(route('listing.show', $this->listing))
            ->assertInertia(fn (Assert $page) => $page->where('listing.is_favourite', false));
    }

    public function test_the_saved_page_lists_my_saves_most_recent_first(): void
    {
        $older = Listing::factory()->create();
        $this->user->favourites()->attach($older, ['created_at' => now()->subDay()]);
        $this->user->favourites()->attach($this->listing, ['created_at' => now()]);
        Listing::factory()->create(); // not saved
        User::factory()->create()->favourites()->attach(Listing::factory()->create()); // someone else's

        $this->actingAs($this->user)->get(route('favourites.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Favourite/Index')
                ->has('listings.data', 2)
                ->where('listings.data.0.id', $this->listing->id)
                ->where('listings.data.1.id', $older->id)
                ->where('listings.data.0.is_favourite', true));
    }

    public function test_a_soft_deleted_listing_leaves_the_saved_page_until_restored(): void
    {
        $this->user->favourites()->attach($this->listing);

        $this->listing->delete();
        $this->actingAs($this->user)->get(route('favourites.index'))
            ->assertInertia(fn (Assert $page) => $page->has('listings.data', 0));

        $this->listing->restore();
        $this->actingAs($this->user)->get(route('favourites.index'))
            ->assertInertia(fn (Assert $page) => $page->has('listings.data', 1));
    }

    public function test_the_dashboard_shows_how_many_people_saved_each_listing(): void
    {
        $this->user->favourites()->attach($this->listing);
        User::factory()->create()->favourites()->attach($this->listing);

        $this->actingAs($this->owner)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('listings.data.0.favourited_by_count', 2));
    }

    public function test_deleting_a_listing_or_account_removes_its_saves(): void
    {
        $this->user->favourites()->attach($this->listing);
        $this->listing->forceDelete();
        $this->assertDatabaseCount('favourites', 0);

        $listing = Listing::factory()->create();
        $this->user->favourites()->attach($listing);
        $this->user->delete();
        $this->assertDatabaseCount('favourites', 0);
    }
}
