<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Listing;
use Illuminate\Http\Request;

/**
 * Shared by controllers that send listings to a page: adds what the
 * current visitor may do with each one, so the page can show or hide
 * buttons. The real checks still happen on the server when they click.
 */
trait PresentsListings
{
    protected function withPermissions(Listing $listing, Request $request): array
    {
        $user = $request->user();

        return [
            ...$listing->toArray(),
            'can' => [
                'update' => $user?->can('update', $listing) ?? false,
                'delete' => $user?->can('delete', $listing) ?? false,
                'moderate' => $user?->can('moderate', $listing) ?? false,
                'enquire' => $user?->can('enquire', $listing) ?? false,
                'favourite' => $user?->can('favourite', $listing) ?? false,
            ],
        ];
    }
}
