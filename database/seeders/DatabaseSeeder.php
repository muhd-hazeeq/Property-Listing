<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Two demo accounts (UserFactory sets the password to "password") so you
     * can check that each user can only edit or delete their own listings.
     */
    public function run(): void
    {
        $demo = User::factory()->create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
        ]);

        $other = User::factory()->create([
            'name' => 'Other User',
            'email' => 'other@example.com',
        ]);

        Listing::factory(10)->for($demo, 'owner')->create();
        Listing::factory(10)->for($other, 'owner')->create();
    }
}
