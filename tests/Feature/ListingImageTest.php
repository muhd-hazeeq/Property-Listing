<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ListingImageTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->owner = User::factory()->create();
        $this->listing = Listing::factory()->for($this->owner, 'owner')->create();
    }

    private function uploadImage(Listing $listing, string $name = 'house.jpg'): ListingImage
    {
        $path = UploadedFile::fake()->image($name)->store("listings/{$listing->id}", 'public');

        return $listing->images()->create(['path' => $path]);
    }

    public function test_the_owner_can_upload_multiple_images(): void
    {
        $this->actingAs($this->owner)
            ->post(route('listing.image.store', $this->listing), [
                'images' => [
                    UploadedFile::fake()->image('front.jpg'),
                    UploadedFile::fake()->image('garden.png'),
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertCount(2, $this->listing->images);
        foreach ($this->listing->images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
    }

    public function test_non_image_files_are_rejected(): void
    {
        $this->actingAs($this->owner)
            ->post(route('listing.image.store', $this->listing), [
                'images' => [UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')],
            ])
            ->assertSessionHasErrors('images.0');

        $this->assertCount(0, $this->listing->images);
    }

    public function test_svg_images_are_rejected(): void
    {
        $this->actingAs($this->owner)
            ->post(route('listing.image.store', $this->listing), [
                'images' => [UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')],
            ])
            ->assertSessionHasErrors('images.0');
    }

    public function test_images_larger_than_5mb_are_rejected(): void
    {
        $this->actingAs($this->owner)
            ->post(route('listing.image.store', $this->listing), [
                'images' => [UploadedFile::fake()->image('huge.jpg')->size(5121)],
            ])
            ->assertSessionHasErrors('images.0');

        $this->assertCount(0, $this->listing->images);
    }

    public function test_an_upload_needs_at_least_one_file(): void
    {
        $this->actingAs($this->owner)
            ->post(route('listing.image.store', $this->listing), ['images' => []])
            ->assertSessionHasErrors('images');
    }

    public function test_other_users_cannot_upload_or_delete_images(): void
    {
        $image = $this->uploadImage($this->listing);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('listing.image.create', $this->listing))->assertForbidden();
        $this->actingAs($intruder)
            ->post(route('listing.image.store', $this->listing), [
                'images' => [UploadedFile::fake()->image('sneaky.jpg')],
            ])
            ->assertForbidden();
        $this->actingAs($intruder)
            ->delete(route('listing.image.destroy', [$this->listing, $image]))
            ->assertForbidden();

        $this->assertModelExists($image);
        $this->assertCount(1, $this->listing->images);
    }

    public function test_the_owner_can_delete_an_image_and_its_file(): void
    {
        $image = $this->uploadImage($this->listing);

        $this->actingAs($this->owner)
            ->delete(route('listing.image.destroy', [$this->listing, $image]))
            ->assertRedirect();

        $this->assertModelMissing($image);
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_an_image_url_must_match_its_listing(): void
    {
        $otherListing = Listing::factory()->for($this->owner, 'owner')->create();
        $image = $this->uploadImage($otherListing);

        // The image exists, but not under this listing: scoped() returns 404.
        $this->actingAs($this->owner)
            ->delete(route('listing.image.destroy', [$this->listing, $image]))
            ->assertNotFound();

        $this->assertModelExists($image);
    }

    public function test_soft_deleting_a_listing_keeps_its_images_for_a_restore(): void
    {
        $image = $this->uploadImage($this->listing);

        $this->actingAs($this->owner)->delete(route('listing.destroy', $this->listing));

        $this->assertModelExists($image);
        Storage::disk('public')->assertExists($image->path);
    }

    public function test_permanently_deleting_a_listing_removes_its_image_files(): void
    {
        $image = $this->uploadImage($this->listing);
        $this->listing->delete();

        $this->actingAs($this->owner)->delete(route('listing.force-destroy', $this->listing));

        $this->assertModelMissing($image);
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_deleting_an_account_removes_its_image_files(): void
    {
        $image = $this->uploadImage($this->listing);
        // Even a listing that was already soft-deleted must be cleaned up.
        $this->listing->delete();

        $this->owner->delete();

        $this->assertModelMissing($this->listing);
        Storage::disk('public')->assertMissing($image->path);
    }
}
