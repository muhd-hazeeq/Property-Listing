<?php

namespace App\Console\Commands;

use App\Enums\ListingType;
use App\Models\Listing;
use App\Models\SavedSearch;
use App\Models\User;
use App\Notifications\NewSearchMatches;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifySavedSearches extends Command
{
    protected $signature = 'searches:notify';

    protected $description = 'Email users about new listings that match their saved searches';

    // Listings named per search; the email links to the rest.
    private const LISTINGS_PER_SEARCH = 5;

    public function handle(): int
    {
        // One cut-off for the whole run. Each search covers published_at
        // from its last_checked_at up to, not including, this moment, so
        // consecutive runs never skip or repeat a listing.
        $until = now()->startOfSecond();
        $emails = 0;

        // Only to confirmed addresses: anyone can type in someone else's.
        User::whereNull('suspended_at')
            ->whereNotNull('email_verified_at')
            ->whereHas('savedSearches', fn ($query) => $query->where('notify', true))
            ->chunkById(100, function ($users) use ($until, &$emails) {
                foreach ($users as $user) {
                    $emails += $this->notifyUser($user, $until);
                }
            });

        $this->info("Queued {$emails} email(s).");

        return self::SUCCESS;
    }

    private function notifyUser(User $user, $until): int
    {
        // The email is queued in the same transaction that moves the dates
        // forward (with the database queue), so it's both or neither.
        return DB::transaction(function () use ($user, $until) {
            $sections = [];

            foreach ($user->savedSearches()->where('notify', true)->orderBy('id')->get() as $search) {
                $new = $search->matches()
                    ->where('published_at', '>=', $search->last_checked_at)
                    ->where('published_at', '<', $until);

                if ($count = (clone $new)->count()) {
                    $sections[] = $this->section($search, $count, $new->sortBy('newest')->limit(self::LISTINGS_PER_SEARCH)->get());
                }

                $search->update(['last_checked_at' => $until]);
            }

            if ($sections === []) {
                return 0;
            }

            $user->notify(new NewSearchMatches($sections));

            return 1;
        });
    }

    private function section(SavedSearch $search, int $count, $listings): array
    {
        return [
            'description' => $search->description,
            'url' => $search->url,
            'count' => $count,
            'listings' => $listings->map(fn (Listing $listing) => [
                'title' => $listing->title,
                'price' => 'RM '.number_format($listing->price).($listing->listing_type === ListingType::Rent ? ' a month' : ''),
                'url' => route('listing.show', $listing),
            ])->all(),
        ];
    }
}
