<?php

namespace Database\Seeders;

use App\Enums\ListingType;
use App\Models\Enquiry;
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

        // Moderates the others; has no listings of its own.
        User::factory()->admin()->create([
            'name' => 'ProperLy Admin',
            'email' => 'admin@example.com',
        ]);

        // Fixed numbers rather than random, so every demo account always
        // has both kinds and the dashboard shows both totals.
        foreach ([[$demo, 8, 4], [$other, 7, 5], [$agent, 13, 7]] as [$owner, $forSale, $forRent]) {
            Listing::factory($forSale)->forSale()->for($owner, 'owner')->create();
            Listing::factory($forRent)->forRent()->for($owner, 'owner')->create();

            // One unfinished draft each, only visible to its owner.
            Listing::factory()->draft()->for($owner, 'owner')->create();

            // ...and one sold, which has its own tab on the dashboard.
            Listing::factory()->forSale()->closed()->for($owner, 'owner')->create();
        }

        // Each demo account has saved a few of the others' listings.
        foreach ([$demo, $other, $agent] as $user) {
            $user->favourites()->attach(
                Listing::published()->where('user_id', '!=', $user->id)->inRandomOrder()->take(5)->pluck('id'),
            );
        }

        // ...and one saved search.
        foreach ([$demo, $other, $agent] as $user) {
            $user->savedSearches()->create([
                'listing_type' => ListingType::Sale,
                'filters' => ['state' => 'kuala_lumpur', 'beds' => 2],
                'last_checked_at' => now(),
            ]);
        }

        // Each account receives some enquiries from the other two, the
        // first two unread, so the inbox and its badge have something to show.
        foreach ([$demo, $other, $agent] as $owner) {
            $senders = collect([$demo, $other, $agent])->reject(fn ($user) => $user->is($owner))->values();

            $owner->listings()->published()->available()->inRandomOrder()->take(4)->get()->each(function ($listing, $index) use ($senders) {
                $enquiry = Enquiry::factory()->for($listing)->for($senders[$index % 2], 'sender');

                ($index < 2 ? $enquiry : $enquiry->read())->create(['created_at' => now()->subDays(4 - $index)]);
            });
        }
    }
}
