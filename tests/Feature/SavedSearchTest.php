<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\SavedSearch;
use App\Models\User;
use App\Notifications\NewSearchMatches;
use App\Support\MailText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SavedSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Carbon::setTestNow('2026-12-19 08:00:00');
        $this->user = User::factory()->create();
    }

    private function save(array $filters, string $type = 'sale')
    {
        return $this->actingAs($this->user)
            ->post(route('searches.store'), ['listing_type' => $type, 'filters' => $filters]);
    }

    private function search(array $filters = ['state' => 'selangor'], array $attributes = []): SavedSearch
    {
        return $this->user->savedSearches()->create([
            'listing_type' => 'sale',
            'filters' => $filters,
            'last_checked_at' => now(),
            ...$attributes,
        ]);
    }

    public function test_saving_keeps_only_filters_that_do_something(): void
    {
        $this->save([
            'state' => 'selangor', 'beds' => '3', 'q' => ' lrt ', 'price_to' => 'cheap',
            'property_type' => 'castle', 'city' => '', 'sort' => 'price_asc', 'user_id' => '9',
        ])->assertSessionHas('success');

        $this->assertEquals(['q' => 'lrt', 'state' => 'selangor', 'beds' => 3], SavedSearch::sole()->filters);
    }

    public function test_a_search_without_filters_is_not_saved(): void
    {
        $this->save(['sort' => 'newest'])->assertSessionHas('error');
        $this->save(['state' => 'selangor'], 'swap')->assertSessionHasErrors('listing_type');

        $this->assertDatabaseCount('saved_searches', 0);
    }

    public function test_the_same_search_is_saved_once_but_buy_and_rent_differ(): void
    {
        $this->save(['state' => 'selangor', 'beds' => '3']);
        $this->save(['beds' => '3', 'state' => 'selangor']);
        $this->assertDatabaseCount('saved_searches', 1);

        $this->save(['state' => 'selangor', 'beds' => '3'], 'rent');
        $this->assertDatabaseCount('saved_searches', 2);
    }

    public function test_there_is_a_limit_per_user(): void
    {
        foreach (range(1, SavedSearch::MAX_PER_USER) as $beds) {
            $this->search(['beds' => $beds]);
        }

        $this->save(['state' => 'selangor'])->assertSessionHas('error');
        $this->assertDatabaseCount('saved_searches', SavedSearch::MAX_PER_USER);
    }

    public function test_searches_have_a_readable_description_and_link(): void
    {
        $search = $this->search(
            ['property_type' => 'condominium', 'state' => 'selangor', 'beds' => 3, 'price_to' => 2500],
            ['listing_type' => 'rent'],
        );

        $this->assertSame('Condominium for rent in Selangor, 3+ bedrooms, up to RM 2,500', $search->description);
        $this->get($search->url)->assertInertia(fn (Assert $page) => $page
            ->where('listingType', 'rent')
            ->where('filters.state', 'selangor')
            ->where('filters.price_to', '2500'));
    }

    public function test_the_results_page_knows_whether_the_search_is_saved(): void
    {
        $this->search(['state' => 'selangor', 'beds' => 3]);

        $check = fn (array $query, bool $can, bool $saved) => $this->actingAs($this->user)
            ->get(route('listing.sale', $query))
            ->assertInertia(fn (Assert $page) => $page->where('canSaveSearch', $can)->where('searchIsSaved', $saved));

        $check([], false, false);
        $check(['state' => 'johor'], true, false);
        $check(['beds' => '3', 'state' => 'selangor', 'sort' => 'price_asc', 'view' => 'map'], true, true);
    }

    public function test_guests_log_in_and_return_to_their_results(): void
    {
        $this->post(route('searches.store'))->assertRedirect(route('login'));
        $this->get(route('searches.index'))->assertRedirect(route('login'));

        $url = route('searches.sign-in', ['listingType' => 'rent', 'state' => 'johor']);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->user)->get($url)->assertRedirect(route('listing.rent', ['state' => 'johor']));
    }

    public function test_only_the_owner_sees_changes_or_deletes_a_search(): void
    {
        $search = $this->search();

        $this->actingAs(User::factory()->create());
        $this->get(route('searches.index'))->assertInertia(fn (Assert $page) => $page->has('searches', 0));
        $this->patch(route('searches.update', $search), ['notify' => false])->assertForbidden();
        $this->delete(route('searches.destroy', $search))->assertForbidden();

        $this->actingAs($this->user);
        $this->get(route('searches.index'))->assertInertia(fn (Assert $page) => $page->has('searches', 1));
        $this->patch(route('searches.update', $search), ['notify' => false]);
        $this->assertFalse($search->fresh()->notify);
        $this->delete(route('searches.destroy', $search));
        $this->assertModelMissing($search);
    }

    public function test_one_email_covers_all_searches_with_new_matches(): void
    {
        $this->search(['state' => 'selangor']);
        $this->search(['state' => 'johor']);
        $this->search(['state' => 'sabah']);

        $this->travel(1)->hours();
        Listing::factory()->count(7)->create(['state' => 'selangor']);
        Listing::factory()->create(['state' => 'johor']);
        $this->travel(1)->hours();

        $this->artisan('searches:notify')->assertSuccessful();

        Notification::assertSentToTimes($this->user, NewSearchMatches::class, 1);
        Notification::assertSentTo($this->user, NewSearchMatches::class, function ($mail) {
            $this->assertSame([7, 1], array_column($mail->searches, 'count'));
            $this->assertCount(5, $mail->searches[0]['listings']);

            return true;
        });
    }

    public function test_each_listing_is_reported_once_even_at_the_cut_off(): void
    {
        $this->search();
        $this->travel(1)->days();
        // Published in the same second the command runs: left for next time.
        Listing::factory()->create(['state' => 'selangor']);

        $this->artisan('searches:notify');
        Notification::assertNothingSent();

        $this->travel(1)->days();
        $this->artisan('searches:notify');
        $this->travel(1)->days();
        $this->artisan('searches:notify');
        Notification::assertSentToTimes($this->user, NewSearchMatches::class, 1);
    }

    public function test_old_own_hidden_and_other_listings_are_not_reported(): void
    {
        Listing::factory()->create(['state' => 'selangor', 'created_at' => now()->subDay()]);
        $this->search();
        $this->travel(1)->hours();

        Listing::factory()->for($this->user, 'owner')->create(['state' => 'selangor']);
        Listing::factory()->draft()->create(['state' => 'selangor']);
        Listing::factory()->create(['state' => 'selangor'])->delete();
        Listing::factory()->forRent()->create(['state' => 'selangor']);
        Listing::factory()->create(['state' => 'johor']);
        $this->travel(1)->hours();

        $this->artisan('searches:notify');

        Notification::assertNothingSent();
    }

    public function test_a_draft_is_reported_once_it_is_published(): void
    {
        $draft = Listing::factory()->draft()->create(['state' => 'selangor', 'created_at' => now()->subMonth()]);
        $this->search();
        $this->travel(1)->hours();
        $this->actingAs($draft->owner)->post(route('listing.publish', $draft));
        $this->travel(1)->hours();

        $this->artisan('searches:notify');

        Notification::assertSentToTimes($this->user, NewSearchMatches::class, 1);
    }

    public function test_paused_searches_send_nothing_and_resume_from_now(): void
    {
        $search = $this->search(attributes: ['notify' => false]);
        $this->travel(1)->hours();
        Listing::factory()->create(['state' => 'selangor']);
        $this->travel(1)->hours();
        $this->artisan('searches:notify');

        $this->actingAs($this->user)->patch(route('searches.update', $search), ['notify' => true]);
        $this->travel(1)->hours();
        $this->artisan('searches:notify');

        Notification::assertNothingSent();
    }

    public function test_the_email_links_to_listings_and_keeps_titles_plain(): void
    {
        $mail = new NewSearchMatches([[
            'description' => 'Property for sale in Selangor',
            'url' => 'http://localhost/buy?state=selangor&beds=3',
            'count' => 1,
            'listings' => [['title' => 'Nice](https://evil.test) & <b>big</b> [home', 'price' => 'RM 500,000', 'url' => 'http://localhost/listing/1']],
        ]]);

        $html = (string) $mail->toMail($this->user)->render();

        $this->assertStringContainsString('href="http://localhost/listing/1"', $html);
        $this->assertStringContainsString('href="http://localhost/buy?state=selangor&amp;beds=3"', $html);
        $this->assertStringNotContainsString('href="https://evil.test', $html);
        $this->assertStringNotContainsString('<b>big</b>', $html);
    }

    public function test_ordinary_titles_are_not_changed_in_emails(): void
    {
        $this->assertSame('Semi-D (3+1 rooms), No. 5!', MailText::plain('Semi-D (3+1 rooms), No. 5!'));
        $this->assertSame('1\\. First', MailText::plain('1. First'));
        $this->assertSame('\\# Big', MailText::plain('# Big'));
    }

    public function test_deleting_an_account_deletes_its_searches(): void
    {
        $this->search();
        $this->user->delete();

        $this->assertDatabaseCount('saved_searches', 0);
    }
}
