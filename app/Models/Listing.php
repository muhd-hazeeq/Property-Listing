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

    /**
     * Narrow the query by the search filters from the index page, e.g.
     * Listing::filter(['beds' => 2, 'city' => 'Johor'])->get().
     *
     * Values come straight from the query string, so anything that isn't a
     * number or a known option (or is empty) is ignored instead of causing
     * an error. "type" is sale/rent (?type=rent), the others match columns.
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $number = fn (string $key) => isset($filters[$key]) && is_numeric($filters[$key])
            ? (int) $filters[$key]
            : null;

        // tryFrom() returns null for unknown values, and when(null) skips the condition.
        $option = fn (string $key, string $enum) => is_string($filters[$key] ?? null)
            ? $enum::tryFrom($filters[$key])
            : null;

        $query
            ->when($option('type', ListingType::class), fn ($q, $value) => $q->where('listing_type', $value))
            ->when($option('property_type', PropertyType::class), fn ($q, $value) => $q->where('property_type', $value))
            ->when($option('state', MalaysianState::class), fn ($q, $value) => $q->where('state', $value))
            ->when($number('price_from'), fn ($q, $value) => $q->where('price', '>=', $value))
            ->when($number('price_to'), fn ($q, $value) => $q->where('price', '<=', $value))
            ->when($number('beds'), fn ($q, $value) => $q->where('beds', '>=', $value))
            ->when($number('baths'), fn ($q, $value) => $q->where('baths', '>=', $value))
            ->when($number('area_from'), fn ($q, $value) => $q->where('area', '>=', $value))
            ->when($number('area_to'), fn ($q, $value) => $q->where('area', '<=', $value))
            ->when(
                is_string($filters['city'] ?? null) ? trim($filters['city']) : null,
                // whereLike() is case-insensitive on every database (it uses
                // ILIKE on PostgreSQL, where plain LIKE is case-sensitive).
                fn ($q, $city) => $q->whereLike('city', '%'.$city.'%'),
            );
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class);
    }
}
