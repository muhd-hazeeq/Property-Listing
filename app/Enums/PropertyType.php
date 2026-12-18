<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Residential property types as they are commonly listed in Malaysia.
 */
enum PropertyType: string
{
    use HasOptions;

    case Condominium = 'condominium';
    case ServicedResidence = 'serviced_residence';
    case Apartment = 'apartment';
    case Flat = 'flat';
    case Terrace = 'terrace';
    case Townhouse = 'townhouse';
    case Cluster = 'cluster';
    case SemiDetached = 'semi_detached';
    case Bungalow = 'bungalow';

    public function label(): string
    {
        return match ($this) {
            self::Condominium => 'Condominium',
            self::ServicedResidence => 'Serviced Residence',
            self::Apartment => 'Apartment',
            self::Flat => 'Flat',
            self::Terrace => 'Terrace House',
            self::Townhouse => 'Townhouse',
            self::Cluster => 'Cluster House',
            self::SemiDetached => 'Semi-D',
            self::Bungalow => 'Bungalow',
        };
    }

    /**
     * Landed homes (a house on its own land) vs. high-rise units.
     */
    public function isLanded(): bool
    {
        return in_array($this, [self::Terrace, self::Townhouse, self::Cluster, self::SemiDetached, self::Bungalow]);
    }
}
