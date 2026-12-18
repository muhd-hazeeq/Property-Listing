<?php

namespace Database\Seeders;

use App\Enums\ListingType;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Demo accounts (UserFactory sets the password to "password") so you can
     * check that each user can only edit or delete their own listings.
     */
    public function run(): void
    {
        $demo = User::factory()->create([
            'name' => 'Aisyah Rahman',
            'email' => 'demo@example.com',
        ]);

        $other = User::factory()->create([
            'name' => 'Daniel Tan',
            'email' => 'other@example.com',
        ]);

        // A third owner so the public listings page has more to browse.
        $agent = User::factory()->create([
            'name' => 'Priya Kumar',
            'email' => 'agent@example.com',
        ]);

        // About two in three listings are for sale, the rest for rent. The
        // closure runs once per listing, so each gets its own coin toss.
        $saleOrRent = fn () => ['listing_type' => fake()->boolean(65) ? ListingType::Sale : ListingType::Rent];

        Listing::factory(12)->for($demo, 'owner')->state($saleOrRent)->create();
        Listing::factory(12)->for($other, 'owner')->state($saleOrRent)->create();
        Listing::factory(20)->for($agent, 'owner')->state($saleOrRent)->create();
    }
}
