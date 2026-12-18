<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_the_home_page_redirects_to_the_buy_page(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('listing.sale'));
    }

    public function test_the_old_listings_url_redirects_to_the_new_pages(): void
    {
        $this->get('/listing')->assertRedirect(route('listing.sale'))->assertStatus(301);
        $this->get('/listing?type=rent')->assertRedirect(route('listing.rent'));
        // Other filters from an old link are kept.
        $this->get('/listing?type=rent&beds=2')->assertRedirect(route('listing.rent', ['beds' => 2]));
    }
}
