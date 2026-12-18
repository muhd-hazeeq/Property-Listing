<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enquiry>
 */
class EnquiryFactory extends Factory
{
    private const MESSAGES = [
        'Hi, is this property still available? I would like to arrange a viewing this weekend.',
        'Hello, is the price negotiable? I am a first-time buyer and already have a loan pre-approval.',
        'Can I view the unit on a weekday evening after 6pm? Thank you.',
        'Hi, how many car parks come with the unit, and is it near public transport?',
        'Is the unit furnished? I am looking to move in at the start of next month.',
        'Hello, may I know the maintenance fee and whether pets are allowed?',
    ];

    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'sender_id' => User::factory(),
            'message' => fake()->randomElement(self::MESSAGES),
            'phone' => fake()->boolean(60) ? '01'.fake()->numberBetween(0, 9).'-'.fake()->numerify('### ####') : null,
            'read_at' => null,
        ];
    }

    public function read(): static
    {
        return $this->state(fn () => ['read_at' => now()]);
    }
}
