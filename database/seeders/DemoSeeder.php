<?php

namespace Database\Seeders;

use App\Enums\ListingType;
use App\Jobs\GenerateImageVariants;
use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sample owners and listings, so the site has something to look at.
 *
 * Safe on a live site: there, nobody can log in as the sample owners, and no
 * admin is created.
 *
 *     php artisan db:seed --class=DemoSeeder --force
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('email', 'demo@example.com')->exists()) {
            $this->command?->warn('The demo data is already there.');

            return;
        }

        // All or nothing: if the server stops halfway, the next run can start over.
        DB::transaction(fn () => $this->createDemoData());
    }

    private function createDemoData(): void
    {
        $demo = $this->owner('Aisyah Rahman', 'demo@example.com');
        $other = $this->owner('Daniel Tan', 'other@example.com');
        // A third owner so the public listings page has more to browse.
        $agent = $this->owner('Priya Kumar', 'agent@example.com');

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

        Listing::published()->orderBy('id')->each(fn (Listing $listing) => $this->addPhotos($listing));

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

    private function owner(string $name, string $email): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            // Locally the password is UserFactory's, as in the README. On a
            // live site that would let anyone in, so it's random and unknown.
            // The address doesn't exist either: leaving it unconfirmed means
            // the site never emails it (bounced emails hurt our reputation).
            ...(app()->isProduction() ? ['password' => Str::random(64), 'email_verified_at' => null] : []),
        ]);
    }

    /**
     * Illustrations rather than real photos, so nothing looks like someone's
     * actual home. Each listing gets its own files: deleting one mustn't
     * break another.
     */
    private function addPhotos(Listing $listing): void
    {
        $outside = ($listing->property_type->isLanded() ? 'house' : 'highrise').($listing->id % 4);

        foreach ([$outside, 'living', 'bedroom'] as $position => $name) {
            $path = "listings/{$listing->id}/{$name}.jpg";
            ListingImage::disk()->put($path, file_get_contents(__DIR__."/photos/{$name}.jpg"));

            GenerateImageVariants::dispatch(
                $listing->images()->create(['path' => $path, 'position' => $position]),
            );
        }
    }
}
