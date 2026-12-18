<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_it_shows_only_the_users_own_listings(): void
    {
        $user = User::factory()->create();
        $mine = Listing::factory(2)->for($user, 'owner')->create();
        Listing::factory(3)->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('listings.data', 2)
                ->where('listings.data', fn ($listings) => collect($listings)->pluck('id')->sort()->values()->all()
                    === $mine->pluck('id')->sort()->values()->all())
            );
    }

    public function test_it_shows_totals_for_the_users_listings(): void
    {
        $user = User::factory()->create();
        $withImage = Listing::factory()->forSale()->for($user, 'owner')->create(['price' => 300000]);
        $withImage->images()->create(['path' => 'listings/x/photo.jpg']);
        Listing::factory()->forSale()->for($user, 'owner')->create(['price' => 200000]);
        Listing::factory()->forRent()->for($user, 'owner')->create(['price' => 2500]);
        Listing::factory()->forSale()->create(['price' => 9000000]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.listings', 3)
                // Sale prices and monthly rents are totalled separately.
                ->where('stats.sale_value', 500000)
                ->where('stats.monthly_rent', 2500)
                ->where('stats.without_images', 2)
            );
    }

    public function test_it_paginates_ten_per_page(): void
    {
        $user = User::factory()->create();
        Listing::factory(12)->for($user, 'owner')->create();

        $this->actingAs($user)
            ->get(route('dashboard', ['page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('listings.data', 2)
                ->where('listings.total', 12)
            );
    }

    public function test_a_new_user_sees_an_empty_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('listings.data', 0)
                ->where('stats.listings', 0)
                ->where('stats.sale_value', 0)
                ->where('stats.monthly_rent', 0)
            );
    }
}
