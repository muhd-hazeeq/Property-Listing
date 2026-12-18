<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Checks that each listing page renders the right Vue page component with
 * the data it needs. The other listing tests cover permissions and changes.
 */
class ListingPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_index_page_lists_listings(): void
    {
        $listing = Listing::factory()->create(['city' => 'Ipoh']);

        $this->get(route('listing.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Listing/Index')
                ->has('filters')
                ->has('listings.data', 1, fn (Assert $item) => $item
                    ->where('id', $listing->id)
                    ->where('city', 'Ipoh')
                    ->has('images')
                    ->where('can.update', false)
                    ->where('can.delete', false)
                    ->etc()
                )
            );
    }

    public function test_the_show_page_has_the_listing_and_its_images(): void
    {
        $listing = Listing::factory()->create(['price' => 750000]);
        $listing->images()->create(['path' => 'listings/1/photo.jpg']);

        $this->get(route('listing.show', $listing))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Listing/Show')
                ->where('listing.id', $listing->id)
                ->where('listing.price', 750000)
                ->has('listing.images', 1)
                ->where('listing.images.0.src', fn (string $src) => str_ends_with($src, '/storage/listings/1/photo.jpg'))
            );
    }

    public function test_the_show_page_tells_the_owner_they_can_edit(): void
    {
        $owner = User::factory()->create();
        $listing = Listing::factory()->for($owner, 'owner')->create();

        $this->actingAs($owner)
            ->get(route('listing.show', $listing))
            ->assertInertia(fn (Assert $page) => $page->where('listing.can.update', true));
    }

    public function test_the_create_page_renders_for_a_logged_in_user(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('listing.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Listing/Create'));
    }

    public function test_the_edit_page_is_filled_with_the_listing(): void
    {
        $owner = User::factory()->create();
        $listing = Listing::factory()->for($owner, 'owner')->create(['street' => 'Jalan Ampang']);

        $this->actingAs($owner)
            ->get(route('listing.edit', $listing))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Listing/Edit')
                ->where('listing.id', $listing->id)
                ->where('listing.street', 'Jalan Ampang')
            );
    }

    public function test_the_images_page_renders_for_the_owner(): void
    {
        $owner = User::factory()->create();
        $listing = Listing::factory()->for($owner, 'owner')->create();

        $this->actingAs($owner)
            ->get(route('listing.image.create', $listing))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Listing/Images')
                ->where('listing.id', $listing->id)
                ->has('listing.images', 0)
            );
    }
}
