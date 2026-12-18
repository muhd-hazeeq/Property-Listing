<?php

namespace App\Http\Requests;

use App\Enums\ListingType;
use App\Enums\MalaysianState;
use App\Enums\PropertyType;
use App\Models\Listing;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for creating and updating a listing.
 *
 * Laravel runs authorize() first, then rules(), before the controller
 * method is called. If either fails, the controller never runs.
 */
class ListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $listing = $this->route('listing');

        // Updating: the route has a {listing}. Creating: it doesn't.
        return $listing instanceof Listing
            ? $this->user()->can('update', $listing)
            : $this->user()->can('create', Listing::class);
    }

    /**
     * Price limits depend on whether the listing is for sale or for rent
     * (rent is a monthly amount).
     */
    private const PRICE_LIMITS = [
        'sale' => [10_000, 50_000_000],
        'rent' => [100, 100_000],
    ];

    private function isRent(): bool
    {
        return $this->input('listing_type') === ListingType::Rent->value;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        [$minPrice, $maxPrice] = self::PRICE_LIMITS[$this->isRent() ? 'rent' : 'sale'];

        return [
            // Rule::enum() only accepts the enum's values ('sale', 'rent').
            'listing_type' => ['required', Rule::enum(ListingType::class)],
            'property_type' => ['required', Rule::enum(PropertyType::class)],
            'title' => ['required', 'string', 'min:10', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'beds' => ['required', 'integer', 'min:0', 'max:20'],
            'baths' => ['required', 'integer', 'min:0', 'max:20'],
            // Square feet, as Malaysian listings use.
            'area' => ['required', 'integer', 'min:100', 'max:50000'],
            // Text, not a number: Malaysian units look like "12A" or "B-12-3".
            'street_nr' => ['required', 'string', 'max:20'],
            'street' => ['required', 'string', 'max:150'],
            // Malaysian postcodes are exactly 5 digits, e.g. 50450.
            'code' => ['required', 'regex:/^\d{5}$/'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', Rule::enum(MalaysianState::class)],
            'price' => ['required', 'integer', "min:{$minPrice}", "max:{$maxPrice}"],
            // The map pin: optional, but both or neither, and inside a box
            // around Malaysia (Perlis to Sabah) so a slip can't put it abroad.
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:0.8,7.5'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:99.5,119.5'],
        ];
    }

    /**
     * Human-friendly names used in place of the field names, so messages
     * say "The postcode field is required." instead of "The code field...".
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'listing_type' => 'listing type',
            'property_type' => 'property type',
            'beds' => 'number of bedrooms',
            'baths' => 'number of bathrooms',
            'area' => 'built-up area',
            'street_nr' => 'unit / house number',
            'code' => 'postcode',
            'city' => 'town / city',
            'price' => $this->isRent() ? 'monthly rent' : 'price',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        [$minPrice, $maxPrice] = self::PRICE_LIMITS[$this->isRent() ? 'rent' : 'sale'];

        return [
            'area.min' => 'The built-up area must be at least :min sq ft.',
            'area.max' => 'The built-up area can be at most :max sq ft.',
            'code.regex' => 'The postcode must be 5 digits, e.g. 50450.',
            'price.min' => 'The :attribute must be at least RM '.number_format($minPrice).'.',
            'price.max' => 'The :attribute can be at most RM '.number_format($maxPrice).'.',
            'listing_type.enum' => 'Choose whether the property is for sale or for rent.',
            'property_type.enum' => 'Choose a property type from the list.',
            'state.enum' => 'Choose a state from the list.',
            'latitude.between' => 'Put the pin somewhere in Malaysia.',
            'longitude.between' => 'Put the pin somewhere in Malaysia.',
            'latitude.required_with' => 'The map pin is incomplete. Click the map again.',
            'longitude.required_with' => 'The map pin is incomplete. Click the map again.',
            '*.integer' => 'The :attribute must be a whole number.',
        ];
    }
}
