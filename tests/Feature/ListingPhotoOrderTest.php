<?php

namespace Tests\Feature;

use App\Jobs\GenerateImageVariants;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Tests\TestCase;

/**
 * Feature 4: resized copies of each photo, the cover photo and photo order.
 */
class ListingPhotoOrderTest extends TestCase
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

    private function addPhotos(int $count): array
    {
        $ids = [];
        foreach (range(0, $count - 1) as $position) {
            $path = UploadedFile::fake()->image("photo{$position}.jpg", 2400, 1800)->store("listings/{$this->listing->id}", 'public');
            $ids[] = $this->listing->images()->create(['path' => $path, 'position' => $position])->id;
        }

        return $ids;
    }

    private function orderOnServer(): array
    {
        return $this->listing->images()->pluck('id')->all();
    }

    public function test_uploading_queues_resizing_instead_of_doing_it_in_the_request(): void
    {
        Queue::fake();

        $this->actingAs($this->owner)
            ->post(route('listing.image.store', $this->listing), [
                'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
            ])
            ->assertSessionHasNoErrors();

        Queue::assertPushed(GenerateImageVariants::class, 2);

        // Not resized yet: the original is used meanwhile.
        $image = $this->listing->images()->first();
        $this->assertNull($image->card_path);
        $this->assertSame($image->src, $image->card_src);
    }

    public function test_new_uploads_go_after_the_existing_photos(): void
    {
        $existing = $this->addPhotos(2);

        $this->actingAs($this->owner)->post(route('listing.image.store', $this->listing), [
            'images' => [UploadedFile::fake()->image('new.jpg')],
        ]);

        $order = $this->orderOnServer();
        $this->assertSame($existing, array_slice($order, 0, 2), 'The cover must not change');
        $this->assertSame([0, 1, 2], $this->listing->images()->pluck('position')->all());
    }

    public function test_the_job_makes_a_card_and_a_large_webp_copy(): void
    {
        [$id] = $this->addPhotos(1);
        $image = ListingImage::find($id);

        GenerateImageVariants::dispatchSync($image);

        $image->refresh();
        $disk = Storage::disk('public');
        $disk->assertExists([$image->card_path, $image->large_path]);

        $images = ImageManager::usingDriver(Driver::class);
        $card = $images->decodeBinary($disk->get($image->card_path));
        $large = $images->decodeBinary($disk->get($image->large_path));

        $this->assertSame([640, 480], [$card->width(), $card->height()]);
        $this->assertSame([1600, 1200], [$large->width(), $large->height()]);
        $this->assertSame('image/webp', $disk->mimeType($image->card_path));
        $this->assertStringEndsWith('-card.webp', $image->card_src);
    }

    public function test_deleting_a_photo_removes_its_resized_copies_too(): void
    {
        [$id] = $this->addPhotos(1);
        $image = ListingImage::find($id);
        GenerateImageVariants::dispatchSync($image);
        $image->refresh();
        $files = [$image->path, $image->card_path, $image->large_path, $image->preview_path];
        $this->assertNotContains(null, $files);

        $this->actingAs($this->owner)->delete(route('listing.image.destroy', [$this->listing, $image]));

        foreach ($files as $file) {
            Storage::disk('public')->assertMissing($file);
        }
    }

    public function test_the_owner_can_reorder_photos_and_pick_a_cover(): void
    {
        [$a, $b, $c] = $this->addPhotos(3);

        $this->actingAs($this->owner)
            ->put(route('listing.image.reorder', $this->listing), ['order' => [$c, $a, $b]])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame([$c, $a, $b], $this->orderOnServer());

        // The cover is what the listing pages show first.
        $this->get(route('listing.sale'))->assertInertia(
            fn ($page) => $page->where('listings.data.0.images.0.id', $c),
        );
    }

    public function test_the_order_must_list_exactly_this_listings_photos(): void
    {
        [$a, $b] = $this->addPhotos(2);
        $otherListing = Listing::factory()->for($this->owner, 'owner')->create();
        $foreign = $otherListing->images()->create(['path' => 'x.jpg'])->id;

        foreach ([
            'missing a photo' => [$a],
            'duplicate' => [$a, $a],
            'another listing\'s photo' => [$a, $foreign],
            'extra photo' => [$a, $b, $foreign],
        ] as $case => $order) {
            // "order" is the only field, so any validation error is about it
            // (on the whole list, or on one id such as "order.1").
            $this->actingAs($this->owner)
                ->put(route('listing.image.reorder', $this->listing), ['order' => $order])
                ->assertSessionHasErrors();

            $this->flushSession();
        }

        $this->assertSame([$a, $b], $this->orderOnServer());
    }

    public function test_other_users_cannot_reorder_photos(): void
    {
        [$a, $b] = $this->addPhotos(2);

        $this->actingAs(User::factory()->create())
            ->put(route('listing.image.reorder', $this->listing), ['order' => [$b, $a]])
            ->assertForbidden();

        $this->put(route('listing.image.reorder', $this->listing), ['order' => [$b, $a]]);
        $this->assertSame([$a, $b], $this->orderOnServer());
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        auth()->logout();

        $this->put(route('listing.image.reorder', $this->listing), ['order' => []])
            ->assertRedirect(route('login'));
    }
}
