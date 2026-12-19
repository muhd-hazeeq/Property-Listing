<?php

namespace Database\Factories;

use App\Enums\ListingType;
use App\Enums\MalaysianState;
use App\Enums\PropertyType;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Realistic Malaysian demo listings: real towns with matching postcodes and
 * states, local property types, sizes in sq ft and plausible prices.
 *
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    /**
     * [town, postcode, state, price per sq ft (RM) for sale, latitude, longitude
     * of the town centre].
     * Kept together so a listing never gets a postcode from another town.
     */
    private const LOCATIONS = [
        ['Mont Kiara', '50480', MalaysianState::KualaLumpur, 800, 3.1685, 101.652],
        ['Bangsar', '59100', MalaysianState::KualaLumpur, 850, 3.13, 101.671],
        ['Cheras', '56000', MalaysianState::KualaLumpur, 480, 3.106, 101.726],
        ['Setapak', '53300', MalaysianState::KualaLumpur, 450, 3.198, 101.714],
        ['Bukit Jalil', '57000', MalaysianState::KualaLumpur, 600, 3.058, 101.69],
        ['Petaling Jaya', '46150', MalaysianState::Selangor, 600, 3.1073, 101.6067],
        ['Subang Jaya', '47500', MalaysianState::Selangor, 550, 3.0567, 101.5851],
        ['Shah Alam', '40150', MalaysianState::Selangor, 420, 3.0733, 101.5185],
        ['Puchong', '47100', MalaysianState::Selangor, 450, 3.033, 101.617],
        ['Cyberjaya', '63000', MalaysianState::Selangor, 400, 2.9213, 101.6559],
        ['Kajang', '43000', MalaysianState::Selangor, 380, 2.9927, 101.7909],
        ['Putrajaya', '62250', MalaysianState::Putrajaya, 450, 2.9264, 101.6964],
        ['George Town', '10200', MalaysianState::Penang, 650, 5.4141, 100.3288],
        ['Bayan Lepas', '11900', MalaysianState::Penang, 500, 5.2945, 100.2593],
        ['Johor Bahru', '80100', MalaysianState::Johor, 400, 1.4927, 103.7414],
        ['Iskandar Puteri', '79100', MalaysianState::Johor, 420, 1.426, 103.637],
        ['Ipoh', '30450', MalaysianState::Perak, 300, 4.5975, 101.0901],
        ['Melaka', '75000', MalaysianState::Melaka, 330, 2.1896, 102.2501],
        ['Seremban', '70200', MalaysianState::NegeriSembilan, 320, 2.7258, 101.9424],
        ['Kuantan', '25200', MalaysianState::Pahang, 300, 3.8077, 103.326],
        ['Kota Kinabalu', '88000', MalaysianState::Sabah, 450, 5.9804, 116.0735],
        ['Kuching', '93350', MalaysianState::Sarawak, 400, 1.5533, 110.3592],
        ['Alor Setar', '05100', MalaysianState::Kedah, 260, 6.1248, 100.3678],
    ];

    /**
     * [min beds, max beds, min sq ft, max sq ft] for each property type.
     */
    private const SIZES = [
        'condominium' => [1, 4, 650, 1800],
        'serviced_residence' => [1, 3, 450, 1300],
        'apartment' => [2, 3, 700, 1100],
        'flat' => [2, 3, 550, 800],
        'terrace' => [3, 5, 1200, 2400],
        'townhouse' => [3, 4, 1100, 1800],
        'cluster' => [4, 5, 1800, 2800],
        'semi_detached' => [4, 6, 2500, 4000],
        'bungalow' => [5, 7, 3500, 8000],
    ];

    private const STREETS = [
        'Jalan Kiara', 'Jalan Telawi', 'Jalan Bukit', 'Jalan Mawar', 'Jalan Melur', 'Jalan Cempaka',
        'Jalan Kenanga', 'Jalan Seri Utama', 'Jalan Damai', 'Jalan Harmoni', 'Jalan Setia', 'Jalan Indah',
        'Jalan Bunga Raya', 'Jalan Tasik', 'Jalan Delima', 'Jalan Permata', 'Persiaran Wawasan', 'Lorong Mutiara',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(PropertyType::cases());
        [$town, $postcode, $state, $pricePerSqft, $lat, $lng] = fake()->randomElement(self::LOCATIONS);
        [$minBeds, $maxBeds, $minArea, $maxArea] = self::SIZES[$type->value];

        $beds = fake()->numberBetween($minBeds, $maxBeds);
        $area = fake()->numberBetween($minArea / 10, $maxArea / 10) * 10;

        $priceFactor = fake()->randomFloat(2, 0.75, 1.25);

        return [
            // Creates an owner automatically unless one is given, e.g.
            // Listing::factory()->for($user, 'owner')->create().
            'user_id' => User::factory(),
            // Live, not a draft (see draft()). Follows created_at when a test
            // sets that, so "newest first" tests keep working.
            'published_at' => fn (array $attributes) => $attributes['created_at'] ?? now(),
            // For sale unless a test or the seeder says otherwise (forRent()),
            // so tests always know which page (/buy or /rent) a listing is on.
            'listing_type' => ListingType::Sale,
            'property_type' => $type,
            'title' => $this->title($type, $beds, $town),
            // A closure receives the final attributes, so the description and
            // price fit the listing type even when forRent() overrides it.
            'description' => fn (array $attributes) => $this->description($type, $this->typeOf($attributes), $town),
            'beds' => $beds,
            'baths' => max(1, $beds - fake()->numberBetween(0, 1)),
            'area' => $area,
            // High-rise units are block-floor-unit (B-12-3); houses are a number.
            'street_nr' => $type->isLanded()
                ? fake()->numberBetween(1, 120).fake()->optional(0.15, '')->randomElement(['A', 'B'])
                : fake()->randomElement(['A', 'B', 'C']).'-'.fake()->numberBetween(1, 38).'-'.fake()->numberBetween(1, 12),
            'street' => fake()->randomElement(self::STREETS).' '.fake()->numberBetween(1, 12),
            'code' => $postcode,
            'city' => $town,
            'state' => $state,
            // Within about 1 km of the town centre.
            'latitude' => round($lat + fake()->randomFloat(5, -0.009, 0.009), 5),
            'longitude' => round($lng + fake()->randomFloat(5, -0.009, 0.009), 5),
            // Sale: price per sq ft ±25%, rounded to RM 1,000. Rent: roughly
            // 0.35% of that value per month, rounded to RM 50.
            'price' => function (array $attributes) use ($pricePerSqft, $priceFactor) {
                $value = $attributes['area'] * $pricePerSqft * $priceFactor;

                return $this->typeOf($attributes) === ListingType::Sale
                    ? (int) round($value, -3)
                    : (int) max(100, round($value * 0.0035 / 50) * 50);
            },
        ];
    }

    /**
     * listing_type may be the enum (default) or a string ('rent') from a test.
     */
    private function typeOf(array $attributes): ListingType
    {
        $type = $attributes['listing_type'];

        return $type instanceof ListingType ? $type : ListingType::from($type);
    }

    public function forSale(): static
    {
        return $this->state(fn () => ['listing_type' => ListingType::Sale]);
    }

    // Not published yet: only the owner can see it.
    public function draft(): static
    {
        return $this->state(fn () => ['published_at' => null]);
    }

    // Sold or rented, depending on the listing type.
    public function closed(): static
    {
        return $this->state(fn () => ['closed_at' => now()]);
    }

    public function forRent(): static
    {
        return $this->state(fn () => ['listing_type' => ListingType::Rent]);
    }

    private function title(PropertyType $type, int $beds, string $town): string
    {
        $adjective = fake()->randomElement([
            'Spacious', 'Renovated', 'Well-kept', 'Bright', 'Move-in ready', 'Cosy', 'Freshly painted',
            ...($type->isLanded() ? ['Corner-lot', 'End-lot'] : ['High-floor', 'Pool-view']),
        ]);

        return fake()->randomElement([
            "{$adjective} {$beds}-bedroom {$type->label()} in {$town}",
            "{$type->label()} in {$town}, {$beds} bedrooms",
            "{$adjective} {$type->label()} near amenities, {$town}",
        ]);
    }

    private function description(PropertyType $type, ListingType $listingType, string $town): string
    {
        $sentences = [
            "A well-maintained {$type->label()} in a popular part of {$town}.",
            fake()->randomElement([
                'Walking distance to the LRT station.',
                'A short drive to the MRT station and major highways.',
                'Close to schools, shopping malls and the highway.',
                'Near hypermarkets, clinics and a morning market.',
            ]),
            $type->isLanded()
                ? fake()->randomElement(['Gated and guarded with 24-hour security.', 'Quiet neighbourhood with a playground nearby.', 'Extended kitchen and car porch for two cars.'])
                : fake()->randomElement(['Facilities include a swimming pool, gym and covered parking.', 'Unblocked city view from a high floor.', 'Comes with two car park bays.']),
            fake()->randomElement(['Fully furnished.', 'Partially furnished with kitchen cabinets and air-conditioners.', 'Unfurnished, ready for your own design.']),
            $listingType === ListingType::Sale
                ? fake()->randomElement(['Freehold.', 'Leasehold (99 years).', 'Freehold, Malay reserve land.', 'Freehold, non-bumi lot.'])
                : fake()->randomElement(['Minimum one-year tenancy, 2+1 months deposit.', 'Available immediately, 2+1 months deposit.', 'Suitable for a small family or working professionals.']),
        ];

        return implode(' ', $sentences);
    }
}
