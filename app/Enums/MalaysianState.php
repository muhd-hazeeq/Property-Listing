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

    /**
     * Roughly the state capital, [latitude, longitude]: where the map in the
     * listing form opens before a pin is placed.
     *
     * @return array{float, float}
     */
    public function centre(): array
    {
        return match ($this) {
            self::Johor => [1.4927, 103.7414],
            self::Kedah => [6.1248, 100.3678],
            self::Kelantan => [6.1254, 102.2381],
            self::Melaka => [2.1896, 102.2501],
            self::NegeriSembilan => [2.7258, 101.9424],
            self::Pahang => [3.8077, 103.3260],
            self::Penang => [5.4141, 100.3288],
            self::Perak => [4.5975, 101.0901],
            self::Perlis => [6.4414, 100.1986],
            self::Sabah => [5.9804, 116.0735],
            self::Sarawak => [1.5533, 110.3592],
            self::Selangor => [3.0733, 101.5185],
            self::Terengganu => [5.3302, 103.1408],
            self::KualaLumpur => [3.1390, 101.6869],
            self::Labuan => [5.2831, 115.2308],
            self::Putrajaya => [2.9264, 101.6964],
        };
    }

    /**
     * Like HasOptions::options() (a class method takes priority over the
     * trait's), plus each state's map centre.
     *
     * @return list<array{value: string, label: string, centre: array{float, float}}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $state) => ['value' => $state->value, 'label' => $state->label(), 'centre' => $state->centre()],
            self::cases(),
        );
    }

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
