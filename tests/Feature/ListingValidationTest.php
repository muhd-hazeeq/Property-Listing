<?php

namespace Tests\Feature;

use App\Enums\ListingType;
use App\Enums\MalaysianState;
use App\Enums\PropertyType;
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
            'listing_type' => 'sale',
            'property_type' => 'condominium',
            'title' => 'High-floor condo with KLCC view',
            'description' => 'Fully furnished. Freehold.',
            'beds' => 3,
            'baths' => 2,
            'area' => 1200,
            'street_nr' => 'B-12-3',
            'street' => 'Jalan Ampang',
            'code' => '50450',
            'city' => 'Kuala Lumpur',
            'state' => 'kuala_lumpur',
            'price' => 850000,
            ...$overrides,
        ];
    }

    private function store(array $overrides = [])
    {
        return $this->actingAs(User::factory()->create())
            ->post(route('listing.store'), $this->validData($overrides));
    }

    public function test_a_valid_malaysian_listing_is_saved(): void
    {
        $this->store()->assertSessionHasNoErrors();

        $listing = Listing::sole();
        $this->assertSame(ListingType::Sale, $listing->listing_type);
        $this->assertSame(PropertyType::Condominium, $listing->property_type);
        $this->assertSame(MalaysianState::KualaLumpur, $listing->state);
        $this->assertSame('B-12-3', $listing->street_nr);
        $this->assertSame('High-floor condo with KLCC view', $listing->title);
    }

    public function test_messages_use_friendly_field_names(): void
    {
        $this->store(['code' => '', 'street_nr' => '', 'title' => ''])
            ->assertSessionHasErrors([
                'code' => 'The postcode field is required.',
                'street_nr' => 'The unit / house number field is required.',
                'title' => 'The title field is required.',
            ]);
    }

    public function test_numbers_must_be_whole_and_in_range(): void
    {
        $this->store(['beds' => 2.5, 'area' => 50, 'price' => 5000])
            ->assertSessionHasErrors([
                'beds' => 'The number of bedrooms must be a whole number.',
                'area' => 'The built-up area must be at least 100 sq ft.',
                'price' => 'The price must be at least RM 10,000.',
            ]);

        $this->assertDatabaseCount('listings', 0);
    }

    public function test_the_postcode_must_be_five_digits(): void
    {
        foreach (['5045', '504500', 'KL123', '50450-1'] as $postcode) {
            $this->store(['code' => $postcode])
                ->assertSessionHasErrors(['code' => 'The postcode must be 5 digits, e.g. 50450.']);
        }

        // Leading zeros are kept: postcodes are text, not numbers.
        $this->store(['code' => '05100'])->assertSessionHasNoErrors();
        $this->assertSame('05100', Listing::sole()->code);
    }

    public function test_only_known_types_and_states_are_accepted(): void
    {
        $this->store(['listing_type' => 'auction', 'property_type' => 'castle', 'state' => 'singapore'])
            ->assertSessionHasErrors([
                'listing_type' => 'Choose whether the property is for sale or for rent.',
                'property_type' => 'Choose a property type from the list.',
                'state' => 'Choose a state from the list.',
            ]);
    }

    public function test_rent_is_a_monthly_amount_with_its_own_limits(): void
    {
        // RM 2,500 is a normal monthly rent but far too low as a sale price.
        $this->store(['listing_type' => 'rent', 'price' => 2500])->assertSessionHasNoErrors();

        $this->store(['listing_type' => 'sale', 'price' => 2500])
            ->assertSessionHasErrors(['price' => 'The price must be at least RM 10,000.']);

        $this->store(['listing_type' => 'rent', 'price' => 500000])
            ->assertSessionHasErrors(['price' => 'The monthly rent can be at most RM 100,000.']);
    }

    public function test_text_fields_have_a_maximum_length(): void
    {
        $this->store(['city' => str_repeat('a', 101), 'title' => str_repeat('a', 121)])
            ->assertSessionHasErrors(['city', 'title']);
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
