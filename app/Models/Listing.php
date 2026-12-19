<?php

namespace App\Models;

use App\Enums\ListingType;
use App\Enums\MalaysianState;
use App\Enums\PropertyType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Listing extends Model
{
    use HasFactory, SoftDeletes;

    // user_id is deliberately not fillable: the owner is set from the
    // logged-in user, never from form input.
    protected $fillable = [
        'listing_type', 'property_type', 'title', 'description',
        'beds', 'baths', 'area', 'street_nr', 'street', 'code', 'city', 'state', 'price',
        'latitude', 'longitude',
    ];

    /**
     * Read these columns as enums (ListingType::Rent rather than 'rent').
     * In JSON for Vue they still appear as their plain string values.
     */
    protected function casts(): array
    {
        return [
            'listing_type' => ListingType::class,
            'property_type' => PropertyType::class,
            'state' => MalaysianState::class,
            'published_at' => 'datetime',
            'removed_at' => 'datetime',
            'closed_at' => 'datetime',
            // Decimal columns arrive as strings; Leaflet wants numbers.
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        // With SoftDeletes, delete() only sets deleted_at, so the images must
        // stay (the listing can be restored). Only a permanent forceDelete()
        // removes them, one by one through Eloquent so each file is removed
        // from disk too (a database cascade alone would only drop rows).
        static::forceDeleting(function (Listing $listing) {
            $listing->images->each->delete();
        });
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    // Sold or rented. Still live (its page can be opened), but no longer
    // in search results or open to enquiries.
    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    // Published, and not taken down by an admin.
    public function isLive(): bool
    {
        return $this->isPublished() && $this->removed_at === null;
    }

    /**
     * May the public see it? Asks the database about the owner rather than
     * loading $this->owner, which would then be sent to the page with the
     * listing, email address included.
     */
    public function isVisible(): bool
    {
        return $this->isLive()
            && User::whereKey($this->user_id)->whereNotNull('suspended_at')->doesntExist();
    }

    /**
     * Only live listings: not drafts, and not taken down by an admin.
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('listings.published_at')->whereNull('listings.removed_at');
    }

    /**
     * What the public pages show: live, and the owner isn't suspended.
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->published()->whereDoesntHave('owner', fn (Builder $q) => $q->whereNotNull('suspended_at'));
    }

    /**
     * Not sold or rented yet.
     */
    #[Scope]
    protected function available(Builder $query): void
    {
        $query->whereNull('listings.closed_at');
    }

    /**
     * What /buy or /rent shows for these filters, before sorting. Saved
     * searches use it too, so an alert always agrees with the page.
     */
    #[Scope]
    protected function matching(Builder $query, ListingType $type, array $filters): void
    {
        $query->visible()
            ->available()
            ->where('listing_type', $type)
            ->filter($filters)
            ->search($filters['q'] ?? null);
    }

    /**
     * Narrow the query by the search filters from the index page, e.g.
     * Listing::filter(['beds' => 2, 'city' => 'Johor'])->get().
     *
     * Values come straight from the query string, so anything that isn't a
     * number or a known option (or is empty) is ignored instead of causing
     * an error. (Sale or rent isn't a filter: /buy and /rent are separate
     * pages, see ListingController::index().)
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        // Kept within what the columns can hold: PostgreSQL gives an error when
        // comparing with a number that is too big for the column.
        $number = fn (string $key, int $max = 2_000_000_000) => isset($filters[$key]) && is_numeric($filters[$key])
            ? (int) max(0, min($max, (float) $filters[$key]))
            : null;

        // tryFrom() returns null for unknown values, and when(null) skips the condition.
        $option = fn (string $key, string $enum) => is_string($filters[$key] ?? null)
            ? $enum::tryFrom($filters[$key])
            : null;

        $query
            ->when($option('property_type', PropertyType::class), fn ($q, $value) => $q->where('property_type', $value))
            ->when($option('state', MalaysianState::class), fn ($q, $value) => $q->where('state', $value))
            ->when($number('price_from'), fn ($q, $value) => $q->where('price', '>=', $value))
            ->when($number('price_to'), fn ($q, $value) => $q->where('price', '<=', $value))
            ->when($number('beds', 100), fn ($q, $value) => $q->where('beds', '>=', $value))
            ->when($number('baths', 100), fn ($q, $value) => $q->where('baths', '>=', $value))
            ->when($number('area_from'), fn ($q, $value) => $q->where('area', '>=', $value))
            ->when($number('area_to'), fn ($q, $value) => $q->where('area', '<=', $value))
            ->when(
                is_string($filters['city'] ?? null) ? trim($filters['city']) : null,
                // whereLike() is case-insensitive on every database (it uses
                // ILIKE on PostgreSQL, where plain LIKE is case-sensitive).
                fn ($q, $city) => $q->whereLike('city', '%'.$city.'%'),
            );
    }

    /**
     * Keyword search, e.g. ?q=bangsar condo. Every word must appear in at
     * least one of the title, description, street, town, postcode, property
     * type or state (stored as e.g. 'condominium', 'kuala_lumpur'), so more
     * words narrow the results, the way search boxes usually behave.
     */
    #[Scope]
    protected function search(Builder $query, mixed $keywords): void
    {
        // No search (or only spaces): show everything.
        if (! is_string($keywords) || trim($keywords) === '') {
            return;
        }

        // % and _ are LIKE wildcards; they mean nothing in a property search,
        // so they are treated as spaces rather than allowed to match anything.
        $words = preg_split('/\s+/', trim(str_replace(['%', '_'], ' ', mb_substr($keywords, 0, 100))), -1, PREG_SPLIT_NO_EMPTY);

        // The user typed something, but only wildcards (e.g. "%"). Searching
        // for nothing would show every listing, so match nothing instead.
        if ($words === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        foreach (array_slice($words, 0, 6) as $word) {
            // The inner where() wraps the ORs in brackets:
            // ... AND (title LIKE ? OR description LIKE ? OR ...) AND (...)
            $query->where(function (Builder $q) use ($word) {
                foreach (['title', 'description', 'street', 'city', 'code', 'property_type', 'state'] as $column) {
                    $q->orWhereLike($column, '%'.$word.'%');
                }
            });
        }
    }

    /**
     * The sort options on the index page. Keys are what appears in the URL
     * (?sort=price_asc); anything else falls back to newest first.
     */
    public const SORTS = [
        // By when it went live, so a draft published today counts as new.
        'newest' => ['published_at', 'desc'],
        'price_asc' => ['price', 'asc'],
        'price_desc' => ['price', 'desc'],
        'area_desc' => ['area', 'desc'],
    ];

    #[Scope]
    protected function sortBy(Builder $query, mixed $sort): void
    {
        [$column, $direction] = self::SORTS[is_string($sort) ? $sort : ''] ?? self::SORTS['newest'];

        $query->orderBy($column, $direction)
            // A tie-breaker: without it, listings with the same price can
            // swap between pages and appear twice or not at all.
            ->orderByDesc('id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Users who saved this listing.
    public function favouritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favourites')->withTimestamps();
    }

    /**
     * Adds an is_favourite true/false column: has this user saved it?
     * One EXISTS subquery, rather than one query per listing.
     */
    #[Scope]
    protected function withFavouriteFlag(Builder $query, ?User $user): void
    {
        if ($user) {
            $query->withExists(['favouritedBy as is_favourite' => fn (Builder $q) => $q->whereKey($user->id)]);
        }
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    // Always in the owner's chosen order: the first photo is the cover.
    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)->orderBy('position')->orderBy('id');
    }
}
