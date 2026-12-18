<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Malaysia's 13 states and 3 federal territories.
 */
enum MalaysianState: string
{
    use HasOptions;

    case Johor = 'johor';
    case Kedah = 'kedah';
    case Kelantan = 'kelantan';
    case Melaka = 'melaka';
    case NegeriSembilan = 'negeri_sembilan';
    case Pahang = 'pahang';
    case Penang = 'penang';
    case Perak = 'perak';
    case Perlis = 'perlis';
    case Sabah = 'sabah';
    case Sarawak = 'sarawak';
    case Selangor = 'selangor';
    case Terengganu = 'terengganu';
    case KualaLumpur = 'kuala_lumpur';
    case Labuan = 'labuan';
    case Putrajaya = 'putrajaya';

    public function label(): string
    {
        return match ($this) {
            self::Johor => 'Johor',
            self::Kedah => 'Kedah',
            self::Kelantan => 'Kelantan',
            self::Melaka => 'Melaka',
            self::NegeriSembilan => 'Negeri Sembilan',
            self::Pahang => 'Pahang',
            self::Penang => 'Penang',
            self::Perak => 'Perak',
            self::Perlis => 'Perlis',
            self::Sabah => 'Sabah',
            self::Sarawak => 'Sarawak',
            self::Selangor => 'Selangor',
            self::Terengganu => 'Terengganu',
            self::KualaLumpur => 'Kuala Lumpur',
            self::Labuan => 'Labuan',
            self::Putrajaya => 'Putrajaya',
        };
    }
}
