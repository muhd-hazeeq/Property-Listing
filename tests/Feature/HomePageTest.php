<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_the_home_page_redirects_to_the_listings_index(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('listing.index'));
    }
}
