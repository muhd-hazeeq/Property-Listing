<?php

namespace App\Http\Requests;

use App\Models\Listing;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'beds' => ['required', 'integer', 'min:0', 'max:20'],
            'baths' => ['required', 'integer', 'min:0', 'max:20'],
            'area' => ['required', 'integer', 'min:15', 'max:1500'],
            'city' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:20'],
            'street' => ['required', 'string', 'max:150'],
            'street_nr' => ['required', 'integer', 'min:1', 'max:1000'],
            'price' => ['required', 'integer', 'min:1', 'max:20000000'],
        ];
    }

    /**
     * Human-friendly names used in place of the field names, so messages
     * say "The post code field is required." instead of "The code field...".
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'beds' => 'number of beds',
            'baths' => 'number of baths',
            'area' => 'area',
            'code' => 'post code',
            'street_nr' => 'street number',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'area.min' => 'The area must be at least :min m².',
            'area.max' => 'The area can be at most :max m².',
            'price.min' => 'The price must be at least RM :min.',
            'price.max' => 'The price can be at most RM 20,000,000.',
            '*.integer' => 'The :attribute must be a whole number.',
        ];
    }
}
