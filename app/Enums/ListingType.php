<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Whether a listing is for sale or for rent. For rent, the price is per month.
 *
 * A backed enum: the database stores the value ('sale'), and the model casts
 * it back to ListingType::Sale, so a typo like 'sael' can't slip through.
 */
enum ListingType: string
{
    use HasOptions;

    case Sale = 'sale';
    case Rent = 'rent';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'For sale',
            self::Rent => 'For rent',
        };
    }
}
