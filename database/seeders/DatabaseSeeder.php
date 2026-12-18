<?php

namespace Database\Seeders;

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

        // Fixed numbers rather than random, so every demo account always
        // has both kinds and the dashboard shows both totals.
        foreach ([[$demo, 8, 4], [$other, 7, 5], [$agent, 13, 7]] as [$owner, $forSale, $forRent]) {
            Listing::factory($forSale)->forSale()->for($owner, 'owner')->create();
            Listing::factory($forRent)->forRent()->for($owner, 'owner')->create();
        }
    }
}
