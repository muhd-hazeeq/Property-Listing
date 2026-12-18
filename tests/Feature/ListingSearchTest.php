<?php

namespace Tests\Feature;

use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingSearchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The titles on the index page for the given query, in the order shown.
     */
    private function titlesFor(array $query): array
    {
        $listings = $this->get(route('listing.index', $query))
            ->assertOk()
            ->inertiaProps('listings.data');

        return array_column($listings, 'title');
    }

    private function seedListings(): void
    {
        Listing::factory()->create([
            'title' => 'High-floor condo in Mont Kiara',
            'description' => 'Pool view, near Publika.',
            'property_type' => 'condominium',
            'street' => 'Jalan Kiara 3',
            'city' => 'Mont Kiara',
            'code' => '50480',
            'state' => 'kuala_lumpur',
        ]);
        Listing::factory()->create([
            'title' => 'Renovated terrace house',
            'description' => 'Walking distance to Bangsar LRT.',
            'property_type' => 'terrace',
            'street' => 'Jalan Telawi 2',
            'city' => 'Bangsar',
            'code' => '59100',
            'state' => 'kuala_lumpur',
        ]);
        Listing::factory()->create([
            'title' => 'Corner-lot Semi-D',
            'description' => 'Quiet street near schools.',
            'property_type' => 'semi_detached',
            'street' => 'Jalan Mawar 1',
            'city' => 'George Town',
            'code' => '10200',
            'state' => 'penang',
        ]);
    }

    public function test_a_keyword_matches_title_description_street_town_and_postcode(): void
    {
        $this->seedListings();

        $this->assertSame(['High-floor condo in Mont Kiara'], $this->titlesFor(['q' => 'publika']));
        $this->assertSame(['Renovated terrace house'], $this->titlesFor(['q' => 'telawi']));
        $this->assertSame(['Corner-lot Semi-D'], $this->titlesFor(['q' => 'george town']));
        $this->assertSame(['Renovated terrace house'], $this->titlesFor(['q' => '59100']));
    }

    public function test_it_also_matches_property_type_and_state(): void
    {
        $this->seedListings();

        // No title says "condominium": it matches the stored property type.
        // "penang" only appears as the state.
        $this->assertSame(['High-floor condo in Mont Kiara'], $this->titlesFor(['q' => 'condominium']));
        $this->assertSame(['Corner-lot Semi-D'], $this->titlesFor(['q' => 'penang']));
    }

    public function test_every_word_must_match_and_case_is_ignored(): void
    {
        $this->seedListings();

        // Only the terrace is in Bangsar, and no listing mentions both
        // Bangsar and Kiara, so adding "kiara" leaves nothing.
        $this->assertSame(['Renovated terrace house'], $this->titlesFor(['q' => 'BANGSAR terrace']));
        $this->assertSame([], $this->titlesFor(['q' => 'bangsar kiara']));
    }

    public function test_search_combines_with_filters(): void
    {
        $this->seedListings();

        $this->assertCount(2, $this->titlesFor(['q' => 'jalan', 'state' => 'kuala_lumpur']));
    }

    public function test_wildcards_and_blank_searches_dont_match_everything_by_accident(): void
    {
        $this->seedListings();

        // % and _ are LIKE wildcards: on their own they would match every row.
        $this->assertSame([], $this->titlesFor(['q' => '%']));
        $this->assertSame([], $this->titlesFor(['q' => '_']));
        $this->assertSame([], $this->titlesFor(['q' => '%%% __']));
        $this->assertSame([], $this->titlesFor(['q' => '%xyz%']));
        $this->assertSame(['Corner-lot Semi-D'], $this->titlesFor(['q' => '%penang%']));
        $this->assertCount(3, $this->titlesFor(['q' => '   ']));
        $this->assertCount(3, $this->titlesFor(['q' => ['not', 'a', 'string']]));
    }

    public function test_deleted_listings_are_not_found(): void
    {
        $this->seedListings();
        Listing::where('city', 'Bangsar')->first()->delete();

        $this->assertSame([], $this->titlesFor(['q' => 'telawi']));
    }

    public function test_it_sorts_by_price_and_size(): void
    {
        Listing::factory()->create(['title' => 'Mid', 'price' => 500000, 'area' => 900]);
        Listing::factory()->create(['title' => 'Cheap', 'price' => 200000, 'area' => 1500]);
        Listing::factory()->create(['title' => 'Pricey', 'price' => 900000, 'area' => 700]);

        $this->assertSame(['Cheap', 'Mid', 'Pricey'], $this->titlesFor(['sort' => 'price_asc']));
        $this->assertSame(['Pricey', 'Mid', 'Cheap'], $this->titlesFor(['sort' => 'price_desc']));
        $this->assertSame(['Cheap', 'Mid', 'Pricey'], $this->titlesFor(['sort' => 'area_desc']));
    }

    public function test_newest_first_is_the_default_and_unknown_sorts_fall_back_to_it(): void
    {
        Listing::factory()->create(['title' => 'Old', 'created_at' => now()->subDays(3)]);
        Listing::factory()->create(['title' => 'New', 'created_at' => now()]);

        $this->assertSame(['New', 'Old'], $this->titlesFor([]));
        $this->assertSame(['New', 'Old'], $this->titlesFor(['sort' => 'id; drop table listings']));
    }

    public function test_equal_prices_never_repeat_or_vanish_across_pages(): void
    {
        // 12 listings with the same price: the id tie-breaker keeps the
        // order stable, so pages 1 and 2 together show each one once.
        $ids = Listing::factory(12)->create(['price' => 300000])->pluck('id')->sort()->values();

        $page1 = $this->get(route('listing.index', ['sort' => 'price_asc']))->inertiaProps('listings.data');
        $page2 = $this->get(route('listing.index', ['sort' => 'price_asc', 'page' => 2]))->inertiaProps('listings.data');

        $seen = collect([...$page1, ...$page2])->pluck('id')->sort()->values();
        $this->assertEquals($ids, $seen);
    }

    public function test_search_and_sort_stay_in_the_page_links(): void
    {
        Listing::factory(12)->create(['title' => 'Cosy condo']);

        $links = $this->get(route('listing.index', ['q' => 'condo', 'sort' => 'price_asc']))
            ->inertiaProps('listings.links');

        $page2 = collect($links)->firstWhere('label', '2')['url'];
        $this->assertStringContainsString('q=condo', $page2);
        $this->assertStringContainsString('sort=price_asc', $page2);
    }
}
