<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingValidationTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return [
            'beds' => 3,
            'baths' => 2,
            'area' => 120,
            'city' => 'Johor Bahru',
            'code' => '81300',
            'street' => 'Jalan Test',
            'street_nr' => 12,
            'price' => 450000,
            ...$overrides,
        ];
    }

    public function test_messages_use_friendly_field_names(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('listing.store'), $this->validData(['code' => '', 'street_nr' => '']))
            ->assertSessionHasErrors([
                'code' => 'The post code field is required.',
                'street_nr' => 'The street number field is required.',
            ]);
    }

    public function test_numbers_must_be_whole_and_in_range(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('listing.store'), $this->validData(['beds' => 2.5, 'area' => 5, 'price' => 0]))
            ->assertSessionHasErrors([
                'beds' => 'The number of beds must be a whole number.',
                'area' => 'The area must be at least 15 m².',
                'price' => 'The price must be at least RM 1.',
            ]);

        $this->assertDatabaseCount('listings', 0);
    }

    public function test_text_fields_have_a_maximum_length(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('listing.store'), $this->validData(['city' => str_repeat('a', 101)]))
            ->assertSessionHasErrors('city');
    }

    public function test_a_non_owner_gets_403_before_validation_runs(): void
    {
        $listing = Listing::factory()->create();

        // Even with invalid data, the answer is "not allowed", not a list of
        // validation errors about someone else's listing.
        $this->actingAs(User::factory()->create())
            ->put(route('listing.update', $listing), ['beds' => 'x'])
            ->assertForbidden();
    }
}
