<?php

namespace Tests\Feature\Auth;

use App\Models\Listing;
use App\Models\User;
use App\Notifications\NewEnquiry;
use App\Notifications\NewSearchMatches;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * What an account can and can't do before its email is confirmed.
 */
class UnverifiedUserTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->user = User::factory()->unverified()->create();
    }

    public function test_registering_sends_a_confirmation_link(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        Notification::assertSentTo(User::firstWhere('email', 'test@example.com'), VerifyEmail::class);
    }

    public function test_browsing_the_dashboard_and_favourites_still_work(): void
    {
        $listing = Listing::factory()->create();
        $this->actingAs($this->user);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('listing.show', $listing))->assertOk();
        $this->post(route('listing.favourite.store', $listing))->assertRedirect();
        $this->assertCount(1, $this->user->favourites);
    }

    public function test_a_new_listing_is_kept_as_a_draft(): void
    {
        $data = Arr::only(Listing::factory()->make(['user_id' => null])->attributesToArray(), [
            'listing_type', 'property_type', 'title', 'description', 'beds', 'baths', 'area',
            'street_nr', 'street', 'code', 'city', 'state', 'price',
        ]);

        $this->actingAs($this->user)
            ->post(route('listing.store'), [...$data, 'publish' => true])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Saved as a draft. Confirm your email, then publish it from this page.');

        $this->assertNull($this->user->listings()->sole()->published_at);
    }

    public function test_publishing_a_draft_needs_a_confirmed_email(): void
    {
        $draft = Listing::factory()->for($this->user, 'owner')->create(['published_at' => null]);

        $this->actingAs($this->user)
            ->post(route('listing.publish', $draft))
            ->assertRedirect(route('verification.notice'));
        $this->assertNull($draft->fresh()->published_at);

        $this->user->markEmailAsVerified();
        $this->post(route('listing.publish', $draft));
        $this->assertNotNull($draft->fresh()->published_at);
    }

    public function test_sending_an_enquiry_needs_a_confirmed_email(): void
    {
        $listing = Listing::factory()->create();

        $this->actingAs($this->user)
            ->post(route('listing.enquiry.store', $listing), ['message' => 'Is this still available?'])
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseEmpty('enquiries');
        Notification::assertNothingSent();
    }

    public function test_no_alerts_or_enquiries_are_emailed_to_an_unconfirmed_address(): void
    {
        $this->user->savedSearches()->create(['listing_type' => 'sale', 'filters' => ['state' => 'selangor'], 'notify' => true, 'last_checked_at' => now()->subDay()]);
        $listing = Listing::factory()->for($this->user, 'owner')->create();
        $match = Listing::factory()->create(['listing_type' => 'sale', 'state' => 'selangor', 'published_at' => now()->subHour()]);

        $this->artisan('searches:notify')->assertSuccessful();
        $this->actingAs($match->owner)->post(route('listing.enquiry.store', $listing), ['message' => 'Is this still available?']);

        Notification::assertNothingSent();
        // The enquiry itself is kept for the owner's inbox.
        $this->assertDatabaseCount('enquiries', 1);

        // Once confirmed, both are emailed.
        $this->user->markEmailAsVerified();
        $this->artisan('searches:notify');
        $this->post(route('listing.enquiry.store', $listing), ['message' => 'Is this still available?']);
        Notification::assertSentTo($this->user, NewSearchMatches::class);
        Notification::assertSentTo($this->user, NewEnquiry::class);
    }

    public function test_changing_the_email_sends_a_link_to_the_new_address(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => 'New name', 'email' => $user->email]);
        Notification::assertNothingSent();

        $this->patch('/profile', ['name' => 'New name', 'email' => 'new@example.com']);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_confirming_leads_back_to_the_listing(): void
    {
        $listing = Listing::factory()->create();
        $this->actingAs($this->user)->get(route('listing.show', $listing));
        $this->post(route('listing.enquiry.store', $listing), ['message' => 'Is this still available?']);

        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $this->user->id, 'hash' => sha1($this->user->email),
        ]))->assertRedirect(route('listing.show', $listing))->assertSessionHas('success');
    }
}
