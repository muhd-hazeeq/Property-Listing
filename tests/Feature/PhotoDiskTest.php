<?php

namespace Tests\Feature;

use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoDiskTest extends TestCase
{
    use RefreshDatabase;

    public function test_photos_are_stored_and_deleted_on_the_configured_disk(): void
    {
        config(['filesystems.photos' => 's3']);
        Storage::fake('s3');
        Storage::fake('public');
        $listing = Listing::factory()->create();

        $this->actingAs($listing->owner)->post(route('listing.image.store', $listing), [
            'images' => [UploadedFile::fake()->image('house.jpg')],
        ])->assertSessionHasNoErrors();

        // The photo and its three copies.
        $this->assertCount(4, Storage::disk('s3')->allFiles());
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->delete(route('listing.image.destroy', [$listing, $listing->images()->sole()]));
        $this->assertSame([], Storage::disk('s3')->allFiles());
    }
}
