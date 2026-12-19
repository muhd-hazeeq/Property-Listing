<?php

namespace App\Support;

use App\Enums\ListingType;
use App\Models\Listing;

/**
 * What WhatsApp, Facebook, Telegram and others show when someone shares a
 * link. They read it from <meta> tags and don't run JavaScript, so the tags
 * have to be in the HTML from the server (resources/views/app.blade.php),
 * not added by Vue.
 */
class LinkPreview
{
    /**
     * @param  ?string  $image  Full URL of a 1200x630 JPEG, or null for the logo.
     */
    public function __construct(
        public readonly string $title,
        public readonly string $description,
        public readonly ?string $url = null,
        public readonly ?string $image = null,
        public readonly ?string $imageAlt = null,
    ) {}

    public static function forListing(Listing $listing): self
    {
        $isRent = $listing->listing_type === ListingType::Rent;
        $price = 'RM '.number_format($listing->price).($isRent ? ' a month' : '');

        $count = fn (int $number, string $word) => $number.' '.$word.($number === 1 ? '' : 's');
        $facts = [
            $listing->property_type->label().' '.($isRent ? 'for rent' : 'for sale'),
            // A studio has no separate bedroom.
            $listing->beds ? $count($listing->beds, 'bed') : 'Studio',
            $count($listing->baths, 'bath'),
            number_format($listing->area).' sq ft',
            // The town, not the full address: previews get forwarded.
            "{$listing->city}, {$listing->state->label()}",
        ];

        return new self(
            title: ($listing->isClosed() ? ($isRent ? 'Rented' : 'Sold') : $price).' · '.$listing->title,
            description: implode(' · ', $facts),
            url: route('listing.show', $listing),
            // The cover photo, once the queue has made its preview copy.
            image: $listing->images->first()?->previewUrl(),
            imageAlt: $listing->title,
        );
    }

    public static function forSearch(ListingType $type): self
    {
        $what = $type === ListingType::Rent ? 'rent' : 'sale';

        return new self(
            title: "Property for {$what} in Malaysia",
            description: "Browse condos, terraces, bungalows and more for {$what} across Malaysia, with photos, prices and a map.",
        );
    }
}
