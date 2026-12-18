<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListingDraftTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Listing $draft;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->draft = Listing::factory()->draft()->for($this->owner, 'owner')->create();
    }

    private function listingData(array $overrides = []): array
    {
        return [
            'listing_type' => 'sale',
            'property_type' => 'condominium',
            'title' => 'High-floor condo with KLCC view',
            'description' => 'Fully furnished. Freehold.',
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

    public function test_a_listing_can_be_saved_as_a_draft_or_published(): void
    {
        $this->actingAs($this->owner)->post(route('listing.store'), $this->listingData(['publish' => false]));
        $this->actingAs($this->owner)->post(route('listing.store'), $this->listingData(['publish' => true]));

        [$draft, $live] = Listing::latest('id')->take(2)->get()->reverse()->values();
        $this->assertNull($draft->published_at);
        $this->assertNotNull($live->published_at);
    }

    public function test_publishing_is_the_default_and_cannot_be_forged_through_the_form(): void
    {
        $this->actingAs($this->owner)->post(route('listing.store'), $this->listingData([
            'published_at' => '2000-01-01',
        ]));

        $listing = Listing::latest('id')->first();
        $this->assertTrue($listing->published_at->isToday());
    }

    public function test_drafts_are_hidden_from_everyone_but_the_owner(): void
    {
        $this->get(route('listing.show', $this->draft))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('listing.show', $this->draft))->assertNotFound();

        $this->actingAs($this->owner)->get(route('listing.show', $this->draft))->assertOk();
    }

    public function test_drafts_are_left_out_of_the_buy_and_rent_pages(): void
    {
        $live = Listing::factory()->for($this->owner, 'owner')->create();

        // Even the owner sees only live listings there; drafts are on the dashboard.
        $this->actingAs($this->owner)->get(route('listing.sale'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('listings.data', 1)
                ->where('listings.data.0.id', $live->id));
    }

    public function test_the_owner_can_publish_and_unpublish(): void
    {
        $this->actingAs($this->owner)->post(route('listing.publish', $this->draft))->assertRedirect();
        $this->assertTrue($this->draft->fresh()->isPublished());
        $this->get(route('listing.show', $this->draft))->assertOk();

        auth()->login($this->owner);
        $this->delete(route('listing.unpublish', $this->draft))->assertRedirect();
        $this->assertFalse($this->draft->fresh()->isPublished());
    }

    public function test_publishing_again_keeps_the_original_date(): void
    {
        $listing = Listing::factory()->for($this->owner, 'owner')->create(['published_at' => now()->subWeek()]);

        $this->actingAs($this->owner)->post(route('listing.publish', $listing));

        $this->assertTrue($listing->fresh()->published_at->lessThan(now()->subDays(6)));
    }

    public function test_only_the_owner_can_publish_or_unpublish(): void
    {
        $live = Listing::factory()->for($this->owner, 'owner')->create();
        $someone = User::factory()->create();

        $this->actingAs($someone)->post(route('listing.publish', $this->draft))->assertForbidden();
        $this->actingAs($someone)->delete(route('listing.unpublish', $live))->assertForbidden();

        $this->assertFalse($this->draft->fresh()->isPublished());
        $this->assertTrue($live->fresh()->isPublished());
    }

    public function test_drafts_cannot_be_saved_or_enquired_about(): void
    {
        Notification::fake();
        $someone = User::factory()->create();

        $this->actingAs($someone)->post(route('listing.favourite.store', $this->draft))->assertForbidden();
        $this->actingAs($someone)
            ->post(route('listing.enquiry.store', $this->draft), ['message' => 'Hello, is this available?'])
            ->assertForbidden();

        $this->assertDatabaseCount('favourites', 0);
        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_a_saved_listing_turned_back_into_a_draft_leaves_the_saved_page(): void
    {
        $live = Listing::factory()->for($this->owner, 'owner')->create();
        $fan = User::factory()->create();
        $fan->favourites()->attach($live);

        $live->forceFill(['published_at' => null])->save();

        $this->actingAs($fan)->get(route('favourites.index'))
            ->assertInertia(fn (Assert $page) => $page->has('listings.data', 0));
    }

    public function test_the_dashboard_has_live_drafts_and_deleted_tabs(): void
    {
        $live = Listing::factory()->for($this->owner, 'owner')->create();
        $deleted = Listing::factory()->for($this->owner, 'owner')->create();
        $deleted->delete();

        $tabs = [
            [[], 'live', $live],
            [['tab' => 'drafts'], 'drafts', $this->draft],
            [['tab' => 'deleted'], 'deleted', $deleted],
            [['deleted' => 1], 'deleted', $deleted], // the older link still works
            [['tab' => 'nonsense'], 'live', $live],
        ];

        foreach ($tabs as [$query, $tab, $only]) {
            $this->actingAs($this->owner)->get(route('dashboard', $query))
                ->assertInertia(fn (Assert $page) => $page
                    ->where('tab', $tab)
                    ->has('listings.data', 1)
                    ->where('listings.data.0.id', $only->id)
                    ->where('stats.live', 1)
                    ->where('stats.drafts', 1)
                    ->where('stats.deleted', 1));
        }
    }

    public function test_newest_sorts_by_when_a_listing_went_live(): void
    {
        $old = Listing::factory()->create(['created_at' => now()->subMonth(), 'published_at' => now()]);
        $recent = Listing::factory()->create(['created_at' => now()->subDay(), 'published_at' => now()->subDay()]);

        $this->get(route('listing.sale', ['sort' => 'newest']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('listings.data.0.id', $old->id)
                ->where('listings.data.1.id', $recent->id));
    }
}
