<?php

namespace Tests\Feature;

use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListingFilterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Request the index with the given query and return the cities of the
     * listings on the page, sorted, so tests can compare them easily.
     */
    private function citiesFor(array $query): array
    {
        $listings = $this->get(route('listing.sale', $query))
            ->assertOk()
            ->inertiaProps('listings.data');

        $cities = array_column($listings, 'city');
        sort($cities);

        return $cities;
    }

    private function seedListings(): void
    {
        Listing::factory()->create(['city' => 'Johor Bahru', 'price' => 300000, 'beds' => 2, 'baths' => 1, 'area' => 80]);
        Listing::factory()->create(['city' => 'Kuala Lumpur', 'price' => 900000, 'beds' => 4, 'baths' => 3, 'area' => 200]);
        Listing::factory()->create(['city' => 'Penang', 'price' => 600000, 'beds' => 3, 'baths' => 2, 'area' => 120]);
    }

    public function test_without_filters_all_listings_are_shown(): void
    {
        $this->seedListings();

        $this->assertSame(['Johor Bahru', 'Kuala Lumpur', 'Penang'], $this->citiesFor([]));
    }

    public function test_it_filters_by_price_range(): void
    {
        $this->seedListings();

        $this->assertSame(['Johor Bahru', 'Penang'], $this->citiesFor(['price_to' => 600000]));
        $this->assertSame(['Kuala Lumpur', 'Penang'], $this->citiesFor(['price_from' => 600000]));
        $this->assertSame(['Penang'], $this->citiesFor(['price_from' => 400000, 'price_to' => 700000]));
    }

    public function test_beds_and_baths_mean_at_least(): void
    {
        $this->seedListings();

        $this->assertSame(['Kuala Lumpur', 'Penang'], $this->citiesFor(['beds' => 3]));
        $this->assertSame(['Kuala Lumpur'], $this->citiesFor(['baths' => 3]));
    }

    public function test_it_filters_by_area_range(): void
    {
        $this->seedListings();

        $this->assertSame(['Johor Bahru', 'Penang'], $this->citiesFor(['area_to' => 150]));
        $this->assertSame(['Penang'], $this->citiesFor(['area_from' => 100, 'area_to' => 150]));
    }

    public function test_city_matches_part_of_the_name_case_insensitively(): void
    {
        $this->seedListings();

        $this->assertSame(['Kuala Lumpur'], $this->citiesFor(['city' => 'lumpur']));
    }

    public function test_filters_can_be_combined(): void
    {
        $this->seedListings();

        $this->assertSame(['Penang'], $this->citiesFor(['beds' => 2, 'price_from' => 500000, 'area_to' => 150]));
    }

    public function test_invalid_filter_values_are_ignored(): void
    {
        $this->seedListings();

        $this->assertSame(
            ['Johor Bahru', 'Kuala Lumpur', 'Penang'],
            $this->citiesFor(['beds' => 'lots', 'price_to' => '', 'city' => '   ']),
        );
    }

    public function test_results_are_paginated_nine_per_page(): void
    {
        Listing::factory(20)->create();

        $this->get(route('listing.sale'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('listings.data', 9)
                ->where('listings.total', 20)
                ->where('listings.last_page', 3)
            );

        $this->get(route('listing.sale', ['page' => 3]))
            ->assertInertia(fn (Assert $page) => $page->has('listings.data', 2));
    }

    public function test_page_links_keep_the_filters_and_the_form_receives_them(): void
    {
        Listing::factory(12)->create(['city' => 'Penang', 'beds' => 3]);

        $this->get(route('listing.sale', ['city' => 'Penang', 'beds' => 3]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.city', 'Penang')
                ->where('filters.beds', '3')
                ->where('listings.next_page_url', fn (string $url) => str_contains($url, 'city=Penang')
                    && str_contains($url, 'beds=3')
                    && str_contains($url, 'page=2'))
            );
    }

    public function test_buy_and_rent_are_separate_pages(): void
    {
        Listing::factory()->forSale()->create(['city' => 'Ipoh']);
        Listing::factory()->forRent()->create(['city' => 'Kuching']);

        $this->get(route('listing.sale'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Listing/Index')
                ->where('listingType', 'sale')
                ->has('listings.data', 1)
                ->where('listings.data.0.city', 'Ipoh')
            );

        $this->get(route('listing.rent'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('listingType', 'rent')
                ->has('listings.data', 1)
                ->where('listings.data.0.city', 'Kuching')
            );
    }

    public function test_the_type_comes_from_the_page_not_the_query_string(): void
    {
        Listing::factory()->forRent()->create(['city' => 'Kuching']);

        // An old-style ?type=rent on the Buy page doesn't change what it shows.
        $this->assertSame([], $this->citiesFor(['type' => 'rent']));
    }

    public function test_filters_work_on_the_rent_page_too(): void
    {
        Listing::factory()->forRent()->create(['city' => 'Kuching', 'price' => 1500]);
        Listing::factory()->forRent()->create(['city' => 'Miri', 'price' => 4000]);

        $cities = array_column(
            $this->get(route('listing.rent', ['price_to' => 2000]))->inertiaProps('listings.data'),
            'city',
        );

        $this->assertSame(['Kuching'], $cities);
    }

    public function test_it_filters_by_property_type_and_state(): void
    {
        Listing::factory()->create(['city' => 'Mont Kiara', 'property_type' => 'condominium', 'state' => 'kuala_lumpur']);
        Listing::factory()->create(['city' => 'Shah Alam', 'property_type' => 'terrace', 'state' => 'selangor']);
        Listing::factory()->create(['city' => 'Petaling Jaya', 'property_type' => 'condominium', 'state' => 'selangor']);

        $this->assertSame(['Mont Kiara', 'Petaling Jaya'], $this->citiesFor(['property_type' => 'condominium']));
        $this->assertSame(['Petaling Jaya', 'Shah Alam'], $this->citiesFor(['state' => 'selangor']));
        $this->assertSame(['Petaling Jaya'], $this->citiesFor(['state' => 'selangor', 'property_type' => 'condominium']));
    }

    public function test_unknown_type_and_state_values_are_ignored(): void
    {
        Listing::factory()->create(['city' => 'Ipoh']);

        $this->assertSame(['Ipoh'], $this->citiesFor(['state' => 'mars', 'property_type' => ['x']]));
    }
}
