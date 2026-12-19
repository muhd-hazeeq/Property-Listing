<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use App\Notifications\ListingTakenDown;
use App\Notifications\NewSearchMatches;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = User::factory()->admin()->create();
        $this->owner = User::factory()->create();
        $this->listing = Listing::factory()->forSale()->for($this->owner, 'owner')->create();
    }

    private function takeDown(string $reason = 'The photos show another property.')
    {
        return $this->actingAs($this->admin)
            ->post(route('admin.listings.takedown.store', $this->listing), ['reason' => $reason]);
    }

    private function assertBuyPageTotal(int $total): void
    {
        $this->get(route('listing.sale'))->assertInertia(fn (Assert $page) => $page->where('listings.total', $total));
    }

    public function test_only_admins_reach_any_admin_route(): void
    {
        $requests = [
            ['get', route('admin.index')],
            ['get', route('admin.listings.index')],
            ['get', route('admin.users.index')],
            ['post', route('admin.listings.takedown.store', $this->listing)],
            ['delete', route('admin.listings.takedown.destroy', $this->listing)],
            ['post', route('admin.users.suspension.store', $this->admin)],
            ['delete', route('admin.users.suspension.destroy', $this->admin)],
        ];

        foreach ($requests as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('login'));
        }

        $this->actingAs($this->owner);
        foreach ($requests as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }

        $this->assertNull($this->listing->fresh()->removed_at);
    }

    public function test_no_form_can_make_someone_an_admin(): void
    {
        $this->actingAs($this->owner)->patch(route('profile.update'), [
            'name' => 'New Name', 'email' => $this->owner->email, 'is_admin' => true,
        ]);
        auth()->logout();
        $this->post(route('register'), [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com',
            'password' => 'password', 'password_confirmation' => 'password', 'is_admin' => true,
        ]);

        $this->assertSame('New Name', $this->owner->fresh()->name);
        $this->assertDatabaseHas('users', ['email' => 'sneaky@example.com']);
        $this->assertSame([$this->admin->id], User::where('is_admin', true)->pluck('id')->all());
    }

    public function test_the_command_gives_and_removes_the_role(): void
    {
        $this->artisan('user:admin', ['email' => $this->owner->email])->assertSuccessful();
        $this->assertTrue($this->owner->fresh()->is_admin);

        $this->artisan('user:admin', ['email' => $this->owner->email, '--remove' => true])->assertSuccessful();
        $this->assertFalse($this->owner->fresh()->is_admin);

        $this->artisan('user:admin', ['email' => 'nobody@example.com'])->assertFailed();
    }

    public function test_a_taken_down_listing_disappears_for_everyone_but_its_owner_and_admins(): void
    {
        $visitor = User::factory()->create();
        $visitor->favourites()->attach($this->listing);

        $this->takeDown()->assertSessionHas('success');

        $this->actingAs($visitor);
        $this->assertBuyPageTotal(0);
        $this->get(route('listing.show', $this->listing))->assertNotFound();
        $this->get(route('favourites.index'))->assertInertia(fn (Assert $page) => $page->has('listings.data', 0));
        $this->post(route('listing.favourite.store', $this->listing))->assertForbidden();
        $this->post(route('listing.enquiry.store', $this->listing), ['message' => 'Is it available?'])->assertForbidden();

        $this->actingAs($this->admin)->get(route('listing.show', $this->listing))->assertOk();
        $this->actingAs($this->owner)->get(route('listing.show', $this->listing))->assertOk();
        $this->get(route('dashboard', ['tab' => 'removed']))->assertInertia(fn (Assert $page) => $page
            ->where('stats.live', 0)
            ->where('stats.removed', 1)
            ->where('listings.data.0.removal_reason', 'The photos show another property.'));
    }

    public function test_the_owner_is_emailed_the_reason_once(): void
    {
        $this->takeDown();
        $this->takeDown('A second click');

        Notification::assertSentToTimes($this->owner, ListingTakenDown::class, 1);
        $this->assertSame('The photos show another property.', $this->listing->fresh()->removal_reason);

        $html = (string) (new ListingTakenDown('[x](https://evil.test)', 'Wrong *photos*'))->toMail($this->owner)->render();
        $this->assertStringNotContainsString('href="https://evil.test', $html);
        $this->assertStringContainsString('Wrong *photos*', $html);
    }

    public function test_a_takedown_needs_a_reason(): void
    {
        $this->takeDown('')->assertSessionHasErrors('reason');

        $this->assertNull($this->listing->fresh()->removed_at);
    }

    public function test_the_owner_cannot_undo_a_takedown(): void
    {
        $this->takeDown();

        $this->actingAs($this->owner);
        $this->delete(route('listing.unpublish', $this->listing))->assertSessionHas('error');
        $this->post(route('listing.publish', $this->listing))->assertSessionHas('error');
        $this->delete(route('listing.destroy', $this->listing));
        $this->put(route('listing.restore', $this->listing));
        $this->put(route('listing.update', $this->listing), [
            ...$this->listing->only(['beds', 'baths', 'area', 'street_nr', 'street', 'code', 'city', 'price']),
            'title' => 'A corrected title',
            'listing_type' => 'sale',
            'property_type' => $this->listing->property_type->value,
            'state' => $this->listing->state->value,
            'removed_at' => null,
        ])->assertSessionHasNoErrors();

        $listing = $this->listing->fresh();
        $this->assertSame('A corrected title', $listing->title);
        $this->assertNotNull($listing->removed_at);
        $this->assertBuyPageTotal(0);
    }

    public function test_an_admin_can_put_a_listing_back(): void
    {
        $this->takeDown();
        $this->delete(route('admin.listings.takedown.destroy', $this->listing))->assertSessionHas('success');

        $this->assertNull($this->listing->fresh()->removal_reason);
        $this->assertBuyPageTotal(1);
    }

    public function test_admins_can_neither_see_nor_take_down_drafts_nor_edit_listings(): void
    {
        $draft = Listing::factory()->draft()->for($this->owner, 'owner')->create();

        $this->actingAs($this->admin);
        $this->get(route('listing.show', $draft))->assertNotFound();
        $this->post(route('admin.listings.takedown.store', $draft), ['reason' => 'Not allowed'])->assertForbidden();
        $this->get(route('admin.listings.index'))->assertInertia(fn (Assert $page) => $page->where('listings.total', 1));
        $this->get(route('listing.edit', $this->listing))->assertForbidden();
        $this->delete(route('listing.destroy', $this->listing))->assertForbidden();
    }

    public function test_a_suspended_user_is_logged_out_and_cannot_log_in(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.suspension.store', $this->owner));
        $this->assertTrue($this->owner->fresh()->isSuspended());

        // Already logged in: the next request logs them out.
        $this->actingAs($this->owner->fresh())->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();

        $this->followingRedirects()
            ->post(route('login'), ['email' => $this->owner->email, 'password' => 'password'])
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login')->whereNot('flash.error', null));
        $this->assertGuest();
    }

    public function test_suspension_hides_listings_until_it_is_lifted(): void
    {
        $visitor = User::factory()->create();
        $this->actingAs($this->admin)->post(route('admin.users.suspension.store', $this->owner));

        $this->actingAs($visitor);
        $this->assertBuyPageTotal(0);
        $this->get(route('listing.show', $this->listing))->assertNotFound();
        $this->post(route('listing.favourite.store', $this->listing))->assertForbidden();
        $this->post(route('listing.enquiry.store', $this->listing), ['message' => 'Is it available?'])->assertForbidden();

        $this->actingAs($this->admin)->delete(route('admin.users.suspension.destroy', $this->owner));
        $this->assertBuyPageTotal(1);
    }

    public function test_admins_cannot_be_suspended(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.users.suspension.store', $this->admin))->assertForbidden();
        $this->post(route('admin.users.suspension.store', User::factory()->admin()->create()))->assertForbidden();
    }

    public function test_suspended_users_and_owners_are_left_out_of_search_alerts(): void
    {
        $search = ['listing_type' => 'sale', 'filters' => ['state' => 'johor'], 'last_checked_at' => now()->subDay()];
        $suspended = User::factory()->suspended()->create();
        $suspended->savedSearches()->create($search);
        $reader = User::factory()->create();
        $reader->savedSearches()->create($search);
        $this->listing->update(['state' => 'selangor']);

        Listing::factory()->forSale()->for($suspended, 'owner')->create(['state' => 'johor']);
        $this->travel(1)->hours();
        $this->artisan('searches:notify');
        Notification::assertNothingSent();

        Listing::factory()->forSale()->create(['state' => 'johor']);
        $this->travel(1)->hours();
        $this->artisan('searches:notify');
        Notification::assertSentToTimes($reader, NewSearchMatches::class, 1);
        Notification::assertNotSentTo($suspended, NewSearchMatches::class);
    }

    public function test_the_lists_can_be_searched(): void
    {
        User::factory()->create(['name' => 'Siti', 'email' => 'siti_a@example.org']);
        User::factory()->suspended()->create(['name' => 'Wei', 'email' => 'sitixa@example.org']);

        $this->actingAs($this->admin);
        $users = fn (array $query, int $total) => $this->get(route('admin.users.index', $query))
            ->assertInertia(fn (Assert $page) => $page->where('users.total', $total));

        $users(['q' => 'SITI_A'], 1); // _ is not a wildcard
        $users(['q' => '%'], 0);
        $users(['status' => 'suspended'], 1);

        $this->get(route('admin.listings.index', ['owner' => $this->admin->id]))
            ->assertInertia(fn (Assert $page) => $page->where('listings.total', 0));
    }

    public function test_the_listing_page_never_exposes_its_owner(): void
    {
        $this->get(route('listing.show', $this->listing))
            ->assertInertia(fn (Assert $page) => $page->missing('listing.owner'))
            ->assertDontSee($this->owner->email);
    }
}
