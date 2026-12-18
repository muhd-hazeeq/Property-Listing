<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListingSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->listing = Listing::factory()->for($this->owner, 'owner')->create();
    }

    public function test_deleting_a_listing_only_soft_deletes_it(): void
    {
        $this->actingAs($this->owner)
            ->delete(route('listing.destroy', $this->listing))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($this->listing);
    }

    public function test_deleted_listings_are_hidden_from_the_site(): void
    {
        $this->listing->delete();

        $this->get(route('listing.index'))
            ->assertInertia(fn (Assert $page) => $page->has('listings.data', 0));
        $this->get(route('listing.show', $this->listing))->assertNotFound();
        $this->actingAs($this->owner)->get(route('listing.edit', $this->listing))->assertNotFound();
    }

    public function test_the_owner_sees_deleted_listings_in_their_own_tab(): void
    {
        $this->listing->delete();
        Listing::factory()->for($this->owner, 'owner')->create();

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('showDeleted', false)
                ->has('listings.data', 1)
                ->where('stats.listings', 1)
                ->where('stats.deleted', 1)
            );

        $this->actingAs($this->owner)
            ->get(route('dashboard', ['deleted' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('showDeleted', true)
                ->has('listings.data', 1)
                ->where('listings.data.0.id', $this->listing->id)
            );
    }

    public function test_the_owner_can_restore_a_deleted_listing(): void
    {
        $this->listing->delete();

        $this->actingAs($this->owner)
            ->put(route('listing.restore', $this->listing))
            ->assertSessionHas('success');

        $this->assertNotSoftDeleted($this->listing);
    }

    public function test_the_owner_can_permanently_delete_a_deleted_listing(): void
    {
        $this->listing->delete();

        $this->actingAs($this->owner)->delete(route('listing.force-destroy', $this->listing));

        $this->assertModelMissing($this->listing);
    }

    public function test_an_active_listing_cannot_be_restored_or_permanently_deleted(): void
    {
        // Permanent deletion is a second step, only for listings already deleted.
        $this->actingAs($this->owner)->put(route('listing.restore', $this->listing))->assertNotFound();
        $this->actingAs($this->owner)->delete(route('listing.force-destroy', $this->listing))->assertNotFound();

        $this->assertNotSoftDeleted($this->listing);
    }

    public function test_other_users_cannot_restore_or_permanently_delete(): void
    {
        $this->listing->delete();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->put(route('listing.restore', $this->listing))->assertForbidden();
        $this->actingAs($intruder)->delete(route('listing.force-destroy', $this->listing))->assertForbidden();

        $this->assertSoftDeleted($this->listing);
    }

    public function test_guests_cannot_restore_or_permanently_delete(): void
    {
        $this->listing->delete();

        $this->put(route('listing.restore', $this->listing))->assertRedirect(route('login'));
        $this->delete(route('listing.force-destroy', $this->listing))->assertRedirect(route('login'));

        $this->assertSoftDeleted($this->listing);
    }
}
