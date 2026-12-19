<?php

namespace Tests\Feature;

use App\Jobs\GenerateImageVariants;
use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The tags must be in the HTML itself: chat apps don't run JavaScript.
 */
class LinkPreviewTest extends TestCase
{
    use RefreshDatabase;

    private function listing(array $attributes = []): Listing
    {
        return Listing::factory()->create([
            'title' => 'Bright condo in Bangsar', 'property_type' => 'condominium', 'price' => 792000,
            'beds' => 3, 'baths' => 1, 'area' => 1210, 'street' => 'Jalan Maarof', 'city' => 'Bangsar', 'state' => 'kuala_lumpur',
            ...$attributes,
        ]);
    }

    private function assertMeta(string $url, array $expected): void
    {
        $html = $this->get($url)->getContent();
        preg_match_all('/<meta (?:property|name)="([^"]+)" content="([^"]*)"/', $html, $found);
        $tags = array_map('html_entity_decode', array_combine($found[1], $found[2]));

        foreach ($expected as $tag => $content) {
            $this->assertSame($content, $tags[$tag] ?? null, $tag);
        }
    }

    public function test_a_listing_shows_its_price_title_and_facts(): void
    {
        $listing = $this->listing();

        $this->assertMeta(route('listing.show', $listing), [
            'og:title' => 'RM 792,000 · Bright condo in Bangsar',
            'og:description' => 'Condominium for sale · 3 beds · 1 bath · 1,210 sq ft · Bangsar, Kuala Lumpur',
            'og:url' => route('listing.show', $listing),
            'twitter:card' => 'summary',
            'og:image' => asset('images/brand/icon-512.png'),
        ]);
    }

    public function test_rent_sold_and_studio_wording(): void
    {
        $this->assertMeta(route('listing.show', $this->listing(['listing_type' => 'rent', 'price' => 2500, 'beds' => 0])), [
            'og:title' => 'RM 2,500 a month · Bright condo in Bangsar',
            'og:description' => 'Condominium for rent · Studio · 1 bath · 1,210 sq ft · Bangsar, Kuala Lumpur',
        ]);
        $this->assertMeta(route('listing.show', $this->listing(['closed_at' => now()])), [
            'og:title' => 'Sold · Bright condo in Bangsar',
        ]);
    }

    public function test_the_cover_photo_is_a_full_url_to_a_jpeg(): void
    {
        Storage::fake('public');
        $listing = $this->listing();
        foreach (['second.jpg' => 1, 'cover.png' => 0] as $name => $position) {
            $path = UploadedFile::fake()->image($name, 900, 1200)->store("listings/{$listing->id}", 'public');
            GenerateImageVariants::dispatchSync($listing->images()->create(['path' => $path, 'position' => $position]));
        }
        $cover = $listing->images()->first();

        $this->assertSame(0, $cover->position);
        $this->assertStringStartsWith('http', $cover->previewUrl());
        $this->assertMeta(route('listing.show', $listing), [
            'og:image' => $cover->previewUrl(),
            'og:image:alt' => 'Bright condo in Bangsar',
            'twitter:card' => 'summary_large_image',
        ]);

        $file = getimagesizefromstring(Storage::disk('public')->get($cover->preview_path));
        $this->assertSame([1200, 630, 'image/jpeg'], [$file[0], $file[1], $file['mime']]);
    }

    public function test_text_from_users_is_escaped(): void
    {
        $listing = $this->listing(['title' => 'Nice "><script>alert(1)</script> home']);

        $this->get(route('listing.show', $listing))
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_drafts_reveal_nothing(): void
    {
        $draft = $this->listing(['published_at' => null]);

        $this->get(route('listing.show', $draft))->assertNotFound()
            ->assertDontSee('Bright condo')
            ->assertDontSee('792,000');
    }

    public function test_other_pages_describe_the_site(): void
    {
        $this->assertMeta(route('listing.rent'), ['og:title' => 'Property for rent in Malaysia']);
        $this->assertMeta(route('contact.create'), ['og:title' => config('app.name'), 'og:image' => asset('images/brand/icon-512.png')]);
    }
}
