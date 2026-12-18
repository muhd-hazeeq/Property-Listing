<?php

namespace App\Models;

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
    protected $fillable = ['beds', 'baths', 'area', 'city', 'code', 'street', 'street_nr', 'price'];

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
     * number (or is empty) is ignored instead of causing an error.
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $number = fn (string $key) => isset($filters[$key]) && is_numeric($filters[$key])
            ? (int) $filters[$key]
            : null;

        $query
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
