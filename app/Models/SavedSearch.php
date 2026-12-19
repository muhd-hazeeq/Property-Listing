<?php

namespace App\Models;

use App\Enums\ListingType;
use App\Enums\MalaysianState;
use App\Enums\PropertyType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A set of Buy or Rent filters a user wants to hear about by email.
 */
class SavedSearch extends Model
{
    public const MAX_PER_USER = 20;

    protected $fillable = ['listing_type', 'filters', 'notify', 'last_checked_at'];

    // Sent to the frontend with every saved search.
    protected $appends = ['description', 'url'];

    protected function casts(): array
    {
        return [
            'listing_type' => ListingType::class,
            'filters' => 'array',
            'notify' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Keep only the filters that do something. Like the Buy/Rent pages, it
     * quietly drops blanks, unknown options and non-numbers.
     *
     * @return array<string, string|int>
     */
    public static function cleanFilters(array $input): array
    {
        $clean = [];

        foreach (['q', 'city'] as $key) {
            if (is_string($input[$key] ?? null) && trim($input[$key]) !== '') {
                $clean[$key] = mb_substr(trim($input[$key]), 0, 100);
            }
        }

        foreach (['property_type' => PropertyType::class, 'state' => MalaysianState::class] as $key => $enum) {
            if (is_string($input[$key] ?? null) && $enum::tryFrom($input[$key])) {
                $clean[$key] = $input[$key];
            }
        }

        foreach (['price_from', 'price_to', 'beds', 'baths', 'area_from', 'area_to'] as $key) {
            if (is_numeric($input[$key] ?? null) && (float) $input[$key] >= 1) {
                $clean[$key] = (int) min(2_000_000_000, (float) $input[$key]);
            }
        }

        return $clean;
    }

    /**
     * Listings this search finds. The user's own are left out: nobody needs
     * an email about their own property.
     *
     * @return Builder<Listing>
     */
    public function matches(): Builder
    {
        return Listing::query()
            ->matching($this->listing_type, $this->filters)
            ->where('user_id', '!=', $this->user_id);
    }

    // e.g. "Condominium for rent in Selangor, 3+ bedrooms, up to RM 2,500".
    protected function description(): Attribute
    {
        return Attribute::get(function () {
            $f = $this->filters;
            $type = isset($f['property_type']) ? PropertyType::from($f['property_type'])->label() : 'Property';
            $places = array_filter([
                $f['city'] ?? null,
                isset($f['state']) ? MalaysianState::from($f['state'])->label() : null,
            ]);

            $text = $type.($this->listing_type === ListingType::Rent ? ' for rent' : ' for sale');
            $text .= $places ? ' in '.implode(', ', $places) : '';

            return implode(', ', array_filter([
                $text,
                isset($f['q']) ? "\"{$f['q']}\"" : null,
                isset($f['beds']) ? "{$f['beds']}+ bedrooms" : null,
                isset($f['baths']) ? "{$f['baths']}+ bathrooms" : null,
                $this->range($f['price_from'] ?? null, $f['price_to'] ?? null, 'RM ', ''),
                $this->range($f['area_from'] ?? null, $f['area_to'] ?? null, '', ' sq ft'),
            ]));
        });
    }

    // The Buy or Rent page with these filters filled in.
    protected function url(): Attribute
    {
        return Attribute::get(fn () => route('listing.'.$this->listing_type->value, $this->filters));
    }

    private function range(?int $from, ?int $to, string $before, string $after): ?string
    {
        $format = fn (int $number) => $before.number_format($number).$after;

        return match (true) {
            $from !== null && $to !== null => $format($from).' to '.$format($to),
            $from !== null => 'from '.$format($from),
            $to !== null => 'up to '.$format($to),
            default => null,
        };
    }
}
